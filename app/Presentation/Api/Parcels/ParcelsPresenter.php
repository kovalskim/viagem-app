<?php

declare(strict_types=1);

namespace App\Presentation\Api\Parcels;

use App\Model\CadastralParcels\CadastralParcelsGeoJsonService;
use Nette\Application\Responses\TextResponse;
use Nette\Application\UI\Presenter;

final class ParcelsPresenter extends Presenter
{
	public function __construct(
		private readonly CadastralParcelsGeoJsonService $geoJsonService,
	) {
		parent::__construct();
	}


	public function actionList(): void
	{
		$this->getHttpResponse()->setContentType('application/json');
		$this->sendResponse(new TextResponse($this->geoJsonService->toFeatureCollection()));
	}
}
