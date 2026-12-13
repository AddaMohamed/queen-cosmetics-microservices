<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\FauxServices;
use Tests\TestCase;

// Notifications du client, gestion des statuts et routes internes.
class SuiviTest extends TestCase
{
    use FauxServices, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fauxServices();
    }

    private function passer(int $client = 1): int
    {
        $id = $this->commander(client: $client)->assertCreated()['order']['id'];
        $this->flushHeaders();

        return $id;
    }

    private function statut(int $id, string $statut)
    {
        return $this->commeRole('responsable_commandes', 9)->patchJson("/api/manage/orders/$id/status", ['status' => $statut]);
    }

    public function test_notifications_list_own_orders_and_mark_them_seen(): void
    {
        $id = $this->passer();
        $this->passer(client: 2);

        $this->commeRole()->getJson('/api/notifications/count')->assertOk()->assertExactJson(['count' => 1]);
        $r = $this->getJson('/api/notifications')->assertOk()->assertJsonCount(1);
        $r->assertJsonPath('0.id', $id)->assertJsonPath('0.is_new', true)
            ->assertJsonPath('0.status_message', 'Votre commande a bien été reçue. Elle attend la validation de notre équipe.');
        $this->getJson('/api/notifications/count')->assertExactJson(['count' => 0]);

        $this->statut($id, 'Acceptee')->assertOk();
        $this->commeRole()->getJson('/api/notifications/count')->assertExactJson(['count' => 1]);
    }

    public function test_notifications_are_for_clients_only(): void
    {
        $this->getJson('/api/notifications')->assertUnauthorized();
        $this->commeRole('admin')->getJson('/api/notifications')->assertForbidden();
        $this->getJson('/api/notifications/count')->assertForbidden();
    }

    public function test_managers_list_orders_with_counters(): void
    {
        $a = $this->passer();
        $b = $this->passer(client: 2);
        $this->statut($a, 'Acceptee')->assertOk();

        $this->commeRole('admin')->getJson('/api/manage/orders')->assertOk()
            ->assertJsonCount(2, 'orders')->assertJsonPath('orders.0.id', $b)->assertJsonPath('filter', null)
            ->assertJsonPath('counters.Acceptee', 1)->assertJsonPath('orders.0.client.email', 'amina@example.test');
        $this->getJson('/api/manage/orders?status=Acceptee')->assertJsonCount(1, 'orders')->assertJsonPath('filter', 'Acceptee');
        $this->commeRole('client')->getJson('/api/manage/orders')->assertForbidden();
    }

    public function test_status_changes_publish_events_and_history(): void
    {
        $id = $this->passer();

        $this->statut($id, 'Acceptee')->assertOk()->assertJsonPath('message', "Commande n° $id acceptée.")
            ->assertJsonPath('order.status', 'Acceptee')->assertJsonPath('order.next_statuses', ['Livree', 'Refusee']);
        $this->statut($id, 'Livree')->assertOk()->assertJsonPath('order.payment.status', 'Paye')
            ->assertJsonPath('message', "Commande n° $id marquée comme livrée (paiement encaissé).");

        $refusee = $this->passer(client: 2);
        $this->statut($refusee, 'Refusee')->assertOk()->assertJsonPath('message', "Commande n° $refusee refusée (stock remis en rayon).");

        $evenements = DB::table('evenements_sortants')->where('type', '!=', 'commande.creee')->get();
        $this->assertEqualsCanonicalizing(['commande.acceptee', 'commande.livree', 'commande.refusee'], $evenements->pluck('type')->all());
        $donnees = json_decode($evenements->firstWhere('type', 'commande.refusee')->donnees, true);
        $this->assertSame($refusee, $donnees['commande_id']);
        $this->assertSame(DB::table('commandes')->where('id', $refusee)->value('reference'), $donnees['reference']);
        $this->assertDatabaseHas('historique_statuts', ['commande_id' => $id, 'statut' => 'Livree', 'par_id' => 9]);
    }

    public function test_forbidden_transitions_and_roles(): void
    {
        $id = $this->passer();

        $this->statut($id, 'Livree')->assertStatus(422)->assertJsonPath('errors.statut.0', 'Cette commande ne peut pas passer de « En attente » à « Livree ».');
        $this->statut($id, 'En attente')->assertStatus(422)->assertJsonPath('errors.status.0', 'Action invalide.');
        $this->statut(999999, 'Acceptee')->assertNotFound();
        $this->commeRole('admin')->patchJson("/api/manage/orders/$id/status", ['status' => 'Acceptee'])->assertForbidden();
        $this->commeRole('client')->patchJson("/api/manage/orders/$id/status", ['status' => 'Acceptee'])->assertForbidden();
    }

    public function test_internal_routes(): void
    {
        $a = $this->passer();
        $this->passer();
        $this->passer(client: 2);
        $this->statut($a, 'Refusee')->assertOk();
        $this->flushHeaders()->commeService();

        $this->getJson('/internal/users/commandes?ids=1,2,3')->assertOk()
            ->assertExactJson(['1' => ['total' => 2, 'en_cours' => 1], '2' => ['total' => 1, 'en_cours' => 1]]);
        $this->getJson('/internal/users/1/commandes-en-cours')->assertExactJson(['en_cours' => true]);
        $this->getJson('/internal/users/3/commandes-en-cours')->assertExactJson(['en_cours' => false]);
        $this->getJson('/internal/products/commandes?ids=1,2')->assertExactJson(['1' => 3]);
        $this->getJson('/internal/stats')->assertOk()->assertJsonPath('total', 3)->assertJsonPath('par_statut.Refusee', 1);
        $this->assertSame('{}', $this->getJson('/internal/users/commandes?ids=77')->getContent());
    }

    public function test_internal_routes_need_the_service_token(): void
    {
        foreach (['/internal/users/commandes?ids=1', '/internal/users/1/commandes-en-cours', '/internal/products/commandes?ids=1', '/internal/stats'] as $url) {
            $this->getJson($url)->assertUnauthorized();
        }
    }
}
