<?php

namespace App\Exceptions\Hubspot;

use Illuminate\Http\Response;
use RuntimeException;

final class HubspotAPIKeyNotConfiguredException extends RuntimeException
{
	public function __construct()
	{
		parent::__construct('HubSpot API key is not configured.', Response::HTTP_BAD_REQUEST);
	}

}
