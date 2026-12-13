<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /**
     * Appelé par RefreshDatabase juste AVANT migrate:fresh (qui efface toutes les tables).
     * Refuse de continuer si on n'est pas sur la base de test : la base de dev ne doit jamais être effacée.
     */
    protected function beforeRefreshingDatabase()
    {
        $base = (string) config('database.connections.'.config('database.default').'.database');
        if (! str_ends_with($base, '_test')) {
            throw new \RuntimeException("Tests refusés : la base « $base » n'est pas une base de test (nom en _test).");
        }
    }

    /** En-têtes ajoutés par la Gateway pour un utilisateur connecté. */
    protected function commeRole(string $role = 'client', int $id = 1): static
    {
        return $this->withHeaders(['X-User-Id' => (string) $id, 'X-User-Role' => $role, 'Accept' => 'application/json']);
    }

    protected function commeAdmin(): static
    {
        return $this->commeRole('admin');
    }

    /** En-tête d'un appel venant d'un autre service. */
    protected function commeService(): static
    {
        return $this->withHeaders(['X-Service-Token' => config('services.interne.token')]);
    }

    /** Paiement déjà reçu par commande.creee (valeurs par défaut modifiables). */
    protected function paiement(array $valeurs = []): \App\Models\Payment
    {
        static $n = 0;
        $n++;

        return \App\Models\Payment::create($valeurs + [
            'commande_id' => 1000 + $n,
            'client_id' => 7,
            'client_nom' => 'Salma',
            'client_email' => 'salma@queen.test',
            'statut_commande' => 'En attente',
            'date_commande' => now(),
            'montant' => 100,
            'methode' => 'Livraison',
            'statut' => 'Non paye',
        ]);
    }

    /**
     * Simule les /internal/stats de catalogue, commandes et identite (aucun vrai appel réseau).
     * $panne : service qui ne répond pas (ConnectionException), $erreur : service qui répond 500.
     */
    protected function fauxStats(array $catalogue = [], array $commandes = [], array $identite = [], ?string $panne = null, ?string $erreur = null): void
    {
        $corps = [
            'catalogue' => $catalogue + ['total' => 0, 'rupture' => 0, 'faible' => 0, 'unites' => 0],
            'commandes' => $commandes + ['par_statut' => (object) [], 'total' => 0],
            'identite' => $identite + ['roles' => (object) [], 'total' => 0],
        ];
        $hotes = ['catalogue' => 'http://catalogue:8004', 'commandes' => 'http://commandes:8006', 'identite' => 'http://identite:8001'];

        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $req) use ($corps, $hotes, $panne, $erreur) {
            foreach ($hotes as $nom => $hote) {
                if ($req->url() === $hote.'/internal/stats') {
                    if ($nom === $panne) {
                        throw new ConnectionException("$nom hors service");
                    }

                    return $nom === $erreur ? Http::response('boom', 500) : Http::response($corps[$nom], 200);
                }
            }

            return Http::response('inattendu', 500);
        });
    }
}
