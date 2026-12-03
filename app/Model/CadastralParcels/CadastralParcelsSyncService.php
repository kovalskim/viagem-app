<?php

declare(strict_types=1);

namespace App\Model\CadastralParcels;

use App\Core\Cuzk\CpxWfsClient;
use App\Model\CadastralZonings\CadastralZoning;
use App\Model\Orm;
use Brick\Geo\Exception\GeometryIoException;
use Brick\Geo\Io\WktReader;
use Brick\Geo\Polygon;
use DateTimeImmutable;

final class CadastralParcelsSyncService
{
	public function __construct(
		private readonly CpxWfsClient $cpxWfsClient,
		private readonly Orm $orm,
	) {
	}


    /**
     * @param ?callable(int, int): void $onDownloadProgress
     * @param ?callable(string): void $onPhaseChange
     * @param ?callable(int, int): void $onProgress
     * @throws GeometryIoException
     */
	public function syncZoning(
		CadastralZoning $zoning,
		?callable $onDownloadProgress = null,
		?callable $onPhaseChange = null,
		?callable $onProgress = null,
	): int
	{
		$parcels = $this->cpxWfsClient->fetchParcelsForZoning($zoning->code, $onDownloadProgress, $onPhaseChange);
		$total = count($parcels);

		foreach ($parcels as $index => $data) {
			$parcel = $this->orm->cadastralParcels->getBy(['inspireId' => $data['inspireId']]) ?? new CadastralParcel();

			$parcel->zoning = $zoning;
			$parcel->label = $data['label'];
			$parcel->areaValue = $data['areaValue'];
			$parcel->landType = $data['landType'];
			$parcel->landUse = $data['landUse'];
			$geometry = (new WktReader())->read($data['geometryWkt']);
			assert($geometry instanceof Polygon);
			$parcel->geometry = $geometry;
			$parcel->inspireId = $data['inspireId'];
			$parcel->registryUpdatedAt = new DateTimeImmutable($data['registryUpdatedAt']);
			$parcel->synchronizedAt = new DateTimeImmutable();

			$this->orm->cadastralParcels->persist($parcel);

			if ($onProgress !== null) {
				$onProgress($index + 1, $total);
			}
		}

		$this->orm->cadastralParcels->flush();

		return $total;
	}
}
