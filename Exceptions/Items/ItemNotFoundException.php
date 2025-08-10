<?php

namespace App\Exceptions\Items;

use Illuminate\Http\Response;

class ItemNotFoundException extends \Exception
{
	public function __construct()
	{
		parent::__construct('Item not found', Response::HTTP_NOT_FOUND);
	}

	public function render()
	{
		return response([
			'message' => 'Item not found',
		], Response::HTTP_NOT_FOUND);
	}
}
