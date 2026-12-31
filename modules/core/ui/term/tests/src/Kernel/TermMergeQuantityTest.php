<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_ui_term\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\log\Entity\Log;
use Drupal\quantity\Entity\Quantity;
use Drupal\taxonomy\Entity\Term;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests merging terms that are used in quantities.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class TermMergeQuantityTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'asset',
    'entity',
    'entity_reference_revisions',
    'farm_activity',
    'farm_entity',
    'farm_field',
    'farm_log',
    'farm_log_quantity',
    'farm_quantity_standard',
    'farm_ui_term',
    'farm_unit',
    'filter',
    'fraction',
    'log',
    'options',
    'quantity',
    'state_machine',
    'taxonomy',
    'term_merge',
    'term_reference_change',
    'text',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('log');
    $this->installEntitySchema('quantity');
    $this->installEntitySchema('taxonomy_term');
    $this->installEntitySchema('user');
    $this->installConfig([
      'farm_activity',
      'farm_quantity_standard',
      'farm_unit',
    ]);
  }

  /**
   * Test that logs reference the merged term through their quantities.
   */
  public function testMergedTermInLogQuantity(): void {
    $terms = [];
    foreach (['lb', 'lbs', 'kg'] as $name) {
      $terms[$name] = Term::create(['vid' => 'unit', 'name' => $name]);
      $terms[$name]->save();
    }

    // Create a log with a quantity in each unit, and another log without the
    // unit that will be merged.
    $quantities = [];
    foreach (['lb', 'lbs', 'kg', 'other'] as $name) {
      $quantities[$name] = Quantity::create(['type' => 'standard', 'value' => 1, 'units' => $terms[$name] ?? $terms['kg']]);
      $quantities[$name]->save();
    }
    $log = Log::create(['type' => 'activity', 'quantity' => [$quantities['lb'], $quantities['lbs'], $quantities['kg']]]);
    $log->save();
    $other_log = Log::create(['type' => 'activity', 'quantity' => [$quantities['other']]]);
    $other_log->save();

    // Edit a quantity that does not use the merged unit, without updating the
    // log that uses it.
    $quantities['other']->set('units', $terms['lb']);
    $quantities['other']->setNewRevision(TRUE);
    $quantities['other']->save();

    // Merge "lbs" into "lb".
    \Drupal::service('term_merge.term_merger')->mergeIntoTerm([$terms['lbs']], $terms['lb']);

    // Confirm that the log's quantities have the units, in the same order.
    $log_storage = \Drupal::entityTypeManager()->getStorage('log');
    $log_storage->resetCache();
    \Drupal::entityTypeManager()->getStorage('quantity')->resetCache();
    $units = array_map(fn ($quantity) => $quantity->get('units')->entity?->label(), $log_storage->load($log->id())->get('quantity')->referencedEntities());
    $this->assertSame(['lb', 'lb', 'kg'], $units);

    // Confirm that the other log did not change.
    $this->assertEquals($other_log->getRevisionId(), $log_storage->load($other_log->id())->getRevisionId());
  }

}
