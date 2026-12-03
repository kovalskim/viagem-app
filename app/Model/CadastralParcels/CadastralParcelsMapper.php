<?php

declare(strict_types=1);

namespace App\Model\CadastralParcels;

use Nextras\Dbal\Platforms\Data\Fqn;
use Nextras\Orm\Mapper\Dbal\Conventions\IConventions;
use Nextras\Orm\Mapper\Dbal\DbalMapper;

/**
 * @extends DbalMapper<CadastralParcel>
 */
final class CadastralParcelsMapper extends DbalMapper
{
	protected string|Fqn|null $tableName = 'cadastral_parcel';


	protected function createConventions(): IConventions
	{
		$conventions = parent::createConventions();

		// Natural-key FK (zoning_code -> cadastral_zoning.code) isn't recognized by the
		// default "_id suffix" convention, so the entity<->column mapping is explicit.
		$conventions->setMapping('zoning', 'zoning_code');

		// Routes INSERT/UPDATE values for this column through the custom %geom modifier
		// (registered in App\Core\GeometrySqlProcessorFactory) instead of a plain string bind.
		$conventions->setModifier('geometry', '%geom');

		return $conventions;
	}
}
