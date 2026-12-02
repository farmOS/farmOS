<?php

declare(strict_types=1);

namespace Drupal\farm_update\Hook;

use Drupal\Core\DrupalKernel;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Update\UpdateRegistry;
use Drupal\farm_update\FarmUpdateInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Update hook implementations for farm_update.
 */
class UpdateHooks {

  public function __construct(
    #[Autowire(service: 'kernel')]
    protected DrupalKernel $kernel,
    #[Autowire(service: 'update.post_update_registry')]
    protected UpdateRegistry $postUpdateRegistry,
    protected FarmUpdateInterface $farmUpdate,
  ) {}

  /**
   * Implements hook_rebuild().
   */
  #[Hook('rebuild')]
  public function rebuild() {

    // Defer rebuilding managed config if there are pending updates, in case
    // the updates install modules or plugins that the config depends on.
    if ($this->hasPendingUpdates()) {
      return;
    }

    // Rebuild managed config.
    $this->farmUpdate->rebuild();
  }

  /**
   * Check if there are any pending updates.
   *
   * @return bool
   *   Returns TRUE if there are pending hook_update_N() or
   *   hook_post_update_NAME() updates.
   */
  protected function hasPendingUpdates(): bool {

    // Load pending hook_update_N() updates.
    // This follows the same pattern as Drupal core's package_manager module,
    // which requires a settings.php flag, so we cannot depend on it.
    // @see \Drupal\package_manager\Validator\PendingUpdatesValidator::updatesExist()
    // @see https://www.drupal.org/node/3486019
    require_once $this->kernel->getAppRoot() . '/core/includes/install.inc';
    require_once $this->kernel->getAppRoot() . '/core/includes/update.inc';
    drupal_load_updates();
    $pending_updates = update_get_update_list();

    // Load pending hook_post_update_NAME() updates.
    $pending_post_updates = $this->postUpdateRegistry->getPendingUpdateFunctions();

    // If there are any pending updates, return TRUE.
    return (bool) ($pending_updates || $pending_post_updates);
  }

}
