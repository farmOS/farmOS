<?php

declare(strict_types=1);

namespace Drupal\farm_ui_action\Plugin\Menu\LocalAction;

use Drupal\Core\Access\CsrfTokenGenerator;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Menu\LocalActionDefault;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Routing\RouteProviderInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Creates an action link for entity actions.
 */
class EntityAction extends LocalActionDefault {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    RouteProviderInterface $route_provider,
    protected CsrfTokenGenerator $csrfToken,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition, $route_provider);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    // @todo Use autowiring and remove this when the parent class does.
    // @see https://www.drupal.org/project/drupal/issues/3552110
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('router.route_provider'),
      $container->get('csrf_token'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getRouteParameters(RouteMatchInterface $route_match): array {
    $entity_types = [
      'asset',
      'log',
      'organization',
      'plan',
    ];
    $parameters = parent::getRouteParameters($route_match);
    foreach ($route_match->getParameters()->all() as $name => $value) {
      if (in_array($name, $entity_types)) {

        // The entity.[type].canonical routes include the full entity object.
        if ($value instanceof EntityInterface) {
          $parameters['entity'] = $value->id();
        }

        // Views routes only include the numeric entity ID.
        elseif (is_numeric($value)) {
          $parameters['entity'] = $value;
        }
      }
    }
    return $parameters;
  }

  /**
   * {@inheritdoc}
   */
  public function getOptions(RouteMatchInterface $route_match): array {
    $options = parent::getOptions($route_match);

    // Add a CSRF token to the action link, based on the entity ID.
    // This is used to prevent direct requests to the EntityActionController.
    // @see \Drupal\farm_ui_action\Controller\EntityActionController::execute()
    $options['query']['_token'] = $this->csrfToken->get((string) ($this->getRouteParameters($route_match)['entity'] ?? ''));

    return $options;
  }

}
