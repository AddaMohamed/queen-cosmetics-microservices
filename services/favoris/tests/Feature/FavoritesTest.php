<?php

namespace Tests\Feature;

use App\Support\Favorites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class FavoritesTest extends TestCase
{
    use RefreshDatabase;

    public function test_health(): void
    {
        $this->get('/health')->assertOk();
    }

    public function test_seul_un_client_connecte_accede_aux_favoris(): void
    {
        $this->getJson('/api/favorites')->assertStatus(401);
        $this->getJson('/api/favorites', $this->client(1, 'admin'))->assertStatus(403);
    }

    public function test_ajouter_puis_retirer_publie_le_compteur(): void
    {
        $this->product(7);
        $this->postJson('/api/products/7/favorite', [], $this->client(1))->assertExactJson(['favorite' => true, 'loves' => 1]);
        $this->postJson('/api/products/7/favorite', [], $this->client(2))->assertExactJson(['favorite' => true, 'loves' => 2]);
        $this->getJson('/api/favorites', $this->client(1))->assertExactJson([7]);
        $this->postJson('/api/products/7/favorite', [], $this->client(1))->assertExactJson(['favorite' => false, 'loves' => 1]);
        $this->getJson('/api/favorites', $this->client(1))->assertExactJson([]);

        $this->assertSame([[7, 1], [7, 2], [7, 1]], $this->counts());
    }

    public function test_produit_inconnu_ou_en_corbeille_refuse(): void
    {
        $this->product(8, ['supprime' => true]);
        $this->postJson('/api/products/8/favorite', [], $this->client())->assertStatus(404);
        $this->postJson('/api/products/9/favorite', [], $this->client())->assertStatus(404);
        $this->assertDatabaseCount('favoris', 0);
    }

    public function test_catalogue_en_panne_donne_503_sans_rien_ecrire(): void
    {
        $this->catalogueDown = true;
        $this->postJson('/api/products/7/favorite', [], $this->client())->assertStatus(503);
        $this->assertDatabaseCount('favoris', 0);
    }

    public function test_liste_des_produits_favoris(): void
    {
        $this->product(1, ['promotion' => 20, 'image' => 'a.png', 'marque' => 'M']);
        $this->product(2, ['quantite_stock' => 0]);
        $this->product(3);
        foreach ([1, 2, 3] as $id) {
            DB::table('favoris')->insert(['utilisateur_id' => 1, 'produit_id' => $id]);
        }
        $this->products[3]['supprime'] = true;   // mis à la corbeille après l'ajout

        $this->getJson('/api/favorites/products', $this->client())->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.id', 1)->assertJsonPath('0.price', 80)->assertJsonPath('0.original_price', 100)
            ->assertJsonPath('0.brand', 'M')->assertJsonPath('0.image_url', 'http://localhost:8000/images/a.png')
            ->assertJsonPath('1.id', 2)->assertJsonPath('1.in_stock', false);
    }

    public function test_compte_supprime_retire_ses_favoris_une_seule_fois(): void
    {
        DB::table('favoris')->insert([
            ['utilisateur_id' => 1, 'produit_id' => 7], ['utilisateur_id' => 2, 'produit_id' => 7], ['utilisateur_id' => 1, 'produit_id' => 8],
        ]);
        $event = ['id' => (string) Str::uuid(), 'type' => 'utilisateur.anonymise', 'data' => ['utilisateur_id' => 1]];
        Favorites::apply($event);
        Favorites::apply($event);

        $this->assertDatabaseCount('favoris', 1);
        $this->assertSame([[7, 1], [8, 0]], $this->counts());
    }

    public function test_produit_supprime_retire_les_favoris(): void
    {
        DB::table('favoris')->insert(['utilisateur_id' => 1, 'produit_id' => 7]);
        Favorites::apply(['id' => (string) Str::uuid(), 'type' => 'produit.supprime', 'data' => ['produit_id' => 7]]);
        $this->assertDatabaseCount('favoris', 0);
    }
}
