<?php

declare(strict_types=1);

namespace App\Model\CadastralParcels;

use Nextras\Dbal\Connection;

final class CadastralParcelsGeoJsonService
{
	public function __construct(
		private readonly Connection $connection,
	) {
	}


	public function toFeatureCollection(): string
	{
		$collection = $this->connection->query('
			SELECT jsonb_build_object(
				\'type\', \'FeatureCollection\',
				\'features\', COALESCE(jsonb_agg(
					jsonb_build_object(
						\'type\', \'Feature\',
						\'geometry\', ST_AsGeoJSON(ST_Transform(p.geometry, 4326))::jsonb,
						\'properties\', jsonb_build_object(
							\'id\', p.id,
							\'label\', p.label,
							\'landType\', p.land_type,
							\'landTypeLabel\', lt.label,
							\'landUse\', p.land_use,
							\'landUseLabel\', lu.label,
							\'areaValue\', p.area_value,
							\'zoningLabel\', z.label,
							\'municipality\', z.administrative_unit,
							\'registryUpdatedAt\', p.registry_updated_at,
							\'synchronizedAt\', p.synchronized_at
						)
					)
				), \'[]\'::jsonb)
			)::text AS collection
			FROM cadastral_parcel p
			JOIN cadastral_zoning z ON z.code = p.zoning_code
			LEFT JOIN cuzk_codelist_value lt ON lt.codelist = \'LandTypeValue\' AND lt.code = p.land_type
			LEFT JOIN cuzk_codelist_value lu ON lu.codelist = \'LandUseValue\' AND lu.code = p.land_use
		')->fetchField();

		assert(is_string($collection));

		return $collection;
	}
}
