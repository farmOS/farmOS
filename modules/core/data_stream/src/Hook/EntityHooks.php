<?php

declare(strict_types=1);

namespace Drupal\data_stream\Hook;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Database\Connection;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountInterface;
use Drupal\data_stream\Entity\DataStreamInterface;

/**
 * Entity hook implementations for data_stream.
 */
class EntityHooks {

  public function __construct(
    protected Connection $connection,
  ) {}

  /**
   * Implements hook_entity_type_build().
   */
  #[Hook('entity_type_build')]
  public function entityTypeBuild(array &$entity_types) {
    if (!empty($entity_types['data_stream'])) {
      $entity_types['data_stream']->set('bundle_plugin_type', 'data_stream_type');
    }
  }

  /**
   * Implements hook_ENTITY_TYPE_delete().
   */
  #[Hook('data_stream_delete')]
  public function dataStreamDelete(DataStreamInterface $data_stream) {

    // If this is a "basic" data stream, delete data associated with it.
    if ($data_stream->bundle() == 'basic' && !empty($data_stream->id())) {
      $this->connection->delete('data_stream_basic')
        ->condition('id', $data_stream->id())
        ->execute();
    }
  }

  /**
   * Implements hook_entity_field_access().
   */
  #[Hook('entity_field_access')]
  public function entityFieldAccess($operation, FieldDefinitionInterface $field_definition, AccountInterface $account, ?FieldItemListInterface $items = NULL) {

    // Only restrict viewing the private_key field of data streams and assets.
    if ($operation != 'view' || $field_definition->getName() != 'private_key' || !in_array($field_definition->getTargetEntityTypeId(), ['asset', 'data_stream'])) {
      return AccessResult::neutral();
    }

    // Without an entity, only allow users who administer the entity type.
    if ($items === NULL) {
      $admin_permission = \Drupal::entityTypeManager()->getDefinition($field_definition->getTargetEntityTypeId())->getAdminPermission();
      return AccessResult::forbiddenIf(!$account->hasPermission($admin_permission))->cachePerPermissions();
    }

    // The private key grants write access to the API, so only users who can
    // update the entity may view it.
    $update_access = $items->getEntity()->access('update', $account, TRUE);
    return AccessResult::forbiddenIf(!$update_access->isAllowed())->addCacheableDependency($update_access);
  }

}
