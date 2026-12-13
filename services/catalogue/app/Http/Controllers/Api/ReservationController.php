<?php

namespace App\Http\Controllers\Api;

use App\Support\Stock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

// /internal/stock/reservations : ghir commandes (X-Service-Token)
class ReservationController
{
    // 201 réservé ; 409 {message, produit_id}
    public function store(Request $request): Response|JsonResponse
    {
        $data = $request->validate([
            'reference'            => ['required', 'uuid'],
            'lignes'               => ['required', 'array', 'min:1', 'max:100'],
            'lignes.*.produit_id'  => ['required', 'integer', 'min:1'],
            'lignes.*.variante_id' => ['nullable', 'integer', 'min:1'],
            'lignes.*.quantite'    => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $refus = Stock::reserve($data['reference'], $data['lignes']);

        return $refus ? response()->json($refus, 409) : response()->noContent(201);
    }

    public function confirm(string $reference): Response|JsonResponse
    {
        return Stock::confirm($reference)
            ? response()->noContent()
            : response()->json(['message' => 'Réservation inconnue, expirée ou déjà libérée.'], 409);
    }

    public function destroy(string $reference): Response
    {
        Stock::release($reference);

        return response()->noContent();
    }
}
