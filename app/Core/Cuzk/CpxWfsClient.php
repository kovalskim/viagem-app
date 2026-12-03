<?php

declare(strict_types=1);

namespace App\Core\Cuzk;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use ZipArchive;

final class CpxWfsClient
{
	private const Endpoint = 'https://services.cuzk.gov.cz/wfs/inspire-cpx-wfs.asp';
	private const DataSetIdNamespace = 'CZ-00025712-CUZK_CPX';

	private const Namespaces = [
		'gml' => 'http://www.opengis.net/gml/3.2',
		'cp' => 'http://inspire.ec.europa.eu/schemas/cp/4.0',
		'cp-ext' => 'http://services.cuzk.cz/xsd/inspire/cp-ext/4.0',
		'base' => 'http://inspire.ec.europa.eu/schemas/base/3.3',
		'xlink' => 'http://www.w3.org/1999/xlink',
		'xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
	];


	public function __construct(
		private readonly HttpClientInterface $httpClient,
	) {
	}


	/**
	 * @param ?callable(int, int): void $onDownloadProgress
	 * @param ?callable(string): void $onPhaseChange notified with 'extracting' and 'parsing'
	 *        as the response moves past the (progress-reportable) download step
	 * @return list<array{
	 *     inspireId: string,
	 *     zoningCode: string,
	 *     label: string,
	 *     areaValue: int,
	 *     landType: ?string,
	 *     landUse: ?string,
	 *     geometryWkt: string,
	 *     registryUpdatedAt: string,
	 * }>
	 */
	public function fetchParcelsForZoning(string $zoningCode, ?callable $onDownloadProgress = null, ?callable $onPhaseChange = null): array
	{
		$xml = $this->requestSpatialDataSet($zoningCode, $onDownloadProgress, $onPhaseChange);

		if ($onPhaseChange !== null) {
			$onPhaseChange('parsing');
		}

		return $this->parseFeatureCollection($xml);
	}


	/**
	 * @param ?callable(int, int): void $onDownloadProgress
	 * @param ?callable(string): void $onPhaseChange
	 */
	private function requestSpatialDataSet(string $zoningCode, ?callable $onDownloadProgress, ?callable $onPhaseChange): string
	{
		$options = [
			'timeout' => 60,
			'query' => [
				'service' => 'WFS',
				'version' => '2.0.0',
				'request' => 'GetFeature',
				'storedQuery_id' => 'GetSpatialDataSet',
				'CRS' => 'http://www.opengis.net/def/crs/EPSG/0/5514',
				'DataSetIdCode' => 'CPX.SD.' . $zoningCode,
				'DataSetIdNamespace' => self::DataSetIdNamespace,
				'language' => 'cze',
				'zipped' => 'true',
			],
		];

		if ($onDownloadProgress !== null) {
			// Symfony calls this with (int $dlNow, int $dlSize, array $info); the extra $info
			// argument is simply not bound here.
			$options['on_progress'] = static function (int $dlNow, int $dlSize) use ($onDownloadProgress): void {
				$onDownloadProgress($dlNow, $dlSize);
			};
		}

		try {
			$response = $this->httpClient->request('GET', self::Endpoint, $options);
			$zipContent = $response->getContent();

			if ($onPhaseChange !== null) {
				$onPhaseChange('extracting');
			}

			return $this->extractXmlFromZip($zipContent);
		} catch (ExceptionInterface $e) {
			throw new CuzkServiceException('CPX WFS request failed: ' . $e->getMessage(), previous: $e);
		}
	}


	private function extractXmlFromZip(string $zipContent): string
	{
		$path = tempnam(sys_get_temp_dir(), 'cpx');
		assert($path !== false);
		file_put_contents($path, $zipContent);

		try {
			$zip = new ZipArchive();
			if ($zip->open($path) !== true) {
				throw new CuzkServiceException('Failed to open CPX spatial data set as a ZIP archive.');
			}

			$xml = $zip->getFromIndex(0);
			$zip->close();

			if ($xml === false) {
				throw new CuzkServiceException('CPX spatial data set ZIP archive is empty.');
			}

			return $xml;
		} finally {
			unlink($path);
		}
	}


	/**
	 * @return list<array{
	 *     inspireId: string,
	 *     zoningCode: string,
	 *     label: string,
	 *     areaValue: int,
	 *     landType: ?string,
	 *     landUse: ?string,
	 *     geometryWkt: string,
	 *     registryUpdatedAt: string,
	 * }>
	 */
	private function parseFeatureCollection(string $xml): array
	{
		$dom = new DOMDocument();
		if (!$dom->loadXML($xml)) {
			throw new CuzkServiceException('Failed to parse CPX WFS response as XML.');
		}

		$xpath = new DOMXPath($dom);
		foreach (self::Namespaces as $prefix => $uri) {
			$xpath->registerNamespace($prefix, $uri);
		}

		$nodes = $xpath->query('//base:member/cp-ext:CadastralParcel');
		assert($nodes !== false);

		$parcels = [];
		foreach ($nodes as $node) {
			assert($node instanceof DOMElement);
			$parcels[] = (new CpxParcelFeature($node, $xpath))->toArray();
		}

		return $parcels;
	}
}
