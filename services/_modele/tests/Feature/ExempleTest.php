<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Modèle des 3 tests exigés pour chaque route (REGLES-IA.md, règle 11) :
 * succès, refus de rôle, donnée invalide. EXEMPLE — à adapter après la copie.
 */
class ExempleTest extends TestCase
{
    public function test_succes(): void
    {
        $this->commeRole('admin', 7)
            ->postJson('/api/exemple', ['nom' => 'Queen'])
            ->assertCreated()
            ->assertExactJson(['nom' => 'Queen', 'utilisateur_id' => 7, 'role' => 'admin']);
    }

    public function test_sans_connexion(): void
    {
        $this->postJson('/api/exemple', ['nom' => 'Queen'])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Veuillez vous connecter pour continuer.']);
    }

    public static function rolesRefuses(): array
    {
        return [['client'], ['responsable_produits'], ['responsable_commandes']];
    }

    #[DataProvider('rolesRefuses')]
    public function test_refus_de_role(string $role): void
    {
        $this->commeRole($role)
            ->postJson('/api/exemple', ['nom' => 'Queen'])
            ->assertForbidden()
            ->assertExactJson(['message' => "Accès refusé : cette page n'est pas disponible avec votre compte."]);
    }

    public function test_entetes_invalides(): void
    {
        $this->withHeaders(['X-User-Id' => 'abc', 'X-User-Role' => 'admin'])
            ->postJson('/api/exemple', ['nom' => 'Queen'])
            ->assertUnauthorized();

        $this->withHeaders(['X-User-Id' => '1', 'X-User-Role' => 'superadmin'])
            ->postJson('/api/exemple', ['nom' => 'Queen'])
            ->assertUnauthorized();
    }

    public function test_donnee_invalide(): void
    {
        $this->commeRole('admin')
            ->postJson('/api/exemple', ['nom' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nom.0', 'Le nom est obligatoire.');
    }

    public function test_route_interne_exige_le_jeton(): void
    {
        $this->getJson('/internal/exemple')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Jeton de service invalide.']);

        $this->withHeaders(['X-Service-Token' => 'mauvais'])
            ->getJson('/internal/exemple')
            ->assertUnauthorized();

        $this->commeService()
            ->getJson('/internal/exemple')
            ->assertOk()
            ->assertExactJson(['service' => config('evenements.service')]);
    }
}
