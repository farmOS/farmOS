<?php

declare(strict_types=1);

namespace Drupal\farm_owner\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Link;
use Drupal\Core\Routing\RouteMatchInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Theme hook implementations for farm_owner.
 */
class ThemeHooks {

  public function __construct(
    protected RouteMatchInterface $routeMatch,
    protected RequestStack $requestStack,
  ) {}

  /**
   * Implements hook_preprocess_HOOK() for entity_add_list.
   *
   * Passes the owner in the URL of /log/add on to the form of each log type.
   */
  #[Hook('preprocess_entity_add_list')]
  public function preprocessEntityAddList(array &$variables): void {
    if ($this->routeMatch->getRouteName() !== 'entity.log.add_page') {
      return;
    }
    $variables['#cache']['contexts'][] = 'url.query_args:owner';
    $query = $this->requestStack->getCurrentRequest()->query->all();
    if (empty($query['owner'])) {
      return;
    }
    foreach ($variables['bundles'] ?? [] as $bundle) {
      if (($bundle['add_link'] ?? NULL) instanceof Link) {
        $bundle['add_link']->getUrl()->mergeOptions(['query' => ['owner' => $query['owner']]]);
      }
    }
  }

}
