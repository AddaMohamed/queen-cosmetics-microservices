<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\CartCheckRequest;
use App\Support\Panier;
use Illuminate\Http\JsonResponse;

class CartController
{
    public function check(CartCheckRequest $request): JsonResponse
    {
        return response()->json(Panier::lines($request->input('items', [])));
    }
}
