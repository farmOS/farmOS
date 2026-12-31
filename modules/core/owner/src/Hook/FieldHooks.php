<?php

declare(strict_types=1);

namespace Drupal\farm_owner\Hook;

use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\farm_field\FarmFieldFactoryInterface;

/**
 * Field hook implementations for farm_owner.
 */
class FieldHooks {

  use StringTranslationTrait;

  public function __construct(
    protected FarmFieldFactoryInterface $farmFieldFactory,
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Implements hook_entity_base_field_info().
   */
  #[Hook('entity_base_field_info')]
  public function entityBaseFieldInfo(EntityTypeInterface $entity_type) {
    $fields = [];

    // Add owner field to logs, assets, and plans.
    if (in_array($entity_type->id(), [
      'asset',
      'log',
      'plan',
    ])) {
      $field_info = [
        'type' => 'entity_reference',
        'label' => $this->t('Owners'),
        'description' => $this->t('Assign ownership to one or more users.'),
        'target_type' => 'user',
        'multiple' => TRUE,
        'weight' => [
          'form' => -70,
          'view' => -70,
        ],
      ];
      $fields['owner'] = $this->farmFieldFactory->baseFieldDefinition($field_info);
    }

    return $fields;
  }

  /**
   * Implements hook_options_list_alter().
   *
   * Blocked users can't be selected as new owners. If a blocked user already is
   * an owner, they stay in the list, because the select widget would otherwise
   * silently remove them when the entity is saved.
   */
  #[Hook('options_list_alter')]
  public function optionsListAlter(array &$options, array $context): void {
    $field = $context['fieldDefinition'];
    if ($field->getName() !== 'owner' || !in_array($field->getTargetEntityTypeId(), ['asset', 'log', 'plan'])) {
      return;
    }

    // Get the current owners. The form can hold unsaved changes, so this looks
    // at the saved entity too.
    $entity = $context['entity'];
    $owners = [];
    foreach (array_filter([$entity, $entity->isNew() ? NULL : $this->entityTypeManager->getStorage($entity->getEntityTypeId())->loadUnchanged($entity->id())]) as $item) {
      foreach ($item->get('owner')->referencedEntities() as $user) {
        $owners[$user->id()] = $user;
      }
    }

    // Remove blocked users.
    $blocked = $this->entityTypeManager->getStorage('user')->getQuery()
      ->accessCheck(FALSE)
      ->condition('status', 0)
      ->execute();
    $options = array_diff_key($options, $blocked);

    // Add blocked users that are owners already.
    foreach (array_intersect_key($owners, $blocked) as $id => $user) {
      $options[$id] = $this->t('@name (blocked)', ['@name' => $user->getDisplayName()]);
    }
  }

}
