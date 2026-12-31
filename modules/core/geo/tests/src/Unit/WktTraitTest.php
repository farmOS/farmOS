<?php

declare(strict_types=1);

namespace Drupal\Tests\farm_geo\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\farm_geo\Traits\WktTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests for the WKT trait.
 */
#[Group('farm')]
class WktTraitTest extends UnitTestCase {

  use WktTrait;

  /**
   * Test that components of multi-geometries are combined individually.
   */
  #[DataProvider('multiGeometries')]
  public function testCombineMultiGeometries(string $multi, string $expected): void {
    $this->assertSame("GEOMETRYCOLLECTION (POINT (9 9),$expected)", $this->combineWkt(['POINT (9 9)', $multi]));
  }

  /**
   * Data provider for testCombineMultiGeometries().
   */
  public static function multiGeometries(): array {
    return [
      'MultiPoint' => ['MULTIPOINT (1 1, 2 2)', 'POINT (1 1),POINT (2 2)'],
      'MultiLineString' => ['MULTILINESTRING ((1 1, 2 2), (3 3, 4 4))', 'LINESTRING (1 1, 2 2),LINESTRING (3 3, 4 4)'],
      'MultiPolygon' => ['MULTIPOLYGON (((0 0, 1 0, 1 1, 0 0)))', 'POLYGON ((0 0, 1 0, 1 1, 0 0))'],
    ];
  }

}
