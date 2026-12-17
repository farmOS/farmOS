<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_category\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\asset\Entity\Asset;
use Drupal\farm_category\Form\CategorizeActionForm;
use Drupal\log\Entity\Log;
use Drupal\taxonomy\Entity\Term;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests for the categorize actions.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class CategorizeActionTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'asset',
    'log',
    'entity',
    'farm_asset_category',
    'farm_category',
    'farm_equipment',
    'farm_field',
    'farm_harvest',
    'farm_log',
    'farm_log_category',
    'filter',
    'user',
    'state_machine',
    'system',
    'taxonomy',
    'text',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('asset');
    $this->installEntitySchema('log');
    $this->installEntitySchema('taxonomy_term');
    $this->installEntitySchema('user');
    $this->installConfig([
      'farm_equipment',
      'farm_harvest',
    ]);
  }

  /**
   * Test the asset categorize action.
   */
  public function testCategorizeAssetAction(): void {

    // Create a user with permission to update equipment assets.
    $user = $this->createUser(['update any equipment asset']);
    $this->setCurrentUser($user);

    // Create asset categories.
    $category1 = Term::create(['name' => 'Category 1', 'vid' => 'asset_category']);
    $category1->save();
    $category2 = Term::create(['name' => 'Category 2', 'vid' => 'asset_category']);
    $category2->save();

    // Create two equipment assets.
    $asset1 = Asset::create([
      'name' => 'Test equipment 1',
      'type' => 'equipment',
    ]);
    $asset1->save();
    $asset2 = Asset::create([
      'name' => 'Test equipment 2',
      'type' => 'equipment',
    ]);
    $asset2->save();

    // Confirm that the assets do not have any categories.
    $this->assertHasCategories('asset', $asset1->id(), []);
    $this->assertHasCategories('asset', $asset2->id(), []);

    // Confirm that the action can append a category.
    $this->assertCategorizeAction('asset', [$asset1], [$category1], 'append');
    $this->assertHasCategories('asset', $asset1->id(), [$category1]);

    // Confirm that the action can replace a category.
    $this->assertCategorizeAction('asset', [$asset1], [$category2], 'replace');
    $this->assertHasCategories('asset', $asset1->id(), [$category2]);

    // Confirm that the action can append another category.
    $this->assertCategorizeAction('asset', [$asset1], [$category1], 'append');
    $this->assertHasCategories('asset', $asset1->id(), [$category1, $category2]);

    // Confirm that the action can remove all categories.
    $this->assertCategorizeAction('asset', [$asset1], [], 'replace');
    $this->assertHasCategories('asset', $asset1->id(), []);
  }

  /**
   * Test the log categorize action.
   */
  public function testCategorizeLogAction(): void {

    // Create a user with permission to update harvest logs.
    $user = $this->createUser(['update any harvest log']);
    $this->setCurrentUser($user);

    // Create two log categories.
    $category1 = Term::create(['name' => 'Category 1', 'vid' => 'log_category']);
    $category1->save();
    $category2 = Term::create(['name' => 'Category 2', 'vid' => 'log_category']);
    $category2->save();

    // Create two harvest logs.
    $log1 = Log::create([
      'name' => 'Test log 1',
      'type' => 'harvest',
    ]);
    $log1->save();
    $log2 = Log::create([
      'name' => 'Test log 1',
      'type' => 'harvest',
    ]);
    $log2->save();

    // Confirm that the logs do not have any categories.
    $this->assertHasCategories('log', $log1->id(), []);
    $this->assertHasCategories('log', $log2->id(), []);

    // Confirm that the action can append a category.
    $this->assertCategorizeAction('log', [$log1], [$category1], 'append');
    $this->assertHasCategories('log', $log1->id(), [$category1]);

    // Confirm that the action can replace a category.
    $this->assertCategorizeAction('log', [$log1], [$category2], 'replace');
    $this->assertHasCategories('log', $log1->id(), [$category2]);

    // Confirm that the action can append another category.
    $this->assertCategorizeAction('log', [$log1], [$category1], 'append');
    $this->assertHasCategories('log', $log1->id(), [$category1, $category2]);

    // Confirm that the action can remove all categories.
    $this->assertCategorizeAction('log', [$log1], [], 'replace');
    $this->assertHasCategories('log', $log1->id(), []);
  }

  /**
   * Helper method for checking an entity's categories.
   *
   * @param string $entity_type
   *   The entity type.
   * @param string $entity_id
   *   An asset or log entity ID.
   * @param \Drupal\taxonomy\Entity\Term[] $categories
   *   A list of category terms.
   */
  protected function assertHasCategories(string $entity_type, string $entity_id, array $categories) {
    /** @var \Drupal\Core\Entity\ContentEntityInterface $entity */
    $entity = \Drupal::entityTypeManager()->getStorage($entity_type)->load($entity_id);
    $actual = array_map(
      static fn (Term $term) => $term->id(),
      $entity->get('category')->referencedEntities()
    );
    $expected = array_map(
      static fn (Term $term) => $term->id(),
      $categories
    );
    sort($actual);
    sort($expected);
    $this->assertSame($expected, $actual);
  }

  /**
   * Helper method for testing categorize action.
   *
   * @param string $entity_type
   *   The entity type ("asset" or "log").
   * @param \Drupal\asset\Entity\AssetInterface[]|\Drupal\log\Entity\LogInterface[] $entities
   *   An array of asset or log entities.
   * @param \Drupal\taxonomy\Entity\Term[] $categories
   *   A list of category terms.
   * @param string|null $operation
   *   The category assignment operation ("append" or "replace").
   */
  protected function assertCategorizeAction(string $entity_type, array $entities, array $categories = [], ?string $operation = NULL): void {

    // Load the appropriate action plugin based on entity type.
    switch ($entity_type) {

      // Asset categorize action.
      case 'asset':
        /** @var \Drupal\farm_category\Plugin\Action\AssetCategorize $action */
        $action = \Drupal::service('plugin.manager.action')->createInstance('asset_categorize_action');
        break;

      // Log categorize action.
      case 'log':
        /** @var \Drupal\farm_category\Plugin\Action\LogCategorize $action */
        $action = \Drupal::service('plugin.manager.action')->createInstance('log_categorize_action');
        break;

      default:
        return;
    }

    // Execute the action on the entities.
    // This only populates the entity_categorize_confirm temp store with the
    // entity IDs. We submit the confirmation form next to complete the action.
    $action->executeMultiple($entities);

    // Submit the categorize action confirmation form with the specified
    // category IDs and operation.
    $form_state = new FormState();
    $form_state->setValues([
      'category' => array_map(fn ($category) => (string) $category->id(), $categories),
      'operation' => $operation,
    ]);
    \Drupal::service('form_builder')->submitForm(CategorizeActionForm::class, $form_state, $entity_type, $entity_type . '_category');

    // Confirm there are no errors.
    $this->assertFalse($form_state->hasAnyErrors());
  }

}
