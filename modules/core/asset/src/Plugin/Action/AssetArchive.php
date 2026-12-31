<?php

declare(strict_types=1);

namespace Drupal\asset\Plugin\Action;

use Drupal\Core\Action\Attribute\Action;
use Drupal\Core\Action\Plugin\Action\EntityActionBase;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\asset\Entity\AssetInterface;

/**
 * Action that archives an asset.
 */
#[Action(
  id: 'asset_archive_action',
  label: new TranslatableMarkup('Archive an asset'),
  type: 'asset',
)]
class AssetArchive extends EntityActionBase {

  /**
   * {@inheritdoc}
   */
  public function execute(?AssetInterface $asset = NULL) {

    // Bail if there is no asset.
    if (empty($asset)) {
      return;
    }

    // Archive the asset if it isn't already.
    $archived = $asset->get('archived')->value;
    if (!$archived) {
      $asset->set('archived', TRUE);

      // Validate the asset before saving.
      if ($asset->validate()->count() > 0) {
        $asset->set('archived', FALSE);
        $this->messenger()->addWarning($this->t('Could not archive <a href=":entity_link">%entity_label</a>: validation failed.', [
          ':entity_link' => $asset->toUrl()->setAbsolute()->toString(),
          '%entity_label' => (string) $asset->label(),
        ]));
        return;
      }

      $asset->setNewRevision(TRUE);
      $asset->setRevisionLogMessage($this->t('Archived')->render());
      $asset->save();
    }
  }

  /**
   * {@inheritdoc}
   */
  public function access($object, ?AccountInterface $account = NULL, $return_as_object = FALSE) {
    /** @var \Drupal\asset\Entity\AssetInterface $object */
    // Check entity and archived field access.
    $result = $object->get('archived')->access('edit', $account, TRUE)
      ->andIf($object->access('update', $account, TRUE));
    return $return_as_object ? $result : $result->isAllowed();
  }

}
