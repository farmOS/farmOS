<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_owner\Functional;

use Drupal\Tests\farm_test\Functional\FarmBrowserTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests adding a log from the logs page of a user.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class UserLogOwnerTest extends FarmBrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'farm_activity',
    'farm_observation',
    'farm_owner',
    'farm_ui_action',
    'farm_ui_views',
  ];

  /**
   * Test that the user is selected as the owner of the log.
   */
  public function testOwner(): void {
    $this->drupalPlaceBlock('local_actions_block');
    $worker = $this->createUser([], 'Worker');
    $this->drupalLogin($this->createUser([
      'access log collection',
      'access user profiles',
      'create activity log',
      'create observation log',
      'view any log',
    ]));

    // Follow the links from the page of the user to the form.
    $this->drupalGet('/user/' . $worker->id() . '/logs');
    $this->clickLink('Add Log');
    $this->assertSession()->addressEquals('/log/add');
    $this->clickLink('Activity');
    $this->assertSession()->addressEquals('/log/add/activity');
    $this->assertEquals([$worker->id()], $this->getSession()->getPage()->findField('owner[]')->getValue());

    // Without a user, or with one that doesn't exist, nobody is selected.
    foreach ([[], ['owner' => '999'], ['owner' => ['x']]] as $query) {
      $this->drupalGet('/log/add/activity', ['query' => $query]);
      $this->assertSession()->statusCodeEquals(200);
      $this->assertEquals(['_none'], $this->getSession()->getPage()->findField('owner[]')->getValue());
    }
  }

}
