<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Response;

final class ApiException extends Exception
{
	public function __construct(?string $message, ?int $code, public readonly array $context = [])
	{
		$message = $message ?? 'An error occurred';
		$code = $code ?? Response::HTTP_INTERNAL_SERVER_ERROR;

		parent::__construct($message, $code);
	}

	public function context(): array
	{
		return $this->context;
	}
}
