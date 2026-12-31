<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_owner\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\log\Entity\Log;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests for farmOS log owner logic.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class LogOwnerTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'entity',
    'farm_field',
    'farm_owner',
    'farm_owner_test',
    'log',
    'state_machine',
    'system',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('log');
    $this->installEntitySchema('user');
    $this->installConfig(['farm_owner_test']);
  }

  /**
   * Test that saving a log sets its owner.
   */
  public function testLogOwner() {

    // Create two users.
    $user1 = $this->createUser();
    $user2 = $this->createUser();

    // Test that a new log does not have an owner, if no one is logged in.
    $log = Log::create([
      'type' => 'test',
    ]);
    $log->save();
    $this->assertEmpty($log->get('owner')->referencedEntities());

    // Log in the first user.
    $this->setCurrentUser($user1);

    // Test that creating a log without any owners results in the current user
    // becoming an owner.
    $log = Log::create([
      'type' => 'test',
    ]);
    $log->save();
    $this->assertNotEmpty($log->get('owner')->referencedEntities());
    $this->assertEquals($user1->id(), $log->get('owner')->referencedEntities()[0]->id());

    // Test that creating a log with an owner does not override that owner.
    $log = Log::create([
      'type' => 'test',
      'owner' => [['target_id' => $user2->id()]],
    ]);
    $log->save();
    $this->assertNotEmpty($log->get('owner')->referencedEntities());
    $this->assertEquals(1, count($log->get('owner')->referencedEntities()));
    $this->assertEquals($user2->id(), $log->get('owner')->referencedEntities()[0]->id());
  }

  /**
   * Test that blocked users are only an option if they are an owner already.
   */
  public function testBlockedOwnerOptions(): void {
    // Someone who can manage users gets blocked users from the selection
    // handler.
    $admin = $this->createUser(['administer users']);
    $this->setCurrentUser($admin);
    $blocked = $this->createUser([], 'Former worker');
    $blocked->block()->save();
    $log = Log::create(['type' => 'test', 'owner' => [$blocked]]);
    $log->save();
    $other_log = Log::create(['type' => 'test', 'owner' => [$admin]]);
    $other_log->save();

    // Get the options from the widget.
    $options = function (Log $log) {
      $form = ['#parents' => []];
      $widget = \Drupal::service('plugin.manager.field.widget')->getInstance([
        'field_definition' => $log->getFieldDefinition('owner'),
        'configuration' => ['type' => 'options_select', 'settings' => []],
      ]);
      return $widget->formElement($log->get('owner'), 0, ['#required' => FALSE], $form, new FormState());
    };
    $element = $options($other_log);
    $this->assertArrayHasKey($admin->id(), $element['#options']);
    $this->assertArrayNotHasKey($blocked->id(), $element['#options']);
    $element = $options($log);
    $this->assertEquals('Former worker (blocked)', (string) $element['#options'][$blocked->id()]);
    $this->assertEquals([$blocked->id()], $element['#default_value']);

    // Someone who can't manage users doesn't lose the blocked owner either.
    $this->setCurrentUser($this->createUser());
    $element = $options($log);
    $this->assertEquals([$blocked->id()], $element['#default_value']);
  }

}
