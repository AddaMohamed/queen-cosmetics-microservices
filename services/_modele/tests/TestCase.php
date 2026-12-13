<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Garde : les tests ne tournent que sur une base dont le nom finit par _test, AVANT toute migration.
     * (Elle est ici et non dans beforeRefreshingDatabase() : RefreshDatabase définit une version vide de cette
     * méthode qui prend le dessus sur celle de la classe, elle ne serait jamais appelée.)
     */
    protected function refreshApplication()
    {
        parent::refreshApplication();

        $base = (string) config('database.connections.'.config('database.default').'.database');
        if (! str_ends_with($base, '_test')) {
            throw new \RuntimeException("Tests refusés : la base « $base » n'est pas une base de test (nom en _test).");
        }
    }

    /** En-têtes ajoutés par la Gateway pour un utilisateur connecté. */
    protected function commeRole(string $role = 'client', int $id = 1): static
    {
        return $this->withHeaders(['X-User-Id' => (string) $id, 'X-User-Role' => $role]);
    }

    /** En-tête d'un appel venant d'un autre service. */
    protected function commeService(): static
    {
        return $this->withHeaders(['X-Service-Token' => config('services.interne.token')]);
    }
}
