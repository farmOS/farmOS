<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_ui_map\Functional;

use Drupal\Tests\farm_test\Functional\FarmBrowserTestBase;
use Drupal\farm_map\Entity\LayerStyle;
use Drupal\farm_map\Entity\MapType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing farm_ui_map, and the colors of its map layers.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class MapInstallTest extends FarmBrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'farm_equipment',
    'farm_land',
    'farm_structure',
    'farm_ui_views',
  ];

  /**
   * Test farm_ui_map with and without farm_ui_dashboard.
   */
  public function testInstallAndLayerColors(): void {
    $installer = \Drupal::service('module_installer');

    // The dashboard map type is only added when there is a dashboard.
    $installer->install(['farm_ui_map']);
    $this->assertNotNull(MapType::load('asset_list'));
    $this->assertNull(MapType::load('dashboard'));
    $installer->install(['farm_ui_dashboard']);
    $this->rebuildAll();
    $this->assertNotNull(MapType::load('dashboard'));

    // An asset type without a style is orange, and doesn't get the color of the
    // type before it.
    LayerStyle::load('asset_structure')->delete();
    $land_color = LayerStyle::load('asset_land')->get('color');
    $this->assertNotEquals('orange', $land_color);
    $this->drupalLogin($this->createUser([
      'access asset collection',
      'access farm dashboard',
      'view any asset',
    ]));
    foreach (['assets' => 'full_', 'dashboard' => ''] as $path => $prefix) {
      $this->drupalGet($path);
      $this->assertSession()->statusCodeEquals(200);
      $maps = array_column($this->getDrupalSettings()['farm_map'], 'asset_type_layers');
      $this->assertCount(1, $maps);
      $this->assertEquals($land_color, $maps[0][$prefix . 'land']['color']);
      $this->assertEquals('orange', $maps[0][$prefix . 'structure']['color']);
    }
  }

}
