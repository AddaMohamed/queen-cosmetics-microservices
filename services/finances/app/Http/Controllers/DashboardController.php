<?php

namespace App\Http\Controllers;

use App\Services\FinanceService;
use App\Services\Statistiques;
use Illuminate\Http\JsonResponse;

/** Page /admin (AdminController::dashboard du projet actuel) : mêmes champs, chiffres lus chez les services propriétaires. */
class DashboardController extends Controller
{
    public function index(Statistiques $stats, FinanceService $finance): JsonResponse
    {
        $s = $stats->lire();
        $produits = $s['catalogue'];
        $commandes = $s['commandes'];
        $utilisateurs = $s['identite'];

        return response()->json([
            'products' => [
                'total' => (int) ($produits['total'] ?? 0),
                'rupture' => (int) ($produits['rupture'] ?? 0),
                'faible' => (int) ($produits['faible'] ?? 0),
                'unites' => (int) ($produits['unites'] ?? 0),
            ],
            'orders' => (object) ($commandes['par_statut'] ?? []),
            'orders_total' => (int) ($commandes['total'] ?? 0),
            'roles' => (object) ($utilisateurs['roles'] ?? []),
            'users_total' => (int) ($utilisateurs['total'] ?? 0),
            'finance' => $finance->summary(),
        ]);
    }
}
