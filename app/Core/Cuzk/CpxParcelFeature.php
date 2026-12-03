<?php

declare(strict_types=1);

namespace App\Core\Cuzk;

use DOMElement;
use DOMXPath;

/**
 * Wraps a single <cp-ext:CadastralParcel> node and exposes its fields as typed accessors.
 */
final class CpxParcelFeature
{
	private const Namespaces = [
		'gml' => 'http://www.opengis.net/gml/3.2',
		'cp' => 'http://inspire.ec.europa.eu/schemas/cp/4.0',
		'cp-ext' => 'http://services.cuzk.cz/xsd/inspire/cp-ext/4.0',
		'base' => 'http://inspire.ec.europa.eu/schemas/base/3.3',
		'xlink' => 'http://www.w3.org/1999/xlink',
		'xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
	];


	public function __construct(
		private readonly DOMElement $element,
		private readonly DOMXPath $xpath,
	) {
	}


	private function inspireId(): string
	{
		return $this->text('.//base:localId');
	}


	private function zoningCode(): string
	{
		return explode('-', $this->nationalCadastralReference(), 2)[0];
	}


	private function label(): string
	{
		return $this->text('cp:label');
	}


	private function areaValue(): int
	{
		return (int) $this->text('cp:areaValue');
	}


	private function registryUpdatedAt(): string
	{
		return $this->text('cp:beginLifespanVersion');
	}


	private function landType(): ?string
	{
		return $this->codelistValue('cp-ext:landType');
	}


	private function landUse(): ?string
	{
		return $this->codelistValue('cp-ext:landUse');
	}


	private function geometryWkt(): string
	{
		$posList = $this->text('.//gml:exterior/gml:LinearRing/gml:posList');
		$numbers = preg_split('/\s+/', trim($posList));

		$points = [];
		for ($i = 0; $i < count($numbers); $i += 2) {
			$points[] = $numbers[$i] . ' ' . $numbers[$i + 1];
		}

		return 'POLYGON((' . implode(', ', $points) . '))';
	}


	/**
	 * @return array{
	 *     inspireId: string,
	 *     zoningCode: string,
	 *     label: string,
	 *     areaValue: int,
	 *     landType: ?string,
	 *     landUse: ?string,
	 *     geometryWkt: string,
	 *     registryUpdatedAt: string,
	 * }
	 */
	public function toArray(): array
	{
		return [
			'inspireId' => $this->inspireId(),
			'zoningCode' => $this->zoningCode(),
			'label' => $this->label(),
			'areaValue' => $this->areaValue(),
			'landType' => $this->landType(),
			'landUse' => $this->landUse(),
			'geometryWkt' => $this->geometryWkt(),
			'registryUpdatedAt' => $this->registryUpdatedAt(),
		];
	}


	private function nationalCadastralReference(): string
	{
		return $this->text('cp:nationalCadastralReference');
	}


	private function text(string $expression): string
	{
		$nodes = $this->xpath->query($expression, $this->element);
		assert($nodes !== false);

		$node = $nodes->item(0);
		if (!$node instanceof DOMElement) {
			return '';
		}

		return $node->textContent;
	}


	/**
	 * Codelist attributes (cp-ext:landType/landUse) carry their value as the last
	 * path segment of an xlink:href, e.g. ".../LandTypeValue/BuiltUpArea" -> "BuiltUpArea".
	 * Nil values (xsi:nil="true") mean "unknown" and map to null.
	 */
	private function codelistValue(string $expression): ?string
	{
		$nodes = $this->xpath->query($expression, $this->element);
		assert($nodes !== false);

		$node = $nodes->item(0);
		if (!$node instanceof DOMElement) {
			return null;
		}

		if ($node->getAttributeNS(self::Namespaces['xsi'], 'nil') === 'true') {
			return null;
		}

		$href = $node->getAttributeNS(self::Namespaces['xlink'], 'href');
		$segments = explode('/', rtrim($href, '/'));
		return end($segments) ?: null;
	}
}
