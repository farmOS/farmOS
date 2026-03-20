<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_format\Kernel;

use Drupal\KernelTests\KernelTestBase;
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
