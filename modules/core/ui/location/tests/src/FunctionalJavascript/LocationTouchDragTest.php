<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_ui_location\FunctionalJavascript;

use Behat\Mink\Driver\Selenium2Driver;
use Drupal\Tests\farm_test\FunctionalJavascript\FarmWebDriverTestBase;
use Drupal\asset\Entity\Asset;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests dragging locations with a finger.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class LocationTouchDragTest extends FarmWebDriverTestBase {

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
   * Test dragging a location onto another one by touch.
   */
  public function testTouchDrag() {
    $this->drupalLogin($this->createUser([
      'access asset collection',
      'access locations overview',
      'administer assets',
      'view any asset',
    ]));
    $assets = [];
    foreach (['Pen', 'Pasture'] as $name) {
      $assets[$name] = Asset::create([
        'type' => 'location',
        'name' => $name,
        'is_location' => TRUE,
      ]);
      $assets[$name]->save();
    }

    $this->drupalGet('locations');
    $this->assertNotEmpty($this->assertSession()->waitForElement('css', '.locations-tree a.title'));
    $this->getSession()->getPage()->pressButton('Toggle drag and drop');

    // Drag one location onto the other with a finger, and save.
    $this->touchDrag('Pen', 'Pasture');
    $this->getSession()->getPage()->pressButton('Save');
    $this->assertSession()->pageTextContains('Updated the parent hierarchy of 1 asset.');
    $storage = \Drupal::entityTypeManager()->getStorage('asset');
    $storage->resetCache();
    $parents = $storage->load($assets['Pen']->id())->get('parent')->getValue();
    $this->assertEquals([$assets['Pasture']->id()], array_column($parents, 'target_id'));
  }

  /**
   * Touch the name of a location, move to another one, and lift the finger.
   *
   * Another finger taps the tree during the drag, which must not end it.
   *
   * @param string $source
   *   Name of the location to drag.
   * @param string $target
   *   Name of the location to drop it on.
   */
  protected function touchDrag(string $source, string $target): void {
    $driver = $this->getSession()->getDriver();
    assert($driver instanceof Selenium2Driver);
    $this->getSession()->executeScript("document.querySelector('.locations-tree').scrollIntoView()");

    // Get the middle of each name, relative to the viewport.
    $points = [];
    foreach ([$source, $target, 'All locations'] as $name) {
      $script = <<<JS
        (function (name) {
          var link = Array.from(document.querySelectorAll('.locations-tree a.title'))
            .find((element) => element.textContent === name)
          var rect = link.getBoundingClientRect()
          return [Math.round(rect.left + rect.width / 2), Math.round(rect.top + rect.height / 2)]
        })
JS;
      $points[] = $this->getSession()->evaluateScript($script . '(' . json_encode($name) . ')');
    }
    [[$from_x, $from_y], [$to_x, $to_y], [$other_x, $other_y]] = $points;

    $move = fn (int $x, int $y) => [
      'type' => 'pointerMove',
      'duration' => 100,
      'x' => $x,
      'y' => $y,
    ];
    $down = ['type' => 'pointerDown', 'button' => 0];
    $up = ['type' => 'pointerUp', 'button' => 0];
    $pause = ['type' => 'pause', 'duration' => 100];
    $finger = fn (string $id, array $actions) => [
      'type' => 'pointer',
      'id' => $id,
      'parameters' => ['pointerType' => 'touch'],
      'actions' => $actions,
    ];
    // The actions of both fingers at the same position happen together.
    $driver->getWebDriverSession()->postActions([
      'actions' => [
        $finger('first', [
          $move($from_x, $from_y),
          $down,
          $move($from_x + 10, $from_y),
          $pause,
          $pause,
          $move($to_x, $to_y),
          $up,
        ]),
        $finger('second', [
          $move($other_x, $other_y),
          $pause,
          $pause,
          $down,
          $up,
          $pause,
          $pause,
        ]),
      ],
    ]);
  }

}
