<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Support\PasserCommande;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController
{
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $reference = strtolower((string) ($request->header('Idempotency-Key') ?: Str::uuid()));
        if (! Str::isUuid($reference)) {
            throw ValidationException::withMessages(['Idempotency-Key' => 'Clé de commande invalide.']);
        }

        // Double clic : jouj requêtes b nafs l'clé, wa7da bark li kat khdem
        if (! DB::scalar('SELECT pg_try_advisory_lock(hashtextextended(?, 0))', [$reference])) {
            return response()->json(['message' => 'Votre commande est en cours de traitement. Patientez un instant.'], 409);
        }
        try {
            return $this->create($request, $reference);
        } finally {
            DB::select('SELECT pg_advisory_unlock(hashtextextended(?, 0))', [$reference]);
        }
    }

    private function create(StoreOrderRequest $request, string $reference): JsonResponse
    {
        $userId = $request->utilisateurId();

        if ($existante = Order::where('reference', $reference)->first()) {
            return $existante->client_id === $userId
                ? $this->confirmation($existante, 200)
                : response()->json(['message' => 'Clé de commande déjà utilisée.'], 409);
        }

        if (Order::where('client_id', $userId)->where('statut', Order::EN_ATTENTE)->count() >= Order::MAX_EN_ATTENTE_PAR_CLIENT) {
            return response()->json([
                'message' => "Vous avez déjà 5 commandes en attente. Patientez leur traitement avant d'en passer une nouvelle.",
            ], 429);
        }

        $key = 'commande:'.$userId;
        if (RateLimiter::tooManyAttempts($key, Order::MAX_PAR_HEURE)) {
            Log::warning('commande_limite', ['user' => $userId]);

            return response()->json(['message' => 'Trop de commandes en peu de temps. Réessayez plus tard.'], 429);
        }

        $order = PasserCommande::run($userId, $reference, $request->input('items'), $request->only('nom', 'telephone', 'ville', 'adresse'));
        RateLimiter::hit($key, 3600);

        return $this->confirmation($order, 201);
    }

    private function confirmation(Order $order, int $code): JsonResponse
    {
        return response()->json([
            'message' => "Commande #{$order->id} enregistrée — vous réglerez à la livraison.",
            'order'   => new OrderResource($order->load('items')),
        ], $code);
    }

    public function notifications(Request $request): JsonResponse
    {
        $orders = Order::with('items')->where('client_id', $request->utilisateurId())
            ->orderByDesc('date_commande')->orderByDesc('id')->get();

        $data = OrderResource::collection($orders)->resolve($request);

        Order::where('client_id', $request->utilisateurId())
            ->whereRaw('statut_vu IS DISTINCT FROM statut')
            ->update(['statut_vu' => DB::raw('statut')]);

        return response()->json($data);
    }

    public function notificationsCount(Request $request): JsonResponse
    {
        return response()->json([
            'count' => Order::where('client_id', $request->utilisateurId())->whereRaw('statut_vu IS DISTINCT FROM statut')->count(),
        ]);
    }
}
