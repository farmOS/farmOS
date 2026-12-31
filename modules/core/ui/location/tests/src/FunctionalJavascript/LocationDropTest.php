<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_ui_location\FunctionalJavascript;

use Drupal\Tests\farm_test\FunctionalJavascript\FarmWebDriverTestBase;
use Drupal\asset\Entity\Asset;
use Drupal\asset\Entity\AssetInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests dropping locations in the drag and drop editor.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class LocationDropTest extends FarmWebDriverTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'farm_location_test',
    // Provides the asset access check of the locations page.
    'farm_entity_access',
    // Needed by the configuration of farm_ui_map.
    'farm_ui_dashboard',
    'farm_ui_location',
  ];

  /**
   * Test that the saved parent matches where a location was dropped.
   */
  public function testDropPosition() {
    $this->drupalLogin($this->createUser([
      'access asset collection',
      'access locations overview',
      'administer assets',
      'view any asset',
    ]));

    // Create a location with a child, and another location beside it.
    $barn = $this->createLocation('Barn');
    $pen = $this->createLocation('Pen', $barn);
    $pasture = $this->createLocation('Pasture');

    // Dropping below a location makes it a sibling of that location.
    $this->dropLocation('Pen', 'Pasture', 0.9);
    $this->assertParents([], $pen);

    // Dropping onto a location makes it a child of that location.
    $this->dropLocation('Pen', 'Pasture', 0.5);
    $this->assertParents([$pasture->id()], $pen);

    // Dropping above a child location makes it a sibling of that child.
    $this->dropLocation('Barn', 'Pen', 0.1);
    $this->assertParents([$pasture->id()], $barn);
  }

  /**
   * Create a location asset.
   *
   * @param string $name
   *   The asset name.
   * @param \Drupal\asset\Entity\AssetInterface|null $parent
   *   The parent asset, if any.
   *
   * @return \Drupal\asset\Entity\AssetInterface
   *   The asset.
   */
  protected function createLocation(string $name, ?AssetInterface $parent = NULL): AssetInterface {
    $asset = Asset::create([
      'type' => 'location',
      'name' => $name,
      'is_location' => TRUE,
      'parent' => $parent ? [$parent] : [],
    ]);
    $asset->save();
    return $asset;
  }

  /**
   * Drag one location onto another on the locations page, and save.
   *
   * @param string $source
   *   Name of the location to drag.
   * @param string $target
   *   Name of the location to drop it on.
   * @param float $position
   *   Where to drop it, as a fraction of the height of the target.
   */
  protected function dropLocation(string $source, string $target, float $position): void {
    $this->drupalGet('locations');
    $this->assertNotEmpty($this->assertSession()->waitForElement('css', '.locations-tree a.title'));
    $this->getSession()->getPage()->pressButton('Toggle drag and drop');

    // WebDriver cannot perform an HTML drag and drop, so send the events.
    $script = <<<JS
      (function (source, target, position) {
        var find = function (name) {
          return Array.from(document.querySelectorAll('.locations-tree a.title'))
            .find((link) => link.textContent === name)
        }
        var dataTransfer = new DataTransfer()
        var send = function (type, element) {
          var rect = element.getBoundingClientRect()
          element.dispatchEvent(new DragEvent(type, {
            bubbles: true,
            cancelable: true,
            clientX: rect.left + rect.width / 2,
            clientY: rect.top + rect.height * position,
            dataTransfer: dataTransfer,
          }))
        }
        var from = find(source)
        send('dragstart', from)
        send('dragover', find(target))
        send('drop', find(target))
        send('dragend', from)
      })
JS;
    $args = json_encode([$source, $target, $position]);
    $this->getSession()->executeScript("$script(...$args)");
    $this->getSession()->getPage()->pressButton('Save');
    $this->assertSession()->pageTextContains('Updated the parent hierarchy of 1 asset.');
  }

  /**
   * Assert the parents of an asset.
   *
   * @param array $expected
   *   The expected parent IDs.
   * @param \Drupal\asset\Entity\AssetInterface $asset
   *   The asset.
   */
  protected function assertParents(array $expected, AssetInterface $asset): void {
    $storage = \Drupal::entityTypeManager()->getStorage('asset');
    $storage->resetCache();
    $parents = $storage->load($asset->id())->get('parent')->getValue();
    $this->assertEquals($expected, array_column($parents, 'target_id'));
  }

}
