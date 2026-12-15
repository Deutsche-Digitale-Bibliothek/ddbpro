<?php

namespace Drupal\ddbp_tools\Plugin\Block;

use Drupal\config_pages\Entity\ConfigPages;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;

/**
 * Fetches certain information from the front page and displays it
 * alongside a content block managed by DDB editors (s. twig template).
 *
 * @Block(
 *   id = "participation_block",
 *   admin_label = @Translation("Participation block"),
 *   category = @Translation("Custom"),
 * )
 */
class ParticipationBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $front_page = ConfigPages::config('front_page');
    if (!$front_page) {
      // A newly created front page must also invalidate the empty block.
      return [
        '#cache' => [
          'tags' => ['config_pages_list'],
          'contexts' => ['languages:language_interface'],
        ],
      ];
    }

    $data = [
      'headline' => $front_page->field_participation_headline->value,
      'description' => $front_page->field_participation_description->view('full'),
      'steps' => $front_page->field_participation_steps,
    ];
    $primary = $front_page->field_participation_cta_left->first();
    if ($primary?->uri) {
      $data['linkPrimary'] = [
        'url' => $primary->getUrl(),
        'text' => $primary->title,
        'type' => 'primary',
      ];
    }
    $secondary = $front_page->field_participation_cta_right->first();
    if ($secondary?->uri) {
      $data['linkSecondary'] = [
        'url' => $secondary->getUrl(),
        'text' => $secondary->title,
        'type' => 'secondary',
        'bg' => 'light',
      ];
    }

    $build = [
      '#theme' => 'participation_block',
      'data' => $data,
    ];
    // A newly translated page can replace the fallback for this language.
    CacheableMetadata::createFromObject($front_page)
      ->addCacheTags(['config_pages_list'])
      ->addCacheContexts(['languages:language_interface'])
      ->applyTo($build);
    return $build;
  }

}
