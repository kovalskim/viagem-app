<?php

declare(strict_types=1);

namespace App\Model\CadastralZonings;

use Nextras\Orm\Repository\Repository;

/**
 * @extends Repository<CadastralZoning>
 */
final class CadastralZoningsRepository extends Repository
{
	public static function getEntityClassNames(): array
	{
		return [CadastralZoning::class];
	}
}
