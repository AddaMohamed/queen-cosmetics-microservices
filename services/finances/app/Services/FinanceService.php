<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Mêmes calculs que FinanceService du projet actuel. La jointure paiements ⋈ commandes ⋈ utilisateurs
 * n'est plus utile : la table paiements garde une copie du statut, de la date et du client (événements commande.*).
 */
class FinanceService
{
    public function summary(): array
    {
        $debutMois = Carbon::now()->startOfMonth();

        $r = DB::table('paiements')
            ->selectRaw("
                COALESCE(SUM(CASE WHEN statut = 'Paye' THEN montant END), 0) AS encaisse,
                COALESCE(SUM(CASE WHEN statut = 'Paye' AND date_commande >= ? THEN montant END), 0) AS mois,
                COALESCE(SUM(CASE WHEN statut <> 'Paye' AND statut_commande = 'Acceptee' THEN montant END), 0) AS a_encaisser,
                COALESCE(SUM(CASE WHEN statut <> 'Paye' AND statut_commande = 'En attente' THEN montant END), 0) AS en_attente,
                COALESCE(SUM(CASE WHEN statut_commande = 'Refusee' THEN montant END), 0) AS refuse,
                COALESCE(SUM(CASE WHEN statut = 'Paye' THEN 1 ELSE 0 END), 0) AS nb_payes
            ", [$debutMois])
            ->first();

        $r = array_map('floatval', (array) $r);
        $r['panier_moyen'] = $r['nb_payes'] > 0 ? round($r['encaisse'] / $r['nb_payes'], 2) : 0.0;

        return $r;
    }

    public function perDay(int $n = 14): array
    {
        $from = Carbon::today()->subDays($n - 1);

        // Jour calculé en UTC (APP_TIMEZONE), comme les dates du contrat.
        $rows = DB::table('paiements')
            ->where('statut', Payment::PAYE)
            ->where('date_commande', '>=', $from)
            ->selectRaw("to_char(date_commande AT TIME ZONE 'UTC', 'YYYY-MM-DD') AS j, SUM(montant) AS m, COUNT(*) AS n")
            ->groupBy('j')
            ->get()
            ->keyBy('j');

        $out = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $d = Carbon::today()->subDays($i)->toDateString();
            $out[] = [
                'day' => $d,
                'amount' => (float) ($rows[$d]->m ?? 0),
                'count' => (int) ($rows[$d]->n ?? 0),
            ];
        }

        return $out;
    }

    public function payments(string $filter = ''): array
    {
        $q = Payment::query()->orderByDesc('date_commande')->orderByDesc('id');

        if ($filter === 'paye') {
            $q->where('statut', Payment::PAYE);
        } elseif ($filter === 'encaisser') {
            $q->where('statut', '<>', Payment::PAYE)->whereIn('statut_commande', [Payment::ACCEPTEE, Payment::EN_ATTENTE]);
        }

        return $q->get()->map(fn (Payment $p) => [
            'id' => (int) $p->id,
            'order_id' => (int) $p->commande_id,
            'amount' => (float) $p->montant,
            'method' => $p->methode,
            'payment_status' => $p->statut,
            'order_status' => $p->statut_commande,
            'date' => $p->date_commande?->toIso8601String(),
            'client' => ['name' => $p->client_nom, 'email' => $p->client_email],
        ])->all();
    }
}
