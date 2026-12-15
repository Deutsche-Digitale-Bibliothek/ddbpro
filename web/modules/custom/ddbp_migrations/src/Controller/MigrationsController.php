<?php

namespace Drupal\ddbp_migrations\Controller;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\KeyValueStore\KeyValueFactoryInterface;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\migrate\MigrateMessage;
use Drupal\migrate\Plugin\MigrationInterface;
use Drupal\migrate\Plugin\MigrationPluginManagerInterface;
use Drupal\migrate_tools\MigrateExecutable;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Controller for executing migrations programmatically.
 */
class MigrationsController extends ControllerBase {

  private const IMPORT_LOCK = 'ddbp_migrations:ddbp_glossary';

  public function __construct(
    private readonly MigrationPluginManagerInterface $migrationManager,
    private readonly KeyValueFactoryInterface $keyValueFactory,
    private readonly TimeInterface $time,
    private readonly LockBackendInterface $lock,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('plugin.manager.migration'),
      $container->get('keyvalue'),
      $container->get('datetime.time'),
      $container->get('lock'),
    );
  }

  /**
   * Executes ddbp_glossary migration (triggered by a link in the admin menu).
   */
  public function importGlossary(): RedirectResponse {
    // Cover the full import, including the status check and map preparation.
    if (!$this->lock->acquire(self::IMPORT_LOCK, 3600.0)) {
      $this->messenger()->addWarning($this->t('Another glossary import is running. Please try again later.'));
      return $this->redirect('system.admin_content');
    }

    try {
      $migration = $this->migrationManager->createInstance('ddbp_glossary');
      if ($migration->getStatus() !== MigrationInterface::STATUS_IDLE) {
        $this->messenger()->addWarning($this->t('The glossary migration is not idle. Ask an administrator to check its status and reset it only if no migration is running.'));
      }
      else {
        $this->runImport($migration);
      }
    }
    catch (\Throwable $exception) {
      $this->getLogger('ddbp_migrations')->error('Glossary import failed: @message', ['@message' => $exception->getMessage()]);
      $this->messenger()->addError($this->t('The glossary import failed. Check the logs for details.'));
    }
    finally {
      $this->lock->release(self::IMPORT_LOCK);
    }
    return $this->redirect('system.admin_content');
  }

  /**
   * Runs the import while holding the glossary lock.
   */
  private function runImport(MigrationInterface $migration): void {
    $migration->getIdMap()->prepareUpdate();
    $executable = new MigrateExecutable(
      $migration,
      new MigrateMessage(),
      $this->keyValueFactory,
      $this->time,
      $this->getStringTranslation(),
    );
    try {
      $result = $executable->import();
    }
    catch (\Throwable $exception) {
      // Core can exit before resetting the status if a plugin throws.
      if (in_array($migration->getStatus(), [MigrationInterface::STATUS_IMPORTING, MigrationInterface::STATUS_STOPPING], TRUE)) {
        $migration->setStatus(MigrationInterface::STATUS_IDLE);
      }
      throw $exception;
    }

    if ($result !== MigrationInterface::RESULT_COMPLETED || $executable->getFailedCount() > 0) {
      $this->messenger()->addError($this->t('The glossary import did not complete successfully. Check the migration messages.'));
    }
    elseif (!$executable->getProcessedCount() || $executable->getIgnoredCount() > 0) {
      $this->messenger()->addWarning($this->t('The glossary import returned no rows or skipped some terms. Check the migration messages.'));
    }
    else {
      $this->messenger()->addStatus($this->t('Imported all glossary terms.'));
    }
  }

}
