<?php

declare(strict_types=1);

namespace App\Core\Cuzk;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Fetches Czech labels for ČÚZK registry codelists (e.g. LandTypeValue, LandUseValue)
 * used as controlled vocabularies in the CPX WFS response - the WFS itself only ever
 * returns the bare English code, regardless of the "language" request parameter.
 *
 * This talks to the live registry; results are synced into the cuzk_codelist_value
 * table (see App\Model\CuzkCodelists\CuzkCodelistsSyncService) rather than fetched
 * on every request.
 */
final class CuzkCodelistClient
{
	private const RegistryEndpoint = 'https://services.cuzk.gov.cz/registry/codelist';

	public function __construct(
		private readonly HttpClientInterface $httpClient,
	) {
	}


	/** @return array<string, string> code => Czech label */
	public function fetchLabels(string $codelistName): array
	{
		try {
			$response = $this->httpClient->request(
				'GET',
				self::RegistryEndpoint . "/{$codelistName}/{$codelistName}.json",
				['timeout' => 15],
			);
			$data = $response->toArray();
		} catch (ExceptionInterface $e) {
			throw new CuzkServiceException('Failed to fetch ČÚZK codelist "' . $codelistName . '": ' . $e->getMessage(), previous: $e);
		}

		$items = $data['codelist']['containeditems'] ?? null;
		assert(is_array($items));

		$labels = [];
		foreach ($items as $item) {
			assert(is_array($item) && is_array($item['value']) && is_array($item['value']['label']));
			$code = basename((string) $item['value']['id']);
			$labels[$code] = (string) $item['value']['label']['text'];
		}

		return $labels;
	}
}
