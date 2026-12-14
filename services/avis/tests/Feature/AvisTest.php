<?php

namespace Tests\Feature;

use App\Support\Reviews;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AvisTest extends TestCase
{
    use RefreshDatabase;

    private function review(int $user = 1, int $note = 4, int $product = 7): int
    {
        $this->postJson("/api/products/{$product}/reviews", ['note' => $note, 'commentaire' => 'Bien'], $this->client($user))->assertStatus(201);

        return DB::table('avis_produits')->where(['produit_id' => $product, 'utilisateur_id' => $user])->value('id');
    }

    private function approve(int $id, bool $approved = true): void
    {
        $this->patchJson("/api/admin/reviews/{$id}", ['approved' => $approved], $this->admin())->assertOk();
    }

    private function event(string $type, array $data): array
    {
        return ['id' => (string) Str::uuid(), 'type' => $type, 'data' => $data];
    }

    public function test_roles(): void
    {
        $this->get('/health')->assertOk();
        $this->postJson('/api/products/7/reviews', ['note' => 5])->assertStatus(401);
        $this->postJson('/api/reports', [], $this->admin())->assertStatus(403);
        $this->getJson('/api/admin/reviews', $this->client())->assertStatus(403);
    }

    public function test_avis_visible_seulement_apres_approbation(): void
    {
        $id = $this->review();
        $this->getJson('/api/products/7/reviews')->assertOk()->assertJsonCount(0);
        $this->getJson('/api/products/7/reviews/mine', $this->client())->assertJsonPath('approved', false);
        $this->assertSame([], $this->ratings());

        $this->approve($id);
        $this->getJson('/api/products/7/reviews')->assertJsonPath('0.author', 'Sara')
            ->assertJsonPath('0.author_image', 'http://localhost:8000/images/sara.jpg')->assertJsonPath('0.rating', 4);
        $this->approve($this->review(2, 5));
        $this->assertSame([[7, 4.0, 1], [7, 4.5, 2]], $this->ratings());
    }

    public function test_modifier_retirer_et_supprimer_recalcule_la_note(): void
    {
        $this->approve($this->review());
        $this->review(1, 2);   // remplace l'avis : il repart en attente
        $this->assertDatabaseCount('avis_produits', 1);
        $this->approve($id = DB::table('avis_produits')->value('id'));
        $this->approve($id, false);
        $this->approve($id);
        $this->deleteJson('/api/products/7/reviews/mine', [], $this->client())->assertOk();
        $this->deleteJson('/api/products/7/reviews/mine', [], $this->client())->assertStatus(404);
        $this->getJson('/api/products/7/reviews/mine', $this->client())->assertStatus(204);

        $this->assertSame([[7, 4.0, 1], [7, 0.0, 0], [7, 2.0, 1], [7, 0.0, 0], [7, 2.0, 1], [7, 0.0, 0]], $this->ratings());
    }

    public function test_refus(): void
    {
        $this->postJson('/api/products/7/reviews', ['note' => 6], $this->client())->assertStatus(422)->assertJsonValidationErrors('note');
        $this->patchJson('/api/admin/reviews/999', ['approved' => true], $this->admin())->assertStatus(404);
        $this->deleteJson('/api/admin/reviews/999', [], $this->admin())->assertStatus(404);
        $this->productExists = false;
        $this->postJson('/api/products/7/reviews', ['note' => 5], $this->client())->assertStatus(404);
        $this->catalogueDown = true;
        $this->postJson('/api/products/7/reviews', ['note' => 5], $this->client())->assertStatus(503);
        $this->assertDatabaseCount('avis_produits', 0);
    }

    public function test_reclamation(): void
    {
        $this->postJson('/api/reports', ['sujet' => ' ', 'message' => 'x'], $this->client())->assertStatus(422);
        $this->postJson('/api/reports', ['sujet' => 'Colis', 'message' => 'Abîmé'], $this->client())->assertStatus(201);
        $this->getJson('/api/admin/reports', $this->admin())->assertJsonPath('0.author', 'Sara Test')->assertJsonPath('0.subject', 'Colis');
    }

    public function test_la_limite_des_reclamations_est_par_client(): void
    {
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/reports', ['sujet' => 'Colis', 'message' => 'Abîmé'], $this->client(1));
        }
        $this->postJson('/api/reports', ['sujet' => 'Colis', 'message' => 'Abîmé'], $this->client(1))->assertStatus(429);
        $this->postJson('/api/reports', ['sujet' => 'Colis', 'message' => 'Abîmé'], $this->client(2))->assertStatus(201);
    }

    public function test_evenements_utilisateur(): void
    {
        $this->approve($this->review());
        $this->postJson('/api/reports', ['sujet' => 'Colis', 'message' => 'Abîmé'], $this->client())->assertStatus(201);

        Reviews::apply($this->event('utilisateur.modifie', ['utilisateur_id' => 1, 'nom' => 'Lina B', 'email' => 'lina@test.ma', 'image' => null]));
        $this->getJson('/api/products/7/reviews')->assertJsonPath('0.author', 'Lina')->assertJsonPath('0.author_image', null);

        $gone = $this->event('utilisateur.anonymise', ['utilisateur_id' => 1]);
        Reviews::apply($gone);
        Reviews::apply($gone);
        $this->assertDatabaseCount('avis_produits', 0);
        $this->getJson('/api/admin/reports', $this->admin())->assertJsonPath('0.author', 'Compte supprimé')->assertJsonPath('0.email', null);
        $this->assertSame([[7, 4.0, 1], [7, 0.0, 0]], $this->ratings());
    }

    public function test_evenements_produit(): void
    {
        $this->review();
        Reviews::apply($this->event('produit.modifie', ['produit_id' => 7, 'nom' => 'Rouge mat']));
        $this->getJson('/api/admin/reviews', $this->admin())->assertJsonPath('0.product', 'Rouge mat');
        Reviews::apply($this->event('produit.supprime', ['produit_id' => 7]));
        $this->assertDatabaseCount('avis_produits', 0);
    }
}
