<?php

namespace App\Exceptions\Hubspot;

use Illuminate\Http\Response;
use RuntimeException;

final class HubspotContactNotFoundByIdException extends RuntimeException
{
	public function __construct()
	{
		parent::__construct('No contact found with the provided ID.', Response::HTTP_NOT_FOUND);
    }
}
