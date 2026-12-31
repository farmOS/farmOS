<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_flag\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\asset\Entity\Asset;
use Drupal\farm_flag\Entity\FarmFlag;
use Drupal\farm_flag\Form\EntityFlagActionForm;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests for the flag action.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class EntityFlagActionTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'asset',
    'entity',
    'farm_equipment',
    'farm_field',
    'farm_flag',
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
    $this->installEntitySchema('user');
    $this->installConfig(['farm_equipment']);
  }

  /**
   * Test that changes made before the form is submitted are not lost.
   */
  public function testChangeBeforeSubmit(): void {
    $user = $this->createUser(['view any equipment asset', 'update any equipment asset']);
    $this->setCurrentUser($user);
    FarmFlag::create(['id' => 'review', 'label' => 'Review'])->save();
    $assets = [];
    foreach (['Changed', 'Deleted'] as $name) {
      $assets[$name] = Asset::create(['name' => $name, 'type' => 'equipment']);
      $assets[$name]->save();
    }

    // Start the action. This stores the assets until the form is submitted.
    \Drupal::service('plugin.manager.action')->createInstance('entity:flag_action:asset')->executeMultiple(array_values($assets));

    // Rename one asset, and delete the other.
    $storage = \Drupal::entityTypeManager()->getStorage('asset');
    $storage->load($assets['Changed']->id())->set('name', 'New name')->save();
    $storage->load($assets['Deleted']->id())->delete();

    // Submit the form.
    $form_state = new FormState();
    $form_state->setValues(['flags' => ['review'], 'operation' => 'append']);
    \Drupal::service('form_builder')->submitForm(EntityFlagActionForm::class, $form_state, 'asset');
    $this->assertSame([], $form_state->getErrors());

    // Confirm that the asset was updated, and that nothing else changed.
    $asset = $storage->load($assets['Changed']->id());
    $this->assertSame('New name', $asset->label());
    $this->assertEquals(['review'], array_column($asset->get('flag')->getValue(), 'value'));
    $this->assertNull($storage->load($assets['Deleted']->id()));
  }

}
