<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Model\CuzkCodelists\CuzkCodelistsSyncService;

final class SyncCuzkCodelistsTask
{
	public function __construct(
		private readonly CuzkCodelistsSyncService $syncService,
	) {
	}


	public function run(): void
	{
		$printer = new ConsoleProgressPrinter();
		$printer->line('Syncing ČÚZK codelists...');
		$count = $this->syncService->sync();
		$printer->line("  {$count} codelist values synced.");
	}
}
