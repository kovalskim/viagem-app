<?php

declare(strict_types=1);

namespace App\Model\CadastralParcels;

use App\Model\CadastralZonings\CadastralZoning;
use App\Model\GeometryWrapper;
use Brick\Geo\Polygon;
use DateTimeImmutable;
use Nextras\Orm\Entity\Entity;

/**
 * Cadastral parcel (ČÚZK cp-ext:CadastralParcel).
 *
 * @property int $id {primary}
 * @property CadastralZoning $zoning {m:1 CadastralZoning::$parcels}
 * @property string $label
 * @property int $areaValue
 * @property ?string $landType
 * @property ?string $landUse
 * @property Polygon $geometry {wrapper GeometryWrapper}
 * @property string $inspireId
 * @property DateTimeImmutable $registryUpdatedAt
 * @property DateTimeImmutable $synchronizedAt {default now}
 */
final class CadastralParcel extends Entity
{
}
