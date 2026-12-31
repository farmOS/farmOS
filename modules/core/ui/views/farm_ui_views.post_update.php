<?php

/**
 * @file
 * Post update functions for farm_ui_views module.
 */

declare(strict_types=1);

use Drupal\views\Entity\View;

/**
 * Implements hook_removed_post_updates().
 */
function farm_ui_views_removed_post_updates() {
  return [
    'farm_ui_views_post_update_enable_collapsible_filter' => '4.x',
    'farm_ui_views_post_update_install_farm_export_csv' => '4.x',
    'farm_ui_views_post_update_farm_log_quantity' => '4.x',
  ];
}

/**
 * Keep login and access times on the People page up to date.
 */
function farm_ui_views_post_update_people_cache(): void {
  $view = View::load('farm_people');
  if (empty($view)) {
    return;
  }

  // Only change the cache settings if they are still the default ones.
  $display = &$view->getDisplay('default');
  if (($display['display_options']['cache']['type'] ?? '') !== 'tag') {
    return;
  }
  $display['display_options']['cache'] = [
    'type' => 'time',
    'options' => [
      'results_lifespan' => 60,
      'results_lifespan_custom' => 0,
      'output_lifespan' => 60,
      'output_lifespan_custom' => 0,
    ],
  ];
  $view->save();
}
