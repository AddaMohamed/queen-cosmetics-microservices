<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** GET /api/admin/dashboard : mêmes champs que AdminController::dashboard du projet actuel. */
class DashboardAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_chiffres_des_trois_services_et_des_finances(): void
    {
        $this->fauxStats(
            ['total' => 12, 'rupture' => 2, 'faible' => 3, 'unites' => 140],
            ['par_statut' => ['En attente' => 4, 'Acceptee' => 2, 'Livree' => 5], 'total' => 11],
            ['roles' => ['client' => 20, 'responsable_produits' => 1, 'responsable_commandes' => 1], 'total' => 22],
        );
        $this->paiement(['statut_commande' => 'Livree', 'statut' => 'Paye', 'montant' => 200]);
        $this->paiement(['statut_commande' => 'Acceptee', 'montant' => 80]);

        $r = $this->commeAdmin()->getJson('/api/admin/dashboard')->assertOk();

        $this->assertSame(['total' => 12, 'rupture' => 2, 'faible' => 3, 'unites' => 140], $r->json('products'));
        $this->assertSame(['En attente' => 4, 'Acceptee' => 2, 'Livree' => 5], $r->json('orders'));
        $this->assertSame(11, $r->json('orders_total'));
        $this->assertSame(['client' => 20, 'responsable_produits' => 1, 'responsable_commandes' => 1], $r->json('roles'));
        $this->assertSame(22, $r->json('users_total'));
        $this->assertEquals(['encaisse' => 200, 'a_encaisser' => 80, 'en_attente' => 0, 'refuse' => 0, 'nb_payes' => 1, 'panier_moyen' => 200],
            array_intersect_key($r->json('finance'), array_flip(['encaisse', 'a_encaisser', 'en_attente', 'refuse', 'nb_payes', 'panier_moyen'])));
        $this->assertEqualsCanonicalizing(['encaisse', 'mois', 'a_encaisser', 'en_attente', 'refuse', 'nb_payes', 'panier_moyen'], array_keys($r->json('finance')));
    }

    public function test_le_finance_du_tableau_de_bord_egale_le_resume_de_la_page_finances(): void
    {
        $this->fauxStats();
        $this->paiement(['statut_commande' => 'Livree', 'statut' => 'Paye', 'montant' => 150.5]);
        $this->paiement(['statut_commande' => 'En attente', 'montant' => 40]);
        $this->paiement(['statut_commande' => 'Refusee', 'montant' => 60]);

        $dash = $this->commeAdmin()->getJson('/api/admin/dashboard')->json('finance');
        $page = $this->commeAdmin()->getJson('/api/admin/finances')->json('summary');

        $this->assertSame($page, $dash);
    }

    public function test_sans_donnees_les_listes_sont_des_objets_vides(): void
    {
        $this->fauxStats();

        $r = $this->commeAdmin()->get('/api/admin/dashboard')->assertOk();

        $this->assertStringContainsString('"orders":{}', $r->getContent());
        $this->assertStringContainsString('"roles":{}', $r->getContent());
        $r->assertJsonPath('orders_total', 0)->assertJsonPath('users_total', 0)->assertJsonPath('finance.encaisse', 0);
    }

    public function test_les_trois_appels_portent_le_jeton_de_service(): void
    {
        $this->fauxStats();

        $this->commeAdmin()->getJson('/api/admin/dashboard')->assertOk();

        Http::assertSentCount(3);
        Http::assertSent(fn ($req) => $req->hasHeader('X-Service-Token', 'jeton-de-test') && str_ends_with($req->url(), '/internal/stats'));
    }

    public static function pannes(): array
    {
        return [['catalogue'], ['commandes'], ['identite']];
    }

    #[DataProvider('pannes')]
    public function test_un_service_qui_ne_repond_pas_donne_503(string $service): void
    {
        $this->fauxStats(panne: $service);

        $this->commeAdmin()->getJson('/api/admin/dashboard')->assertStatus(503)
            ->assertExactJson(['message' => 'Statistiques indisponibles. Réessayez dans un instant.']);
    }

    #[DataProvider('pannes')]
    public function test_un_service_qui_repond_500_donne_503(string $service): void
    {
        $this->fauxStats(erreur: $service);

        $this->commeAdmin()->getJson('/api/admin/dashboard')->assertStatus(503)
            ->assertExactJson(['message' => 'Statistiques indisponibles. Réessayez dans un instant.']);
    }

    public function test_refus_sans_connexion(): void
    {
        $this->fauxStats();

        $this->getJson('/api/admin/dashboard')->assertUnauthorized()
            ->assertExactJson(['message' => 'Veuillez vous connecter pour continuer.']);
        Http::assertNothingSent();
    }

    #[DataProvider('autresRoles')]
    public function test_refus_pour_les_autres_roles(string $role): void
    {
        $this->fauxStats();

        $this->commeRole($role)->getJson('/api/admin/dashboard')->assertForbidden()
            ->assertExactJson(['message' => "Accès refusé : cette page n'est pas disponible avec votre compte."]);
        Http::assertNothingSent();
    }

    public static function autresRoles(): array
    {
        return [['client'], ['responsable_produits'], ['responsable_commandes']];
    }
}
