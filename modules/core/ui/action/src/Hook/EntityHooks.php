<?php

declare(strict_types=1);

namespace Drupal\farm_ui_action\Hook;

use Drupal\Component\Plugin\Discovery\CachedDiscoveryInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Menu\LocalActionManagerInterface;

/**
 * Entity hook implementations for farm_ui_action.
 */
class EntityHooks {

  public function __construct(
    protected LocalActionManagerInterface $localActionManager,
  ) {}

  /**
   * Implements hook_ENTITY_TYPE_create().
   */
  #[Hook('action_create')]
  public function actionCreate(EntityInterface $action) {

    // Clear the menu local action plugin cache when an action is created.
    // We expect this to be an instance of the DefaultPluginManager class that
    // implements CachedDiscoveryInterface.
    if ($this->localActionManager instanceof CachedDiscoveryInterface) {
      $this->localActionManager->clearCachedDefinitions();
    }
  }

}
