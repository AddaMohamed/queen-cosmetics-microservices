<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** GET /api/admin/finances : mêmes calculs que FinanceService du projet actuel. */
class FinancesAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-13 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Une commande de chaque cas. */
    private function jeuDeDonnees(): void
    {
        $this->paiement(['commande_id' => 1, 'statut_commande' => 'Livree', 'statut' => 'Paye', 'montant' => 200, 'date_commande' => '2026-12-13 09:00:00']);
        $this->paiement(['commande_id' => 2, 'statut_commande' => 'Livree', 'statut' => 'Paye', 'montant' => 150.5, 'date_commande' => '2026-11-20 10:00:00']);
        $this->paiement(['commande_id' => 3, 'statut_commande' => 'Acceptee', 'montant' => 80, 'date_commande' => '2026-12-12 10:00:00']);
        $this->paiement(['commande_id' => 4, 'statut_commande' => 'En attente', 'montant' => 40, 'date_commande' => '2026-12-11 10:00:00']);
        $this->paiement(['commande_id' => 5, 'statut_commande' => 'Refusee', 'montant' => 60, 'date_commande' => '2026-12-09 10:00:00']);
        $this->paiement(['commande_id' => 6, 'statut_commande' => 'Livree', 'statut' => 'Paye', 'montant' => 30, 'date_commande' => '2026-12-10 23:30:00']);
    }

    public function test_sans_paiement_tout_est_a_zero_et_14_jours(): void
    {
        $r = $this->commeAdmin()->getJson('/api/admin/finances')->assertOk()
            ->assertExactJson([
                'summary' => ['encaisse' => 0.0, 'mois' => 0.0, 'a_encaisser' => 0.0, 'en_attente' => 0.0, 'refuse' => 0.0, 'nb_payes' => 0.0, 'panier_moyen' => 0.0],
                'days' => collect(range(13, 0))->map(fn ($i) => ['day' => now()->subDays($i)->toDateString(), 'amount' => 0.0, 'count' => 0])->all(),
                'payments' => [],
                'filter' => '',
            ]);

        $this->assertSame('2026-11-30', $r->json('days.0.day'));
        $this->assertSame('2026-12-13', $r->json('days.13.day'));
    }

    public function test_resume_identique_au_projet_actuel(): void
    {
        $this->jeuDeDonnees();

        $resume = $this->commeAdmin()->getJson('/api/admin/finances')->assertOk()->json('summary');

        // assertEquals : le JSON écrit 230 et non 230.0 pour un nombre entier.
        $this->assertEquals([
            'encaisse' => 380.5,       // 200 + 150,5 + 30 (payés)
            'mois' => 230.0,           // payés depuis le 1er décembre
            'a_encaisser' => 80.0,     // non payé, Acceptee
            'en_attente' => 40.0,      // non payé, En attente
            'refuse' => 60.0,          // Refusee
            'nb_payes' => 3.0,
            'panier_moyen' => 126.83,  // 380,5 / 3 arrondi
        ], $resume);
    }

    public function test_quatorze_jours_payes_par_date_de_commande(): void
    {
        $this->jeuDeDonnees();

        $days = $this->commeAdmin()->getJson('/api/admin/finances')->assertOk()->json('days');

        $this->assertCount(14, $days);
        $this->assertEquals(['day' => '2026-12-10', 'amount' => 30.0, 'count' => 1], $days[10]);
        $this->assertEquals(['day' => '2026-12-13', 'amount' => 200.0, 'count' => 1], $days[13]);
        // Non payés (12, 11, 9 décembre) et commande du 20 novembre (hors période) : 0.
        $this->assertEquals(230.0, array_sum(array_column($days, 'amount')));
    }

    public function test_liste_des_paiements_et_ses_champs(): void
    {
        $p = $this->paiement(['commande_id' => 42, 'client_nom' => 'Nadia', 'client_email' => 'nadia@queen.test', 'statut_commande' => 'Acceptee',
            'montant' => 99.9, 'date_commande' => '2026-12-12 08:15:00']);

        $this->commeAdmin()->getJson('/api/admin/finances')->assertOk()
            ->assertJsonPath('payments.0', [
                'id' => $p->id,
                'order_id' => 42,
                'amount' => 99.9,
                'method' => 'Livraison',
                'payment_status' => 'Non paye',
                'order_status' => 'Acceptee',
                'date' => '2026-12-12T08:15:00+00:00',
                'client' => ['name' => 'Nadia', 'email' => 'nadia@queen.test'],
            ]);
    }

    public function test_tri_par_date_puis_id_decroissants(): void
    {
        $this->jeuDeDonnees();
        $this->paiement(['commande_id' => 7, 'montant' => 1, 'date_commande' => '2026-12-13 09:00:00']);   // même date que la 1

        $ordre = array_column($this->commeAdmin()->getJson('/api/admin/finances')->json('payments'), 'order_id');

        $this->assertSame([7, 1, 3, 4, 6, 5, 2], $ordre);
    }

    public static function filtres(): array
    {
        return [
            'payés' => ['paye', 'paye', [1, 6, 2]],
            'à encaisser' => ['encaisser', 'encaisser', [3, 4]],
            'valeur inconnue = tous' => ['nimporte', '', [1, 3, 4, 6, 5, 2]],
            'tableau = tous' => [['x'], '', [1, 3, 4, 6, 5, 2]],
        ];
    }

    #[DataProvider('filtres')]
    public function test_filtres(string|array $valeur, string $filtreRenvoye, array $commandes): void
    {
        $this->jeuDeDonnees();

        $r = $this->commeAdmin()->getJson('/api/admin/finances?'.http_build_query(['filter' => $valeur]))->assertOk()
            ->assertJsonPath('filter', $filtreRenvoye);

        $this->assertSame($commandes, array_column($r->json('payments'), 'order_id'));
        // Le résumé ne dépend pas du filtre.
        $this->assertSame(380.5, $r->json('summary.encaisse'));
    }

    public function test_refus_sans_connexion(): void
    {
        $this->getJson('/api/admin/finances')->assertUnauthorized()
            ->assertExactJson(['message' => 'Veuillez vous connecter pour continuer.']);
    }

    public static function autresRoles(): array
    {
        return [['client'], ['responsable_produits'], ['responsable_commandes']];
    }

    #[DataProvider('autresRoles')]
    public function test_refus_pour_les_autres_roles(string $role): void
    {
        $this->paiement();

        $this->commeRole($role)->getJson('/api/admin/finances')->assertForbidden()
            ->assertExactJson(['message' => "Accès refusé : cette page n'est pas disponible avec votre compte."]);
    }
}
