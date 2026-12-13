<?php

namespace Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

// identite, catalogue et packs simulés (mêmes réponses que les contrats).
trait FauxServices
{
    protected array $produits = [];

    protected array $packs = [];

    /** Pannes : ['identite'|'catalogue'|'packs'|'reserver'|'confirmer' => code HTTP] */
    protected array $pannes = [];

    protected function fauxServices(): void
    {
        $this->produits = [
            1 => $this->produit(1, 'Rouge', ['prix' => 100, 'promotion' => 10, 'quantite_stock' => 5]),
            2 => $this->produit(2, 'Vernis', ['prix' => 50, 'quantite_stock' => 8]),
            3 => $this->produit(3, 'Fond de teint', ['prix' => 200, 'quantite_stock' => 3, 'variantes' => [
                ['id' => 7, 'couleur' => '#f1c27d', 'taille' => null, 'volume_ml' => 30, 'poids_g' => null, 'quantite_pieces' => null, 'prix' => 220, 'quantite_stock' => 3],
            ]]),
        ];
        $this->packs = [
            4 => ['id' => 4, 'nom' => 'Duo', 'prix_promo' => 120, 'est_actif' => true, 'image' => 'duo.jpg',
                'produits' => [['produit_id' => 1, 'quantite' => 1], ['produit_id' => 2, 'quantite' => 2]]],
        ];

        Http::preventStrayRequests();
        Http::fake(function (Request $r) {
            $url = $r->url();
            parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
            $ids = array_map('intval', explode(',', $q['ids'] ?? ''));
            $reponse = fn (string $panne, $corps, int $code = 200) => isset($this->pannes[$panne])
                ? Http::response(['message' => 'Stock insuffisant pour « Rouge ».', 'produit_id' => 1], $this->pannes[$panne])
                : Http::response($corps, $code);

            return match (true) {
                str_contains($url, '/internal/users/') => $reponse('identite', ['id' => (int) basename($url), 'nom' => 'Amina', 'email' => 'amina@example.test', 'image' => null, 'role' => 'client']),
                str_contains($url, '/internal/products') => $reponse('catalogue', array_values(array_intersect_key($this->produits, array_flip($ids)))),
                str_contains($url, '/internal/packs') => $reponse('packs', array_values(array_intersect_key($this->packs, array_flip($ids)))),
                str_ends_with($url, '/confirm') => $reponse('confirmer', null, 204),
                $r->method() === 'DELETE' => Http::response(null, 204),
                default => $reponse('reserver', null, 201),
            };
        });
    }

    protected function produit(int $id, string $nom, array $plus): array
    {
        return $plus + ['id' => $id, 'nom' => $nom, 'marque' => 'Queen', 'categorie' => 'Maquillage', 'sous_categorie' => 'Lèvres',
            'image' => "p$id.jpg", 'prix' => 100, 'promotion' => 0, 'quantite_stock' => 10, 'supprime' => false, 'variantes' => []];
    }

    /** « POST /internal/stock/reservations » -> les appels stock faits, dans l'ordre */
    protected function appelsStock(): array
    {
        return Http::recorded(fn (Request $r) => str_contains($r->url(), '/internal/stock/'))
            ->map(fn ($paire) => $paire[0]->method().' '.parse_url($paire[0]->url(), PHP_URL_PATH))->values()->all();
    }

    protected function commander(array $plus = [], int $client = 1, ?string $cle = null)
    {
        $this->flushHeaders()->commeRole('client', $client);
        if ($cle !== null) {
            $this->withHeader('Idempotency-Key', $cle);
        }

        return $this->postJson('/api/orders', $plus + [
            'items'     => [['id' => 1, 'quantity' => 2]],
            'nom'       => 'Amina B',
            'telephone' => '06 12-34.56 78',
            'ville'     => 'Casablanca',
            'adresse'   => '12 rue des Fleurs',
            'majeur'    => true,
        ]);
    }
}
