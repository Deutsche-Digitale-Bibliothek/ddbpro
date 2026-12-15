<?php

namespace Drupal\ddbp_responsive_image\Plugin\Field\FieldFormatter;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\Plugin\Field\FieldFormatter\EntityReferenceFormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\FileInterface;
use Drupal\image\Entity\ImageStyle;
use Drupal\taxonomy\TermInterface;

/**
 * Plugin implementation of a media formatter, which outputs multiple
 * source URLs for use inside responsive <picture> tag.
 *
 * @FieldFormatter(
 *   id = "image_responsive_meta",
 *   label = @Translation("Responsive Image"),
 *   field_types = {
 *     "entity_reference"
 *   }
 * )
 */
class ImageUrlFieldFormatter extends EntityReferenceFormatterBase {
  // The formatter settings and the picture sources use the same breakpoints.
  private const IMAGE_STYLES = [
    'image_style_0px' => '0px - 420px',
    'image_style_421px' => '421px - 700px',
    'image_style_701px' => '701px - 1180px',
    'image_style_1181px' => '1181px - 1480px',
    'image_style_1481px' => '≥ 1481px',
  ];

  /**
   * {@inheritdoc}
   */
  public static function isApplicable(FieldDefinitionInterface $field_definition): bool {
    return $field_definition->getFieldStorageDefinition()->getSetting('target_type') === 'media'
      && isset($field_definition->getSettings()['handler_settings']['target_bundles']['image']);
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings(): array {
    return array_fill_keys(array_keys(self::IMAGE_STYLES), 'default') + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary(): array {
    $summary = [];
    $styles = $this->getImageStyles();
    foreach (self::IMAGE_STYLES as $key => $width) {
      $summary[] = $this->t('Image style for @width: @style', [
        '@width' => $width,
        '@style' => $styles[$this->getSetting($key)] ?? $styles['default'],
      ]);
    }
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state): array {
    $elements = [];
    $styles = $this->getImageStyles();
    foreach (self::IMAGE_STYLES as $key => $width) {
      $elements[$key] = [
        '#type' => 'select',
        '#options' => $styles,
        '#title' => $this->t('Image Style (width: @width)', ['@width' => $width]),
        '#default_value' => $this->getSetting($key),
        '#required' => TRUE,
      ];
    }
    return $elements;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $elements = [];
    $styles = [];
    $generator = \Drupal::service('file_url_generator');
    $cache = new CacheableMetadata();
    $cache->addCacheContexts(['url.site']);
    foreach (array_keys(self::IMAGE_STYLES) as $key) {
      $name = $this->getSetting($key);
      $style = $name && $name !== 'default' ? ImageStyle::load($name) : NULL;
      $styles[substr($key, strlen('image_style_'))] = $style;
      if ($style) {
        $cache->addCacheableDependency($style);
      }
    }
    $thumbnail = ImageStyle::load('scale_small_xs');
    if ($thumbnail) {
      $cache->addCacheableDependency($thumbnail);
    }

    $field_cache = clone $cache;
    foreach ($this->getEntitiesToView($items, $langcode) as $delta => $media) {
      $item_cache = clone $cache;
      $item_cache->addCacheableDependency($media);
      $field_cache->addCacheableDependency($media);
      if ($media->bundle() !== 'image') {
        $this->messenger()->addWarning($this->t('The Media Image URL is planned to be used only on media references to image fields.'));
        continue;
      }

      $image = $media->get('field_media_image')->first();
      $file = $image?->entity;
      if (!$file instanceof FileInterface || !$file->getFileUri()) {
        continue;
      }
      $item_cache->addCacheableDependency($file);
      $uri = $file->getFileUri();
      $original = $generator->generateAbsoluteString($uri);
      $title = $media->get('name')->getString();
      $description = $media->get('field_description');
      $fallback = [
        'alt' => ['#markup' => $image->alt],
        'title' => ['#markup' => $title],
        'description' => $description->isEmpty() ? [] : [
          '#type' => 'processed_text',
          '#text' => $description->value,
          '#format' => $description->format,
          '#langcode' => $langcode,
        ],
        'author' => ['#markup' => $media->get('field_author')->value],
        'uri' => ['#markup' => $uri],
      ];

      if (!str_starts_with($title, 'ddbp_theme')) {
        $term = $media->get('field_document_license')->entity;
        $copyright = [
          'image' => $thumbnail?->buildUrl($uri) ?? $original,
          'title' => $title,
          'text' => $media->get('field_copyright')->value,
          'link' => $media->get('field_link')->first()?->getUrl()->toString(),
        ];
        if ($term instanceof TermInterface) {
          $item_cache->addCacheableDependency($term);
          $copyright['license'] = $term->get('field_abbreviation')->getString() ?: $term->getName();
          $copyright['license_link'] = $term->get('field_link')->first()?->getUrl()->toString();
        }
        $fallback['copyright'] = array_filter($copyright);
      }

      $images = [];
      $fallback_url = $original;
      foreach ($styles as $breakpoint => $style) {
        // A default breakpoint must override the next smaller styled source.
        $fallback_url = $style?->buildUrl($uri) ?? $original;
        $images[] = [
          'src' => ['#markup' => $fallback_url],
          'media' => ['#markup' => '(min-width: ' . $breakpoint . ')'],
        ];
      }

      // The theme renders individual sources directly, bypassing the field.
      $fallback['src'] = ['#markup' => $fallback_url];
      $item_cache->applyTo($fallback['src']);
      $images = array_reverse($images);
      $images[] = $fallback;
      $elements[$delta] = ['images' => $images];
      $item_cache->applyTo($elements[$delta]);
      $field_cache = $field_cache->merge($item_cache);
    }

    $field_cache->applyTo($elements);
    return $elements;
  }

  /**
   * Lists the original image and the available image styles.
   */
  public function getImageStyles(): array {
    $styles = ImageStyle::loadMultiple();
    $result = ['default' => $this->t('Default')];

    foreach ($styles as $style) {
      $result[$style->id()] = $style->label();
    }

    return $result;
  }

}
