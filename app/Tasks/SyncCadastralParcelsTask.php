<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Model\CadastralParcels\CadastralParcelsSyncService;
use App\Model\CadastralZonings\CadastralZoning;
use App\Model\Orm;
use InvalidArgumentException;

final class SyncCadastralParcelsTask
{
	private const PhaseMessages = [
		'extracting' => 'Extracting downloaded archive...',
		'parsing' => 'Parsing XML...',
	];

	private readonly ConsoleProgressPrinter $printer;

	public function __construct(
		private readonly CadastralParcelsSyncService $syncService,
		private readonly Orm $orm,
	) {
		$this->printer = new ConsoleProgressPrinter();
	}


	/** @param list<string> $zoningCodes */
	public function run(array $zoningCodes): void
	{
		$zonings = $zoningCodes === [] ? $this->orm->cadastralZonings->findAll() : $this->resolveZonings($zoningCodes);

		foreach ($zonings as $zoning) {
			$this->printer->line("Syncing {$zoning->label} ({$zoning->code})...");
			$count = $this->syncService->syncZoning(
				$zoning,
				fn (int $downloaded, int $total) => $this->printer->progress($this->formatDownloadProgress($downloaded, $total)),
				fn (string $phase) => $this->printer->line('  ' . (self::PhaseMessages[$phase] ?? $phase)),
				fn (int $processed, int $total) => $this->printer->progress($this->formatProgressBar($processed, $total)),
			);
			$this->printer->line("  {$count} parcels synced.");
		}
	}


	private function formatDownloadProgress(int $downloaded, int $total): string
	{
		$downloadedMb = round($downloaded / 1_048_576, 1);

		if ($total === 0) {
			return "  Downloading: {$downloadedMb} MB";
		}

		$percent = (int) round($downloaded / $total * 100);
		$totalMb = round($total / 1_048_576, 1);
		return "  Downloading: {$downloadedMb} MB / {$totalMb} MB ({$percent}%)";
	}


	private function formatProgressBar(int $processed, int $total): string
	{
		$percent = $total > 0 ? (int) round($processed / $total * 100) : 100;
		$barWidth = 30;
		$filled = (int) round($barWidth * $percent / 100);
		$bar = str_repeat('=', $filled) . str_repeat(' ', $barWidth - $filled);

		return "  [{$bar}] {$percent}% ({$processed}/{$total})";
	}


	/**
	 * @param list<string> $zoningCodes
	 * @return list<CadastralZoning>
	 */
	private function resolveZonings(array $zoningCodes): array
	{
		return array_map(function (string $code): CadastralZoning {
			$zoning = $this->orm->cadastralZonings->getBy(['code' => $code]);
			if ($zoning === null) {
				throw new InvalidArgumentException("Unknown cadastral zoning code: {$code}");
			}

			return $zoning;
		}, $zoningCodes);
	}
}
