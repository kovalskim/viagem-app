<?php declare(strict_types=1);

namespace App\Presentation\Home;

use Nette;


final class HomePresenter extends Nette\Application\UI\Presenter
{
	public function __construct(
		private readonly string $mapyApiKey,
	) {
		parent::__construct();
	}


	public function renderDefault(): void
	{
		$this->template->mapyApiKey = $this->mapyApiKey;
	}
}
