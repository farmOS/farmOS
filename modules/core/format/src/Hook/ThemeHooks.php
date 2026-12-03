<?php

declare(strict_types=1);

namespace Drupal\farm_format\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\filter\FilterFormatInterface;
use Drupal\filter\FilterFormatRepositoryInterface;

/**
 * Theme hook implementations for farm_format.
 */
class ThemeHooks {

  use StringTranslationTrait;

  public function __construct(
    protected FilterFormatRepositoryInterface $filterFormatRepository,
  ) {}

  /**
   * Implements hook_element_info_alter().
   */
  #[Hook('element_info_alter')]
  public function elementInfoAlter(array &$info) {
    if (isset($info['text_format']['#process'])) {
      $info['text_format']['#process'][] = static::class . '::processTextFormat';
    }
  }

  /**
   * Process callback for text_format elements.
   *
   * Replaces the default Markdown icon under text fields with one that links
   * to a Markdown cheat sheet.
   *
   * @see \Drupal\markdown\Plugin\Filter\FilterMarkdown::processTextFormat()
   */
  public function processTextFormat(array &$element, FormStateInterface $form_state, array &$complete_form) {

    // Only adjust elements that use a text format with the Markdown filter.
    $format = $this->filterFormatRepository->getAllFormats()[$element['#format'] ?? ''] ?? NULL;
    if (!$format instanceof FilterFormatInterface || empty($format->get('filters')['markdown']['status'])) {
      return $element;
    }

    // Remove the Markdown module's own icon link.
    // Do this at render time, because #process callbacks run in module order,
    // and the Markdown module's callback may run after this one.
    $element['format']['#pre_render'][] = static function (array $format) {
      unset($format['help']['about']);
      return $format;
    };

    // Add our own markdown icon, linked directly to a cheat sheet.
    $element['format']['help'] = [
      '#type' => 'link',
      '#title' => Markup::create('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" width="16" height="16"><path fill-rule="evenodd" d="M14.85 3H1.15C.52 3 0 3.52 0 4.15v7.69C0 12.48.52 13 1.15 13h13.69c.64 0 1.15-.52 1.15-1.15v-7.7C16 3.52 15.48 3 14.85 3zM9 11H7V8L5.5 9.92 4 8v3H2V5h2l1.5 2L7 5h2v6zm2.99.5L9.5 8H11V5h2v3h1.5l-2.51 3.5z"></path></svg>'),
      '#url' => Url::fromUri('https://www.markdownguide.org/cheat-sheet/')->setOptions([
        'attributes' => [
          'target' => '_blank',
          'title' => $this->t('Markdown formatting is supported'),
        ],
      ]),
    ];

    return $element;
  }

}
