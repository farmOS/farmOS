<?php

declare(strict_types=1);

namespace Drupal\farm_ui_action\Plugin\Menu\LocalAction;

use Drupal\Core\Menu\LocalActionDefault;
use Drupal\Core\Routing\RouteMatchInterface;

/**
 * Creates an action link to add a log that is owned by the user of a page.
 */
class AddUserLog extends LocalActionDefault {

  /**
   * {@inheritdoc}
   */
  public function getOptions(RouteMatchInterface $route_match) {
    $options = parent::getOptions($route_match);
    if ($user_id = $route_match->getRawParameter('user')) {
      $options['query']['owner'] = $user_id;
    }
    return $options;
  }

}
