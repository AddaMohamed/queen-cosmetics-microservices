<?php

namespace App\Http\Controllers\Api;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Routes /internal/* : ghir les services (X-Service-Token)
class InternalController
{
    private const EN_COURS = [Order::EN_ATTENTE, Order::ACCEPTEE];

    // GET /internal/users/commandes?ids=1,2 (identite)
    public function users(Request $request): JsonResponse
    {
        $lignes = Order::whereIn('client_id', $this->ids($request))
            ->selectRaw('client_id, COUNT(*) as total, COUNT(*) FILTER (WHERE statut IN (?, ?)) as en_cours', self::EN_COURS)
            ->groupBy('client_id')->orderBy('client_id')->toBase()->get();

        return response()->json((object) $lignes->mapWithKeys(fn ($l) => [$l->client_id => ['total' => (int) $l->total, 'en_cours' => (int) $l->en_cours]])->all());
    }

    public function pending(int $id): JsonResponse
    {
        return response()->json(['en_cours' => Order::where('client_id', $id)->whereIn('statut', self::EN_COURS)->exists()]);
    }

    // GET /internal/products/commandes?ids=1,2 (catalogue, suppression définitive)
    public function products(Request $request): JsonResponse
    {
        $lignes = OrderItem::whereIn('produit_id', $this->ids($request))
            ->selectRaw('produit_id, COUNT(DISTINCT commande_id) as n')
            ->groupBy('produit_id')->toBase()->pluck('n', 'produit_id');

        return response()->json((object) $lignes->all());
    }

    // GET /internal/stats (finances, dashboard)
    public function stats(): JsonResponse
    {
        $parStatut = Order::query()->selectRaw('statut, COUNT(*) as n')->groupBy('statut')->pluck('n', 'statut');

        return response()->json(['par_statut' => (object) $parStatut->all(), 'total' => (int) $parStatut->sum()]);
    }

    private function ids(Request $request): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $request->query('ids')))));
    }
}
