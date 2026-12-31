<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_kml\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\asset\Entity\Asset;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests for exporting assets as KML.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class KmlAssetTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'asset',
    'entity',
    'farm_entity_fields',
    'farm_equipment',
    'farm_field',
    'farm_geo',
    'farm_kml',
    'farm_location',
    'farm_log',
    'farm_map',
    'field',
    'file',
    'filter',
    'geofield',
    'image',
    'log',
    'options',
    'serialization',
    'state_machine',
    'system',
    'text',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('asset');
    $this->installConfig(['farm_equipment']);
  }

  /**
   * Test that an asset without notes can be exported.
   */
  public function testAssetWithoutNotes(): void {
    $asset = Asset::create([
      'type' => 'equipment',
      'name' => 'No notes',
      'is_fixed' => TRUE,
      'intrinsic_geometry' => 'POINT (-97 30)',
    ]);
    $asset->save();
    $kml = \Drupal::service('serializer')->serialize([$asset], 'geometry_kml', ['geofield' => 'intrinsic_geometry']);
    $this->assertStringContainsString('No notes', $kml);
    $this->assertStringContainsString('-97,30', $kml);
  }

}
