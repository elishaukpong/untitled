<?php


use App\Exceptions\ApiException;
use App\Exceptions\Hubspot\HubspotAPIKeyNotConfiguredException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class HubspotClient
{
	private const GET = 'GET';
	private const POST = 'POST';

	const DEFAULT_RESPONSES = [
		self::GET => 'Failed to GET data from HubSpot.',
		self::POST => 'Failed to POST data to HubSpot.'
	];

	private $http;

	/**
	 * @throws Throwable
	 */
	public function __construct()
	{
		$apiKey = \App\RemoteClients\config('services.hubspot.api_key');

		\App\RemoteClients\throw_if(empty($apiKey), HubspotAPIKeyNotConfiguredException::class);

		$this->http = Http::withHeaders(['Content-Type' => 'application/json'])
			->withToken($apiKey)
			->baseUrl(\App\RemoteClients\config('services.hubspot.base_url'));
	}

	/**
	 * @param string $endpoint
	 * @param array $query
	 * @return array
	 * @throws ConnectionException
	 * @throws Throwable
	 */
	public function get(string $endpoint, array $query = []): array
	{
		$response = $this->http->get($endpoint, $query);

		\App\RemoteClients\throw_if(
            !$response->successful(),
            ApiException::class,
            $this->getResponseReason($response, self::GET),
            $this->getResponseStatus($response)
        );

		return $response->json() ?? [];
	}

	/**
	 * @param string $endpoint
	 * @param array $payload
	 * @return array
	 * @throws Throwable
	 * @throws ConnectionException
	 */
	public function post(string $endpoint, array $payload): array
	{
		$response = $this->http->post($endpoint, $payload);

		\App\RemoteClients\throw_if(
            !$response->successful(),
            ApiException::class,
            $this->getResponseReason($response, self::POST),
            $this->getResponseStatus($response)
        );

		return $response->json() ?? [];
	}

	/**
	 * @param $response
	 * @return int
	 */
	protected function getResponseStatus($response): int
	{
		$status = $response?->status();

		return $status != 0 ? $status : Response::HTTP_INTERNAL_SERVER_ERROR;
	}

	/**
	 * @param $response
	 * @param string $type
	 * @return string
	 */
	protected function getResponseReason($response, string $type): string
	{
		$reason = $response?->reason();

		return ! empty($reason) ? $reason : self::DEFAULT_RESPONSES[$type];
	}
}
