<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_log_asset\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\asset\Entity\Asset;
use Drupal\farm_log_asset\Hook\FormHooks;
use Drupal\log\Entity\Log;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Tests for assets that are prepopulated in log forms.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class LogAssetFormTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'asset',
    'entity',
    'farm_activity',
    'farm_equipment',
    'farm_field',
    'farm_log',
    'farm_log_asset',
    'file',
    'filter',
    'image',
    'log',
    'options',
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
    $this->installEntitySchema('asset');
    $this->installEntitySchema('log');
    $this->installEntitySchema('user');
    $this->installConfig(['farm_activity', 'farm_equipment']);
  }

  /**
   * Test that only assets that exist and may be viewed are prepopulated.
   */
  public function testPrepopulatedAssets(): void {
    // The first user may do anything, so it isn't used.
    $this->createUser();
    $user = $this->createUser(['view own equipment asset']);
    $this->setCurrentUser($user);
    $assets = [];
    foreach (['own' => $user->id(), 'other' => $this->createUser()->id()] as $name => $uid) {
      $assets[$name] = Asset::create(['name' => $name, 'type' => 'equipment', 'uid' => $uid]);
      $assets[$name]->save();
    }
    $requests = new RequestStack();
    $requests->push(new Request(['asset' => [$assets['own']->id(), $assets['other']->id(), '999']]));
    $log = Log::create(['type' => 'activity']);
    $hooks = new FormHooks(\Drupal::entityTypeManager(), $user, $requests);
    $hooks->entityPrepareForm($log, 'add', new FormState());
    $this->assertEquals([$assets['own']->id()], array_column($log->get('asset')->getValue(), 'target_id'));
  }

}
