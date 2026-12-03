<?php

declare(strict_types=1);

namespace App\Model\CadastralZonings;

use Nextras\Dbal\Platforms\Data\Fqn;
use Nextras\Orm\Mapper\Dbal\DbalMapper;

/**
 * @extends DbalMapper<CadastralZoning>
 */
final class CadastralZoningsMapper extends DbalMapper
{
	protected string|Fqn|null $tableName = 'cadastral_zoning';
}
