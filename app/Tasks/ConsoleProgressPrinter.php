<?php

declare(strict_types=1);

namespace App\Tasks;

final class ConsoleProgressPrinter
{
	private bool $progressLineOpen = false;


	public function line(string $text): void
	{
		if ($this->progressLineOpen) {
			echo "\n";
			$this->progressLineOpen = false;
		}

		echo "{$text}\n";
	}


	public function progress(string $text): void
	{
		echo "\r{$text}";
		$this->progressLineOpen = true;
	}
}
