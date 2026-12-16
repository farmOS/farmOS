<?php

/**
 * @file
 * Post update hooks for the farm_ui module.
 */

declare(strict_types=1);

/**
 * Install the farm_ui_term module.
 */
function farm_ui_post_update_install_farm_ui_term() {
  if (!\Drupal::service('module_handler')->moduleExists('farm_ui_term')) {
    \Drupal::service('module_installer')->install(['farm_ui_term']);
  }
}

/**
 * Install the farm_ui_search module and index all assets and logs.
 */
function farm_ui_post_update_install_farm_ui_search(&$sandbox) {

  // Install farm_ui_search.
  if (!\Drupal::service('module_handler')->moduleExists('farm_ui_search')) {
    \Drupal::service('module_installer')->install(['farm_ui_search']);
  }

  // Index all existing assets and logs.
  // This will be run as a batch operation.
  /** @var \Drupal\search_api\IndexInterface|null $index */
  $index = \Drupal::entityTypeManager()->getStorage('search_api_index')->load('default');
  if (!$index) {
    return;
  }

  // Prepare the batch tracking information.
  if (!isset($sandbox['asset_ids'])) {

    // Query the database for all asset and log IDs.
    // Save it to $sandbox for future reference.
    $sandbox['asset_ids'] = array_values(\Drupal::entityQuery('asset')->accessCheck(FALSE)->execute());
    $sandbox['log_ids'] = array_values(\Drupal::entityQuery('log')->accessCheck(FALSE)->execute());

    // If there are no assets or logs, bail.
    if (empty($sandbox['asset_ids']) && empty($sandbox['log_ids'])) {
      return;
    }

    // Track progress.
    $sandbox['total'] = count($sandbox['asset_ids']) + count($sandbox['log_ids']);
    $sandbox['current_asset'] = 0;
    $sandbox['current_log'] = 0;
    $sandbox['#finished'] = 0;
  }

  // Track and index the next 50 assets or logs (50 total) in the search index.
  $asset_chunk = array_slice($sandbox['asset_ids'], $sandbox['current_asset'], 50);
  $remaining = 50 - count($asset_chunk);
  $log_chunk = array_slice($sandbox['log_ids'], $sandbox['current_log'], $remaining);

  // Add the entities to the index's tracker. The content entity datasource
  // identifies items by entity id and language, so the ids must be qualified
  // with the site's default language code.
  $langcode = \Drupal::languageManager()->getDefaultLanguage()->getId();
  $index->startBatchTracking();
  if ($asset_chunk) {
    $index->trackItemsInserted('entity:asset', array_map(function ($id) use ($langcode) {
      return $id . ':' . $langcode;
    }, $asset_chunk));
  }
  if ($log_chunk) {
    $index->trackItemsInserted('entity:log', array_map(function ($id) use ($langcode) {
      return $id . ':' . $langcode;
    }, $log_chunk));
  }
  $index->stopBatchTracking();

  // Index the tracked items now, rather than waiting for cron.
  $index->indexItems(count($asset_chunk) + count($log_chunk));

  // Update progress.
  $sandbox['current_asset'] += count($asset_chunk);
  $sandbox['current_log'] += count($log_chunk);
  $sandbox['#finished'] = ($sandbox['current_asset'] + $sandbox['current_log']) / $sandbox['total'];
}
