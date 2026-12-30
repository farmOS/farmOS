<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_import_csv\Kernel;

use Drupal\taxonomy\Entity\Term;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests for single value term reference columns in term CSV importers.
 *
 * The plant_type vocabulary has an optional, single value "crop family" term
 * reference.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class TermReferenceCsvImportTest extends CsvImportTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'farm_plant_type',
  ];

  /**
   * {@inheritdoc}
   */
  public function setUp(): void {
    parent::setUp();
    $this->installConfig(['farm_plant_type']);

    // Create a crop family term to reference.
    Term::create(['name' => 'Nightshade', 'vid' => 'crop_family'])->save();
  }

  /**
   * Test that the optional term reference column can be omitted.
   */
  public function testOmittedColumn() {
    $this->importCsv('plant-types-without-crop-family.csv', 'csv_taxonomy_term:plant_type');
    $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => 'plant_type']);
    $this->assertCount(1, $terms);
    $term = reset($terms);
    $this->assertEquals('Almond', $term->label());
    $this->assertEmpty($term->get('crop_family')->referencedEntities());
  }

  /**
   * Test blank, valid, and invalid values in the term reference column.
   */
  public function testBlankValidAndInvalidValues() {
    $this->importCsv('plant-types-with-crop-family.csv', 'csv_taxonomy_term:plant_type');
    $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => 'plant_type']);
    $by_name = [];
    foreach ($terms as $term) {
      $by_name[$term->label()] = $term;
    }

    // A blank value is supported.
    $this->assertArrayHasKey('Almond', $by_name);
    $this->assertEmpty($by_name['Almond']->get('crop_family')->referencedEntities());

    // A valid reference is supported.
    $this->assertArrayHasKey('Potato', $by_name);
    $this->assertEquals('Nightshade', $by_name['Potato']->get('crop_family')->referencedEntities()[0]->label());

    // A nonempty reference to a term that does not exist skips the row.
    $this->assertArrayNotHasKey('Tomato', $by_name);
    $this->assertCount(2, $terms);
  }

}
