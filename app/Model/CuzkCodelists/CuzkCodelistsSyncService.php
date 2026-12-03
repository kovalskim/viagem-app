<?php

declare(strict_types=1);

namespace App\Model\CuzkCodelists;

use App\Core\Cuzk\CuzkCodelistClient;
use Nextras\Dbal\Connection;

final class CuzkCodelistsSyncService
{
	/** @var list<string> */
	private const Codelists = ['LandTypeValue', 'LandUseValue'];

	public function __construct(
		private readonly CuzkCodelistClient $codelistClient,
		private readonly Connection $connection,
	) {
	}


	public function sync(): int
	{
		$count = 0;

		foreach (self::Codelists as $codelistName) {
			foreach ($this->codelistClient->fetchLabels($codelistName) as $code => $label) {
				$this->connection->query('
					INSERT INTO cuzk_codelist_value (codelist, code, label)
					VALUES (%s, %s, %s)
					ON CONFLICT (codelist, code) DO UPDATE SET label = EXCLUDED.label
				', $codelistName, $code, $label);

				$count++;
			}
		}

		return $count;
	}
}
