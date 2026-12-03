<?php

declare(strict_types=1);

namespace App\Model;

use App\Model\CadastralParcels\CadastralParcelsRepository;
use App\Model\CadastralZonings\CadastralZoningsRepository;
use Nextras\Orm\Model\Model;

/**
 * @property-read CadastralZoningsRepository $cadastralZonings
 * @property-read CadastralParcelsRepository $cadastralParcels
 */
final class Orm extends Model
{
}
