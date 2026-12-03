<?php

declare(strict_types=1);

namespace App\Model\CadastralZonings;

use App\Model\CadastralParcels\CadastralParcel;
use Nextras\Orm\Entity\Entity;
use Nextras\Orm\Relationships\OneHasMany;

/**
 * Katastrální území (ČÚZK cp:zoning). Natural primary key: the ČÚZK zoning code.
 *
 * @property string $id {primary-proxy}
 * @property string $code {primary}
 * @property string $label
 * @property string $administrativeUnit
 * @property OneHasMany<CadastralParcel> $parcels {1:m CadastralParcel::$zoning}
 */
final class CadastralZoning extends Entity
{
}
