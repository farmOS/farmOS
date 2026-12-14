<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_log\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests for farmOS log actions.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class LogActionsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'asset',
    'log',
    'entity',
    'farm_log',
    'farm_log_test',
    'state_machine',
    'user',
  ];

  /**
   * The action manager.
   *
   * @var \Drupal\Core\Action\ActionManager
   */
  protected $actionManager;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('log');
    $this->installEntitySchema('user');
    $this->installConfig([
      'farm_log',
      'farm_log_test',
    ]);
  }

  /**
   * Tests that the mark as abandoned action sets the right state.
   */
  public function testMarkAsAbandonedAction() {
    /** @var \Drupal\farm_log\Plugin\Action\LogMarkAsAbandoned $action */
    $action = \Drupal::service('plugin.manager.action')->createInstance('log_mark_as_abandoned_action');
    $storage = \Drupal::entityTypeManager()->getStorage('log');
    /** @var \Drupal\log\Entity\LogInterface $new_log */
    $new_log = $storage->create([
      'type' => 'bar',
      'name' => $this->randomMachineName(),
      'status' => 'pending',
    ]);
    $new_log->save();
    $action->execute($new_log);
    /** @var \Drupal\log\Entity\LogInterface $log */
    $log = $storage->load($new_log->id());
    $this->assertEquals('abandoned', $log->get('status')->value);
    $this->assertEquals('Marked as abandoned.', $log->get('revision_log_message')->value);
  }

}
