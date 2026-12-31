<?php

declare(strict_types=1);

namespace Drupal\Tests\asset\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\asset\Entity\Asset;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests for the asset archive and unarchive actions.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class AssetArchiveActionTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'asset',
    'asset_test',
    'entity',
    'system',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('asset');
    $this->installEntitySchema('user');
    $this->installConfig(['asset_test']);
  }

  /**
   * Test that only valid assets are archived and unarchived.
   */
  public function testValidation(): void {
    $storage = \Drupal::entityTypeManager()->getStorage('asset');
    $actions = \Drupal::service('plugin.manager.action');
    foreach (['asset_archive_action' => FALSE, 'asset_unarchive_action' => TRUE] as $action => $archived) {
      $valid = Asset::create(['type' => 'default', 'name' => 'Valid', 'archived' => $archived]);
      $valid->save();

      // The name is required.
      $invalid = Asset::create(['type' => 'default', 'name' => '', 'archived' => $archived]);
      $invalid->save();
      foreach ([$valid, $invalid] as $asset) {
        $actions->createInstance($action)->execute($asset);
      }
      $this->assertEquals(!$archived, (bool) $storage->loadUnchanged($valid->id())->get('archived')->value);
      $this->assertEquals($archived, (bool) $storage->loadUnchanged($invalid->id())->get('archived')->value);
      $this->assertCount(1, \Drupal::messenger()->deleteByType('warning'));
    }
  }

}
