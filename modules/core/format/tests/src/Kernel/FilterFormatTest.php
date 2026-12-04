<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_format\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\filter\Entity\FilterFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests for the farm_format module.
 */
#[Group('farm')]
#[RunTestsInSeparateProcesses]
class FilterFormatTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'filter',
    'farm_format',
    'markdown',
    'system',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['farm_format']);
    $this->installEntitySchema('user');
  }

  /**
   * Tests that the default filter format is installed.
   */
  public function testDefaultFilterFormat(): void {

    // Verify the format exists and is enabled.
    $format = FilterFormat::load('default');
    $this->assertInstanceOf(FilterFormat::class, $format);
    $this->assertTrue($format->status());
    $this->assertSame('Default', $format->label());

    // Verify the expected filters are enabled.
    $filters = $format->get('filters');
    ksort($filters);
    $this->assertSame([
      'markdown',
    ], array_keys($filters));
    foreach ($filters as $id => $filter) {
      $this->assertSame($id, $filter['id']);
      $this->assertTrue($filter['status'], sprintf('The %s filter is enabled.', $id));
    }

    // Verify the filter weights.
    $this->assertSame(0, $filters['markdown']['weight']);
  }

  /**
   * Provides text and expected output for testFilteredText().
   */
  public static function provideFilteredText(): array {
    return [
      'plain' => [
        'Hello world',
        '<p>Hello world</p>',
      ],
      'newlines' => [
        "Line one\nLine two\n\nParagraph two",
        "<p>Line one\nLine two</p>\n<p>Paragraph two</p>",
      ],
      'allowed_tags' => [
        'Some <em>em</em> and <strong>strong</strong> text.',
        '<p>Some <em>em</em> and <strong>strong</strong> text.</p>',
      ],
      'raw_html' => [
        '<div class="note">Some note content</div>',
        '<div class="note">Some note content</div>',
      ],
      'script_tag' => [
        'Before <script>alert(1)</script>after',
        '<p>Before &lt;script&gt;alert(1)&lt;/script&gt;after</p>',
      ],
      'bare_url' => [
        'Visit https://example.com now',
        '<p>Visit <a href="https://example.com">https://example.com</a> now</p>',
      ],
      'long_url' => [
        'See http://example.com/' . str_repeat('a', 100) . ' end',
        '<p>See <a href="http://example.com/' . str_repeat('a', 100) . '">http://example.com/' . str_repeat('a', 100) . '</a> end</p>',
      ],
      'image' => [
        '<img src="a.png" data-entity-type="file" data-entity-uuid="01234567-89ab-cdef-0123-456789abcdef">',
        '<img src="a.png">',
      ],
      'heading_id' => [
        '<h2 id="jump-section">Heading</h2>',
        '<h2 id="jump-section">Heading</h2>',
      ],

      // Markdown formatting.
      'md_heading' => [
        '## Heading two',
        '<h2>Heading two</h2>',
      ],
      'md_heading_h1' => [
        '# Heading one',
        'Heading one',
      ],
      'md_bold_italic' => [
        'Some **bold** and *italic* text',
        '<p>Some <strong>bold</strong> and <em>italic</em> text</p>',
      ],
      'md_strike' => [
        'Some ~~struck~~ text',
        '<p>Some <del>struck</del> text</p>',
      ],
      'md_blockquote' => [
        '> quoted text',
        "<blockquote>\n<p>quoted text</p>\n</blockquote>",
      ],
      'md_link' => [
        '[example](https://example.com)',
        '<p><a href="https://example.com">example</a></p>',
      ],
      'md_image' => [
        '![Alt text](image.png)',
        '<p><img src="image.png" alt="Alt text"></p>',
      ],
      'md_ordered_list' => [
        "1. item one\n2. item two",
        "<ol>\n<li>item one</li>\n<li>item two</li>\n</ol>",
      ],
      'md_unordered_list' => [
        "- item one\n- item two",
        "<ul>\n<li>item one</li>\n<li>item two</li>\n</ul>",
      ],
      'md_task_list' => [
        "- [ ] todo item\n- [x] done item",
        "<ul>\n<li><input disabled type=\"checkbox\"> todo item</li>\n<li><input checked disabled type=\"checkbox\"> done item</li>\n</ul>",
      ],
      'md_table' => [
        "a | b\n--- | ---\n1 | 2",
        "<table>\n<thead>\n<tr>\n<th>a</th>\n<th>b</th>\n</tr>\n</thead>\n<tbody>\n<tr>\n<td>1</td>\n<td>2</td>\n</tr>\n</tbody>\n</table>",
      ],
      'md_fenced_code' => [
        "Text before\n\n```\ncode block line\n```\n\nText after",
        "<p>Text before</p>\n<pre><code>code block line\n</code></pre>\n<p>Text after</p>",
      ],
      'md_hard_break' => [
        "Line one  \nLine two",
        "<p>Line one<br>\nLine two</p>",
      ],
      'md_hr' => [
        '---',
        '<hr>',
      ],
    ];
  }

  /**
   * Tests that the default filter format filters text as expected.
   */
  #[DataProvider('provideFilteredText')]
  public function testFilteredText(string $text, string $expected): void {
    $markup = $this->processText($text);
    $this->assertSame($expected, (string) $markup);
  }

  /**
   * Test that text_format elements show icon link to cheat sheet.
   */
  public function testMarkdownCheatSheetLink(): void {
    $user = $this->createUser(['use text format default']);
    $this->setCurrentUser($user);
    $form = $this->buildTextFormatForm('default');
    $html = (string) \Drupal::service('renderer')->renderInIsolation($form);
    $this->assertStringContainsString('<svg', $html);
    $this->assertStringContainsString('Markdown formatting is supported', $html);
    $this->assertStringContainsString('https://www.markdownguide.org/cheat-sheet/', $html);
    $this->assertStringNotContainsString('filter/tips', $html);
  }

  /**
   * Builds and processes a form with a single text_format element.
   */
  protected function buildTextFormatForm(string $format_id) {
    $form = [
      'text' => [
        '#type' => 'text_format',
        '#format' => $format_id,
        '#title' => 'Test',
      ],
    ];
    $form_state = new FormState();
    $form_state->setRequestMethod('POST');
    $form_state->setCached();
    $form_builder = \Drupal::formBuilder();
    $form_builder->prepareForm('farm_format_help_text', $form, $form_state);
    $form_builder->processForm('farm_format_help_text', $form, $form_state);
    return $form;
  }

  /**
   * Processes text with the default filter format.
   */
  protected function processText(string $text) {
    $build = [
      '#type' => 'processed_text',
      '#text' => $text,
      '#format' => 'default',
      '#langcode' => 'en',
    ];
    return \Drupal::service('renderer')->renderInIsolation($build);
  }

}
