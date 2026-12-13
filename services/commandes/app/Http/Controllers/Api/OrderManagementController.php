<?php

namespace App\Http\Controllers\Api;

use App\Evenements\Outbox;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderManagementController
{
    private const EVENEMENTS = [
        Order::ACCEPTEE => 'commande.acceptee',
        Order::REFUSEE  => 'commande.refusee',   // catalogue rend le stock, finances suit
        Order::LIVREE   => 'commande.livree',
    ];

    public function index(Request $request): JsonResponse
    {
        $status = in_array($request->query('status'), Order::STATUTS, true) ? $request->query('status') : null;

        $orders = Order::with('items')
            ->when($status, fn ($q) => $q->where('statut', $status))
            ->orderByDesc('date_commande')->orderByDesc('id')
            ->get();

        return response()->json([
            'orders'   => $orders->map(fn (Order $o) => (new OrderResource($o))->withClient()->resolve($request)),
            'counters' => Order::query()->selectRaw('statut, COUNT(*) as n')->groupBy('statut')->pluck('n', 'statut'),
            'filter'   => $status,
        ]);
    }

    public function updateStatus(Request $request, int $order): JsonResponse
    {
        $nouveau = $request->validate(
            ['status' => ['required', Rule::in(array_keys(self::EVENEMENTS))]],
            ['status.*' => 'Action invalide.']
        )['status'];

        $order = DB::transaction(function () use ($order, $nouveau, $request) {
            $commande = Order::lockForUpdate()->findOrFail($order);

            if (! in_array($nouveau, Order::TRANSITIONS[$commande->statut] ?? [], true)) {
                throw ValidationException::withMessages([
                    'statut' => "Cette commande ne peut pas passer de « {$commande->statut} » à « {$nouveau} ».",
                ]);
            }

            $commande->update(['statut' => $nouveau]);
            $commande->logStatus($request->utilisateurId());
            Outbox::enregistrer(self::EVENEMENTS[$nouveau], ['commande_id' => $commande->id, 'reference' => $commande->reference]);

            return $commande;
        });

        $labels = [
            Order::ACCEPTEE => 'acceptée',
            Order::REFUSEE  => 'refusée (stock remis en rayon)',
            Order::LIVREE   => 'marquée comme livrée (paiement encaissé)',
        ];

        return response()->json([
            'message' => "Commande n° {$order->id} {$labels[$nouveau]}.",
            'order'   => (new OrderResource($order->load('items')))->withClient(),
        ]);
    }
}
