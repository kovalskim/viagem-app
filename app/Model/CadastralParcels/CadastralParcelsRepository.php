<?php

declare(strict_types=1);

namespace App\Model\CadastralParcels;

use Nextras\Orm\Repository\Repository;

/**
 * @extends Repository<CadastralParcel>
 */
final class CadastralParcelsRepository extends Repository
{
	public static function getEntityClassNames(): array
	{
		return [CadastralParcel::class];
	}
}
