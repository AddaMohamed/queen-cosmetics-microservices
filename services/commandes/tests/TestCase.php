<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // Garde : les tests ne tournent que sur une base _test (9bel ay migration)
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
