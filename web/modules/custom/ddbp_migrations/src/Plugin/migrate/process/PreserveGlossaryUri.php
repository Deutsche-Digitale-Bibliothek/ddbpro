<?php

namespace Drupal\ddbp_migrations\Plugin\migrate\process;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\migrate\Attribute\MigrateProcess;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * Fills missing glossary identifiers without changing published identifiers.
 */
#[MigrateProcess('ddbp_preserve_glossary_uri')]
final class PreserveGlossaryUri extends ProcessPluginBase implements ContainerFactoryPluginInterface {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    // Match the node destination's priority: a previous mapping beats a title match.
    $nid = $row->getIdMap()['destid1'] ?? $row->getDestinationProperty('nid');
    if ($nid) {
      $node = $this->entityTypeManager->getStorage('node')->load($nid);
      if ($node && !$node->get('field_uri')->isEmpty()) {
        return $node->get('field_uri')->value;
      }
    }
    return $value;
  }

}
