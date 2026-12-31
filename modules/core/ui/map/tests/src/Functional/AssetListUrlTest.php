<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_ui_map\Functional;

use Drupal\Tests\farm_test\Functional\FarmBrowserTestBase;
use Drupal\asset\Entity\Asset;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests asset pages with unusual URLs.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class AssetListUrlTest extends FarmBrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'farm_equipment',
    'farm_group',
    'farm_ui_action',
    'farm_ui_dashboard',
    'farm_ui_map',
    'farm_ui_views',
  ];

  /**
   * Test that the pages load, or are refused, without an error.
   */
  public function testUrls(): void {

    // Action link titles are only built when their block is placed.
    $this->drupalPlaceBlock('local_actions_block');
    $this->drupalLogin($this->createUser([
      'access asset collection',
      'create equipment asset',
      'view any asset',
    ]));
    Asset::create(['name' => 'Test tractor', 'type' => 'equipment'])->save();

    // One type, a list of types, and all types.
    foreach ([['/assets', 'equipment'], ['/assets', ['equipment']], ['/assets/equipment', NULL], ['/assets/all', NULL]] as [$path, $type]) {
      $this->drupalGet($path, ['query' => array_filter(['type' => $type])]);
      $this->assertSession()->statusCodeEquals(200);
      $this->assertSession()->pageTextContains('Test tractor');
    }
    // A type that does not exist.
    $this->drupalGet('/assets', ['query' => ['type' => ['bogus']]]);
    $this->assertSession()->statusCodeEquals(200);

    // The members of an asset that doesn't exist.
    $this->drupalGet('/asset/999/members');
    $this->assertSession()->statusCodeEquals(403);
  }

}
