<?php

declare(strict_types=1);

namespace App\Model;

use Nextras\Dbal\IConnection;
use Nextras\Dbal\ISqlProcessorFactory;
use Nextras\Dbal\SqlProcessor;

/**
 * Registers the %geom custom modifier used by CadastralParcelsMapper so that writing
 * the `geometry` column wraps the WKT value in ST_GeomFromText(..., 5514) instead of
 * binding it as a plain string.
 */
final class GeometrySqlProcessorFactory implements ISqlProcessorFactory
{
	public function create(IConnection $connection): SqlProcessor
	{
		$processor = new SqlProcessor($connection->getPlatform());
		$processor->setCustomModifier('geom', function (SqlProcessor $processor, mixed $value, string $type): string {
			return 'ST_GeomFromText(' . $processor->processModifier('s', $value) . ', 5514)';
		});
		return $processor;
	}
}
