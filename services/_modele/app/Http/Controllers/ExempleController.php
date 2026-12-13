<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExempleRequest;
use Illuminate\Http\JsonResponse;

// EXEMPLE — à supprimer après la copie.
class ExempleController extends Controller
{
    public function store(ExempleRequest $request): JsonResponse
    {
        return response()->json([
            'nom' => $request->validated('nom'),
            'utilisateur_id' => $request->utilisateurId(),
            'role' => $request->utilisateurRole(),
        ], 201);
    }
}
