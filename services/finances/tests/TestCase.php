<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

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
}
