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
use Symfony\Component\DependencyInjection\ContainerInterface;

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
  /**
   * {@inheritdoc}
   *
   * Currently, we need to have this formatter available only for all
   * entity reference fields of type image (media bundle: image)
   */
  public static function isApplicable(FieldDefinitionInterface $field_definition): bool {
    $fieldSettings = $field_definition->getSettings();

    if (isset($fieldSettings['handler_settings']['target_bundles']['image']) &&
      $field_definition->getFieldStorageDefinition()->getSetting('target_type') === 'media') {
      return TRUE;
    }
    else {
      return FALSE;
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $plugin_id,
      $plugin_definition,
      $configuration['field_definition'],
      $configuration['settings'],
      $configuration['label'],
      $configuration['view_mode'],
      $configuration['third_party_settings']
    );
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings(): array {
    return array(
        'image_style_0px' => 'default',
        'image_style_421px' => 'default',
        'image_style_701px' => 'default',
        'image_style_1181px' => 'default',
        'image_style_1481px' => 'default',
      ) + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary(): array {
    $summary = [];
    $image_styles = $this->getImageStyles();

    $image_style_0px = $this->getSetting('image_style_0px');
    $image_style_421px = $this->getSetting('image_style_421px');
    $image_style_701px = $this->getSetting('image_style_701px');
    $image_style_1181px = $this->getSetting('image_style_1181px');
    $image_style_1481px = $this->getSetting('image_style_1481px');

    $summary[] = $this->t('Image style for 0px - 420px: @style', [
      '@style' => $image_styles[$image_style_0px],
    ]);
    $summary[] = $this->t('Image style for 421px - 700px: @style', [
      '@style' => $image_styles[$image_style_421px],
    ]);
    $summary[] = $this->t('Image style for 701px - 1180px: @style', [
      '@style' => $image_styles[$image_style_701px],
    ]);
    $summary[] = $this->t('Image style for 1181px - 1480px: @style', [
      '@style' => $image_styles[$image_style_1181px],
    ]);
    $summary[] = $this->t('Image style for > 1481px: @style', [
      '@style' => $image_styles[$image_style_1481px],
    ]);

    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state): array {
    $elements['image_style_0px'] = array(
      '#type' => 'select',
      '#options' => $this->getImageStyles(),
      '#title' => $this->t('Image Style (width: 0px - 420px)'),
      '#default_value' => $this->getSetting('image_style_0px'),
      '#required' => TRUE,
    );

    $elements['image_style_421px'] = array(
      '#type' => 'select',
      '#options' => $this->getImageStyles(),
      '#title' => $this->t('Image Style (width: 421px - 700px)'),
      '#default_value' => $this->getSetting('image_style_421px'),
      '#required' => TRUE,
    );

    $elements['image_style_701px'] = array(
      '#type' => 'select',
      '#options' => $this->getImageStyles(),
      '#title' => $this->t('Image Style (width: 701px - 1180px)'),
      '#default_value' => $this->getSetting('image_style_701px'),
      '#required' => TRUE,
    );

    $elements['image_style_1181px'] = array(
      '#type' => 'select',
      '#options' => $this->getImageStyles(),
      '#title' => $this->t('Image Style (width: 1181px - 1480px)'),
      '#default_value' => $this->getSetting('image_style_1181px'),
      '#required' => TRUE,
    );

    $elements['image_style_1481px'] = array(
      '#type' => 'select',
      '#options' => $this->getImageStyles(),
      '#title' => $this->t('Image Style (width: >1481px)'),
      '#default_value' => $this->getSetting('image_style_1481px'),
      '#required' => TRUE,
    );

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
    foreach (array_keys(self::defaultSettings()) as $key) {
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
   * Function for collecting all image styles that are available for use and
   * putting them in an array.
   */
  public function getImageStyles(): array {
    $styles = ImageStyle::loadMultiple();
    $result = ['default' => 'Default'];

    foreach ($styles as $style) {
      $result[$style->id()] = $style->label();
    }

    return $result;
  }

}
