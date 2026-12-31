<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_ui_views\Functional;

use Drupal\Tests\farm_test\Functional\FarmBrowserTestBase;
use Drupal\views\Entity\View;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that the People page is not cached for long.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class PeopleCacheTest extends FarmBrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'farm_ui_views',
  ];

  /**
   * Test the maximum age, also after the update from tag based caching.
   */
  public function testMaxAge(): void {
    $this->drupalLogin($this->createUser(['access user profiles']));
    $this->drupalGet('/people');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->responseHeaderContains('X-Drupal-Cache-Max-Age', '60');

    // Restore the previous setting, and update it.
    $view = View::load('farm_people');
    $display = &$view->getDisplay('default');
    $new = $display['display_options']['cache'];
    $display['display_options']['cache'] = ['type' => 'tag', 'options' => []];
    $view->save();
    $this->drupalGet('/people');
    $this->assertSession()->responseHeaderContains('X-Drupal-Cache-Max-Age', '-1');
    \Drupal::moduleHandler()->loadInclude('farm_ui_views', 'php', 'farm_ui_views.post_update');
    farm_ui_views_post_update_people_cache();
    $this->assertEquals($new, View::load('farm_people')->getDisplay('default')['display_options']['cache']);
    $this->drupalGet('/people');
    $this->assertSession()->responseHeaderContains('X-Drupal-Cache-Max-Age', '60');
  }

}
