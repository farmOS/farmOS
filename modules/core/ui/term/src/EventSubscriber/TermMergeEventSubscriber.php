<?php

declare(strict_types=1);

namespace Drupal\farm_ui_term\EventSubscriber;

use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\taxonomy\TermInterface;
use Drupal\term_merge\TermMergeEventNames;
use Drupal\term_merge\TermsMergedEvent;
use Drupal\term_reference_change\ReferenceFinderInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Keeps logs up to date with their quantities when terms are merged.
 *
 * Merging a term saves a new revision of each quantity that references it. Logs
 * reference a specific revision, so without this they would keep showing the
 * old one, with a reference to a term that is deleted after the merge.
 */
class TermMergeEventSubscriber implements EventSubscriberInterface {

  use StringTranslationTrait;

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected EntityFieldManagerInterface $entityFieldManager,
    protected ReferenceFinderInterface $referenceFinder,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      TermMergeEventNames::TERMS_MERGED => 'termsMerged',
    ];
  }

  /**
   * Update the quantity revision in logs after terms are merged.
   *
   * @param \Drupal\term_merge\TermsMergedEvent $event
   *   The terms merged event.
   */
  public function termsMerged(TermsMergedEvent $event): void {

    // Bail if logs do not have quantities.
    if (!$this->entityTypeManager->hasDefinition('log') || !isset($this->entityFieldManager->getBaseFieldDefinitions('log')['quantity'])) {
      return;
    }

    // Find all quantity revisions that reference one of the merged terms. Only
    // logs that use one of these need to be updated.
    $quantity_storage = $this->entityTypeManager->getStorage('quantity');
    $term_ids = array_map(fn (TermInterface $term) => $term->id(), $event->getSourceTerms());
    $term_fields = $this->referenceFinder->findTermReferenceFields()['quantity'] ?? [];
    $old_revisions = [];
    foreach (array_unique(array_merge([], ...array_values($term_fields))) as $field_name) {
      $old_revisions += $quantity_storage->getQuery()
        ->accessCheck(FALSE)
        ->allRevisions()
        ->condition($field_name . '.target_id', $term_ids, 'IN')
        ->execute();
    }
    if (empty($old_revisions)) {
      return;
    }

    // Get the current revision of each of these quantities.
    $current_revisions = [];
    foreach ($quantity_storage->loadMultiple(array_unique($old_revisions)) as $quantity) {
      $current_revisions[$quantity->id()] = $quantity->getRevisionId();
    }

    // Update logs that use one of the old revisions.
    $log_storage = $this->entityTypeManager->getStorage('log');
    $log_ids = $log_storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('quantity.target_revision_id', array_keys($old_revisions), 'IN')
      ->execute();
    /** @var \Drupal\log\Entity\LogInterface $log */
    foreach ($log_storage->loadMultiple($log_ids) as $log) {
      $changed = FALSE;
      $values = $log->get('quantity')->getValue();
      foreach ($values as &$value) {
        if (!isset($old_revisions[$value['target_revision_id']])) {
          continue;
        }
        $revision = $current_revisions[$value['target_id']] ?? $value['target_revision_id'];
        if ($revision != $value['target_revision_id']) {
          $value = ['target_id' => $value['target_id'], 'target_revision_id' => $revision];
          $changed = TRUE;
        }
      }
      unset($value);
      if ($changed) {
        $log->set('quantity', $values);
        $log->setNewRevision(TRUE);
        $log->setRevisionLogMessage($this->t('Updated quantities after terms were merged into %term.', ['%term' => $event->getTargetTerm()->label()])->render());
        $log->save();
      }
    }
  }

}
