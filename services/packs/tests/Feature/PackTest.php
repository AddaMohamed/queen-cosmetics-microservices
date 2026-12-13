<?php

namespace Tests\Feature;

use App\Models\Pack;
use App\Support\Catalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\TestCase;

// Les tests dyal B4. catalogue w medias simulés b Http::fake (b7al exemple dyal tableau 4).
class PackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost:8000', 'services.catalogue.url' => 'http://catalogue', 'services.medias.url' => 'http://medias']);
    }

    private function produit(int $id, array $attrs = []): array
    {
        return $attrs + [
            'id' => $id, 'nom' => "Produit $id", 'marque' => 'Q', 'categorie' => 'Maquillage', 'sous_categorie' => 'Lèvres',
            'image' => 'rouge.jpg', 'prix' => 100, 'promotion' => 10, 'quantite_stock' => 5, 'supprime' => false,
            'note_moyenne' => 4.5, 'nb_avis' => 2, 'variantes' => [],
        ];
    }

    private function fakeServices(array ...$produits): void
    {
        Http::fake([
            'catalogue/*' => Http::response($produits),
            'medias/*'    => Http::response(['fichier' => 'pack-ab12.jpg', 'url' => 'http://localhost:8000/images/pack-ab12.jpg'], 201),
        ]);
    }

    /** @param array<int, int> $items produit_id => quantité */
    private function pack(array $items, array $attrs = []): Pack
    {
        $pack = Pack::create($attrs + ['nom' => 'Pack Été', 'prix_promo' => 199, 'est_actif' => true]);
        $pack->syncItems($items);

        return $pack->fresh();
    }

    private function form(array $attrs = []): array
    {
        return $attrs + [
            'nom' => 'Pack Été', 'prix_promo' => '199,5', 'couleur_fond' => '#735A65', 'couleur_texte' => '#FFFFFF',
            'est_actif' => '1', 'products' => json_encode([['id' => 1, 'quantite' => 2], ['id' => 2, 'quantite' => 1]]),
        ];
    }

    public function test_the_public_list_shows_active_packs_with_catalogue_prices_and_stock(): void
    {
        $this->fakeServices($this->produit(1), $this->produit(2, ['prix' => 50, 'promotion' => 0, 'quantite_stock' => 9]));
        $pack = $this->pack([1 => 2, 2 => 1], ['image' => 'pack.jpg']);
        $this->pack([1 => 1], ['est_actif' => false]);

        $this->getJson('/api/packs')->assertOk()->assertExactJson([[
            'id' => $pack->id, 'name' => 'Pack Été', 'description' => null, 'image_url' => 'http://localhost:8000/images/pack.jpg',
            'price' => 199, 'value' => 230, 'background' => '#735A65', 'color' => '#FFFFFF', 'button' => 'Voir le pack', 'active' => true, 'stock' => 2,
            'products' => [
                ['id' => 1, 'name' => 'Produit 1', 'brand' => 'Q', 'category' => 'Maquillage', 'sub_category' => 'Lèvres', 'image_url' => 'http://localhost:8000/images/rouge.jpg', 'price' => 90, 'quantity' => 2],
                ['id' => 2, 'name' => 'Produit 2', 'brand' => 'Q', 'category' => 'Maquillage', 'sub_category' => 'Lèvres', 'image_url' => 'http://localhost:8000/images/rouge.jpg', 'price' => 50, 'quantity' => 1],
            ],
        ]]);
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r['ids'] === '1,2' && $r->hasHeader('X-Service-Token', 'jeton-de-test'));
    }

    public function test_show_is_404_when_disabled_or_unknown(): void
    {
        $this->fakeServices($this->produit(1));
        $on = $this->pack([1 => 1]);
        $off = $this->pack([1 => 1], ['est_actif' => false]);

        $this->getJson("/api/packs/{$on->id}")->assertOk()->assertJsonPath('stock', 5);
        $this->getJson("/api/packs/{$off->id}")->assertNotFound()->assertExactJson(['message' => 'Élément introuvable.']);
        $this->getJson('/api/packs/999999')->assertNotFound();
        $this->getJson('/api/packs/99999999999999999999999')->assertNotFound();
    }

    public function test_a_trashed_missing_or_variant_product_makes_the_pack_unavailable(): void
    {
        $this->fakeServices($this->produit(1), $this->produit(2, ['supprime' => true]), $this->produit(3, ['variantes' => [['id' => 9]]]));

        foreach ([2, 3, 404] as $bad) {
            $pack = $this->pack([1 => 1, $bad => 1]);
            $this->getJson("/api/packs/{$pack->id}")->assertOk()->assertJsonPath('stock', 0);
        }
        $this->getJson('/api/packs/'.$this->pack([])->id)->assertOk()->assertJsonPath('stock', 0);
    }

    public function test_catalogue_down_gives_503(): void
    {
        Http::fake(['catalogue/*' => Http::response('', 500)]);
        $pack = $this->pack([1 => 1]);

        $this->getJson('/api/packs')->assertStatus(503)->assertJsonStructure(['message']);
        $this->getJson("/api/packs/{$pack->id}")->assertStatus(503);
        $this->commeRole('admin')->post('/api/manage/packs', $this->form())->assertStatus(503);
        $this->assertSame(1, Pack::count());
    }

    public function test_only_product_managers_and_admins_reach_the_back_office(): void
    {
        $this->fakeServices($this->produit(1), $this->produit(2));
        $pack = $this->pack([1 => 1], ['est_actif' => false]);

        $this->getJson('/api/manage/packs')->assertUnauthorized();
        foreach (['client', 'responsable_commandes'] as $role) {
            $this->commeRole($role)->getJson('/api/manage/packs')->assertForbidden();
            $this->commeRole($role)->post('/api/manage/packs', $this->form())->assertForbidden();
            $this->commeRole($role)->post("/api/manage/packs/{$pack->id}", $this->form())->assertForbidden();
            $this->commeRole($role)->delete("/api/manage/packs/{$pack->id}")->assertForbidden();
        }
        foreach (['responsable_produits', 'admin'] as $role) {
            $this->commeRole($role)->getJson('/api/manage/packs')->assertOk()->assertJsonCount(1)->assertJsonPath('0.active', false);
        }
    }

    public function test_create_update_and_delete(): void
    {
        $this->fakeServices($this->produit(1), $this->produit(2));
        // PNG dyal 1 pixel, bach les tests ma y7tajouch extension GD
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $id = $this->commeRole('responsable_produits')
            ->post('/api/manage/packs', $this->form(['image' => UploadedFile::fake()->createWithContent('a.png', $png)]))
            ->assertCreated()->assertJsonPath('message', 'Pack « Pack Été » créé.')->json('id');
        $pack = Pack::find($id);
        $this->assertSame(199.5, $pack->prix_promo);
        $this->assertSame('pack-ab12.jpg', $pack->image);
        $this->assertSame([1 => 2, 2 => 1], $pack->items->pluck('quantite', 'produit_id')->all());

        // Bla image jdida : l'9dima katb9a
        $this->commeRole('admin')->post("/api/manage/packs/$id", $this->form(['nom' => 'Pack Hiver', 'est_actif' => '0', 'products' => json_encode([['id' => 2, 'quantite' => 3]])]))
            ->assertOk()->assertExactJson(['message' => 'Pack « Pack Hiver » mis à jour.']);
        $pack = $pack->fresh();
        $this->assertFalse($pack->est_actif);
        $this->assertSame('pack-ab12.jpg', $pack->image);
        $this->assertSame([2 => 3], $pack->items->pluck('quantite', 'produit_id')->all());

        $this->commeRole('admin')->delete("/api/manage/packs/$id")->assertOk()->assertExactJson(['message' => 'Pack « Pack Hiver » supprimé.']);
        $this->assertSame(0, DB::table('pack_produit')->count());
        $this->commeRole('admin')->delete("/api/manage/packs/$id")->assertNotFound();
        $this->commeRole('admin')->post("/api/manage/packs/$id", $this->form())->assertNotFound();
    }

    public function test_invalid_data_is_refused(): void
    {
        $this->fakeServices($this->produit(1), $this->produit(3, ['variantes' => [['id' => 9]]]));
        $send = fn (array $attrs) => $this->commeRole('admin')->post('/api/manage/packs', $this->form($attrs))->assertStatus(422);

        $send(['nom' => '', 'prix_promo' => 0, 'couleur_fond' => 'rouge', 'products' => '[]'])->assertJsonValidationErrors(['nom', 'prix_promo', 'couleur_fond', 'products']);
        $send(['products' => json_encode([['id' => 1, 'quantite' => 21]])])->assertJsonValidationErrors(['products.0.quantite']);
        $send(['products' => json_encode([['id' => 1, 'quantite' => 1], ['id' => 1, 'quantite' => 1]])])->assertJsonValidationErrors(['products.0.id']);
        $send(['products' => '[1]'])->assertJsonValidationErrors(['products.0.id']);
        $send(['image' => UploadedFile::fake()->create('virus.php', 1, 'text/x-php')])->assertJsonValidationErrors(['image']);
        Http::assertNothingSent();

        $send(['products' => json_encode([['id' => 404, 'quantite' => 1]])])->assertJsonValidationErrors(['products.0.id']);
        $send(['products' => json_encode([['id' => 3, 'quantite' => 1]])])
            ->assertJsonPath('errors.products.0', 'Un pack ne peut pas contenir un produit à variantes (couleur ou taille).');

        $this->assertSame(0, Pack::count());
    }

    public function test_internal_packs_needs_the_token_and_returns_disabled_packs_too(): void
    {
        $a = $this->pack([1 => 2]);
        $b = $this->pack([2 => 1], ['est_actif' => false, 'image' => 'b.jpg']);

        $this->getJson("/internal/packs?ids={$a->id}")->assertUnauthorized();
        $this->commeService()->getJson("/internal/packs?ids={$b->id},{$a->id},999,abc")->assertOk()->assertExactJson([
            ['id' => $a->id, 'nom' => 'Pack Été', 'prix_promo' => 199, 'est_actif' => true, 'image' => null, 'produits' => [['produit_id' => 1, 'quantite' => 2]]],
            ['id' => $b->id, 'nom' => 'Pack Été', 'prix_promo' => 199, 'est_actif' => false, 'image' => 'b.jpg', 'produits' => [['produit_id' => 2, 'quantite' => 1]]],
        ]);
        $this->commeService()->getJson('/internal/packs')->assertOk()->assertExactJson([]);
    }

    // Nafs l'événement jouj mrat : l'marra tanya ma katbddl walo
    public function test_a_deleted_product_leaves_the_packs_and_a_duplicate_changes_nothing(): void
    {
        $prefixe = 'test.'.Str::random(8).'.';
        config(['evenements.prefixe' => $prefixe]);
        $pack = $this->pack([1 => 1, 2 => 1]);
        $event = json_encode(['id' => (string) Str::uuid(), 'type' => 'produit.supprime', 'version' => 1, 'occurred_at' => '2026-12-13T10:00:00Z', 'data' => ['produit_id' => 1]]);
        $redis = Redis::connection()->client();

        $redis->xAdd($prefixe.'catalogue', '*', ['event' => $event]);
        $this->artisan('evenements:consommer', ['--once' => true])->assertSuccessful();
        $this->assertSame([2], $pack->items()->pluck('produit_id')->all());

        $pack->syncItems([1 => 1, 2 => 1]);
        $redis->xAdd($prefixe.'catalogue', '*', ['event' => $event]);
        $this->artisan('evenements:consommer', ['--once' => true])->assertSuccessful();
        $this->assertSame([1, 2], $pack->items()->pluck('produit_id')->all());
        $this->assertSame(1, DB::table('evenements_traites')->count());

        $redis->del($prefixe.'catalogue');
    }

    public function test_local_without_url_returns_the_documented_example(): void
    {
        config(['services.catalogue.url' => null]);
        $this->app->detectEnvironment(fn () => 'local');
        Http::fake();

        $products = Catalogue::products([1, 2]);
        $this->assertSame([1], array_keys($products));
        $this->assertSame('Rouge', $products[1]['nom']);
        Http::assertNothingSent();
    }
}
