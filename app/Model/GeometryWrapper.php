<?php

declare(strict_types=1);

namespace App\Model;

use Brick\Geo\Io\EwkbReader;
use Brick\Geo\Polygon;
use Nextras\Orm\Entity\ImmutableValuePropertyWrapper;

/**
 * Converts between the raw hex-encoded EWKB string Postgres/PDO returns for a
 * `geometry` column and a Brick\Geo\Polygon value object.
 *
 * Writing back produces WKT text; GeometrySqlProcessorFactory's %geom modifier
 * wraps it in ST_GeomFromText(..., srid) so Postgres stores it as a real geometry.
 */
final class GeometryWrapper extends ImmutableValuePropertyWrapper
{
	public function convertToRawValue(mixed $value): string
    {
		assert($value instanceof Polygon);
		return $value->asText();
	}


	public function convertFromRawValue(mixed $value): Polygon
    {
		assert(is_string($value));
		$geometry = (new EwkbReader())->read((string) hex2bin($value));
		assert($geometry instanceof Polygon);
		return $geometry;
	}
}
