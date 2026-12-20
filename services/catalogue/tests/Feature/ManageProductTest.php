<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\CreatesProducts;
use Tests\TestCase;

// Les tests dyal B3. medias w commandes simulés b Http::fake (b7al exemple dyal l'document API).
class ManageProductTest extends TestCase
{
    use CreatesProducts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url'                => 'http://localhost:8000',
            'services.medias.url'    => 'http://medias',
            'services.commandes.url' => 'http://commandes',
            'services.interne.token' => 'secret',
        ]);
    }

    // Headers li kayzid la Gateway
    private function as(string $role): static
    {
        return $this->withHeaders(['X-User-Id' => '1', 'X-User-Role' => $role, 'Accept' => 'application/json']);
    }

    // PNG dyal 1 pixel, bach les tests ma y7tajouch extension GD
    private function png(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function fakeServices(int $orders = 0): void
    {
        Http::fake([
            'medias/*'    => Http::response(['fichier' => 'rouge-ab12.jpg', 'url' => 'http://localhost:8000/images/rouge-ab12.jpg'], 201),
            'commandes/*' => fn () => Http::response($orders ? [Product::withTrashed()->max('id') => $orders] : []),
        ]);
    }

    private function events(): array
    {
        return DB::table('evenements_sortants')->orderBy('cree_le')->get()
            ->map(fn ($e) => [$e->type, json_decode($e->donnees, true)])->all();
    }

    // Une vente passée pendant que le formulaire était ouvert ne doit pas être effacée par l'enregistrement
    public function test_update_keeps_the_stock_sold_while_the_form_was_open(): void
    {
        $this->fakeServices();
        $p = $this->product(['quantite_stock' => 7]);   // formulaire ouvert à 10, puis 3 vendus
        $this->as('responsable_produits')->post("/api/manage/products/{$p->id}", ['nom' => 'Rouge', 'prix' => 100, 'stock' => 12, 'stock_initial' => 10])->assertOk();
        $this->assertSame(9, $p->refresh()->quantite_stock);   // 7 + 2 ajoutés

        $v = $p->variants()->create(['couleur' => '#AA0000', 'quantite_stock' => 2]);   // ouvert à 5, puis 3 vendus
        $this->as('responsable_produits')->post("/api/manage/products/{$p->id}", [
            'nom' => 'Rouge', 'prix' => 100, 'stock' => 0,
            'variants' => json_encode([['id' => $v->id, 'couleur' => '#AA0000', 'stock' => 5, 'stock_initial' => 5]]),
        ])->assertOk();
        $this->assertSame([2, 2], [$v->refresh()->quantite_stock, $p->refresh()->quantite_stock]);
    }

    public function test_only_the_right_role_can_write(): void
    {
        $p = $this->product();

        foreach (['client', 'admin', 'responsable_commandes'] as $role) {
            $this->as($role)->post('/api/manage/products', ['nom' => 'X', 'prix' => 10, 'stock' => 1])->assertForbidden();
            $this->as($role)->post("/api/manage/products/{$p->id}", [])->assertForbidden();
            $this->as($role)->delete("/api/manage/products/{$p->id}")->assertForbidden();
            $this->as($role)->post("/api/manage/products/{$p->id}/restore")->assertForbidden();
            $this->as($role)->delete("/api/manage/products/{$p->id}/force")->assertForbidden();
        }
        $this->as('client')->get('/api/manage/products')->assertForbidden();
        $this->as('admin')->get('/api/manage/products')->assertOk();
        $this->assertSame(1, Product::count());
    }

    public function test_without_a_user_the_back_office_is_401(): void
    {
        $this->getJson('/api/manage/products')->assertUnauthorized();
        $this->postJson('/api/manage/products', [])->assertUnauthorized();
    }

    public function test_create_saves_images_variants_and_emits_the_event(): void
    {
        $this->fakeServices();

        $this->as('responsable_produits')->post('/api/manage/products', [
            'nom' => 'Rouge', 'prix' => '99,5', 'stock' => 1, 'categorie' => 'Maquillage',
            'image' => $this->png('a.png'),
            'gallery' => [$this->png('b.png')],
            'variants' => json_encode([['couleur' => '#AA0000', 'stock' => 3], ['couleur' => '#00AA00', 'stock' => 4, 'prix' => '12,5']]),
        ])->assertCreated()
            ->assertJsonPath('message', 'Produit « Rouge » ajouté au catalogue.')
            ->assertJsonPath('product.original_price', 99.5)
            ->assertJsonPath('product.stock', 7)
            ->assertJsonPath('product.image', 'rouge-ab12.jpg')
            ->assertJsonCount(1, 'product.gallery')
            ->assertJsonCount(2, 'product.variants');

        $id = Product::value('id');
        $this->assertSame([['produit.modifie', ['nom' => 'Rouge', 'produit_id' => $id]]], $this->events());
        Http::assertSent(fn ($r) => $r->url() === 'http://medias/internal/medias' && $r->hasHeader('X-Service-Token', 'secret'));
    }

    public function test_invalid_data_is_refused_and_nothing_is_saved(): void
    {
        $this->fakeServices();

        $this->as('responsable_produits')->post('/api/manage/products', ['nom' => '', 'prix' => 0, 'stock' => -1, 'promotion' => 95])
            ->assertStatus(422)->assertJsonValidationErrors(['nom', 'prix', 'stock', 'promotion']);
        $this->as('responsable_produits')->post('/api/manage/products', [
            'nom' => 'X', 'prix' => 10, 'stock' => 1,
            'image' => UploadedFile::fake()->create('virus.php', 1, 'text/x-php'),
            'variants' => json_encode([['couleur' => '#AA0000', 'taille' => 'M', 'stock' => 1]]),
        ])->assertStatus(422)->assertJsonValidationErrors(['image', 'variants.0']);

        $this->assertSame(0, Product::count());
        $this->assertSame([], $this->events());
        Http::assertNothingSent();
    }

    public function test_medias_down_gives_503_and_saves_nothing(): void
    {
        Http::fake(['medias/*' => Http::response('', 500)]);

        $this->as('responsable_produits')->post('/api/manage/products', [
            'nom' => 'Rouge', 'prix' => 10, 'stock' => 1, 'image' => $this->png('a.png'),
        ])->assertStatus(503);

        $this->assertSame(0, Product::count());
    }

    public function test_update_keeps_variant_ids_and_never_touches_another_product(): void
    {
        $this->fakeServices();
        $p = $this->product(['image' => 'old.jpg']);
        $kept = ProductVariant::create(['produit_id' => $p->id, 'volume_ml' => 50, 'quantite_stock' => 1]);
        $dropped = ProductVariant::create(['produit_id' => $p->id, 'volume_ml' => 100, 'quantite_stock' => 1]);
        $foreign = ProductVariant::create(['produit_id' => $this->product()->id, 'volume_ml' => 10, 'quantite_stock' => 9]);
        $image = ProductImage::create(['produit_id' => $p->id, 'chemin_image' => 'g.jpg', 'ordre_affichage' => 1]);

        $this->as('responsable_produits')->post("/api/manage/products/{$p->id}", [
            'nom' => 'Nouveau', 'prix' => 50, 'stock' => 0,
            'remove_images' => [$image->id],
            'variants' => json_encode([['id' => $kept->id, 'volume_ml' => 50, 'stock' => 5], ['id' => $foreign->id, 'volume_ml' => 75, 'stock' => 2]]),
        ])->assertOk()
            ->assertJsonPath('product.name', 'Nouveau')
            ->assertJsonPath('product.image', 'old.jpg')
            ->assertJsonPath('product.stock', 7)
            ->assertJsonPath('product.variants.0.id', $kept->id)
            ->assertJsonCount(0, 'product.gallery');

        $this->assertNull(ProductVariant::find($dropped->id));
        $this->assertSame(9, $foreign->fresh()->quantite_stock);
        $this->assertSame([['produit.modifie', ['nom' => 'Nouveau', 'produit_id' => $p->id]]], $this->events());
    }

    public function test_the_gallery_stops_at_ten_images(): void
    {
        $this->fakeServices();
        $p = $this->product();
        for ($i = 0; $i < 10; $i++) {
            ProductImage::create(['produit_id' => $p->id, 'chemin_image' => "$i.jpg", 'ordre_affichage' => $i]);
        }

        $this->as('responsable_produits')->post("/api/manage/products/{$p->id}", [
            'nom' => 'X', 'prix' => 10, 'stock' => 1, 'gallery' => [$this->png('b.png')],
        ])->assertStatus(422)->assertJsonValidationErrors(['gallery']);

        Http::assertNothingSent();
    }

    public function test_trash_restore_and_the_back_office_list(): void
    {
        $p = $this->product(['quantite_stock' => 3]);
        $this->product(['categorie' => 'Parfums', 'quantite_stock' => 0]);

        $this->as('responsable_produits')->delete("/api/manage/products/{$p->id}")->assertOk();

        $this->as('admin')->get('/api/manage/products')->assertOk()
            ->assertJsonCount(2, 'products')
            ->assertJsonPath('categories', ['Parfums'])
            ->assertJsonPath('stats', ['total' => 1, 'rupture' => 1, 'faible' => 0, 'unites' => 0, 'corbeille' => 1]);

        $this->as('responsable_produits')->post("/api/manage/products/{$p->id}/restore")->assertOk();
        $this->assertFalse($p->fresh()->trashed());
        $this->as('responsable_produits')->post("/api/manage/products/{$p->id}/restore")->assertNotFound();
        $this->assertSame([], $this->events());
    }

    public function test_force_delete_is_refused_when_the_product_was_ordered(): void
    {
        $this->fakeServices(orders: 4);
        $p = $this->product();
        $p->delete();

        $this->as('responsable_produits')->delete("/api/manage/products/{$p->id}/force")->assertStatus(409);

        $this->assertNotNull(Product::withTrashed()->find($p->id));
        $this->assertSame([], $this->events());
    }

    public function test_force_delete_removes_the_product_and_emits_the_event(): void
    {
        $this->fakeServices();
        $p = $this->product();

        // Ghir mn la corbeille
        $this->as('responsable_produits')->delete("/api/manage/products/{$p->id}/force")->assertNotFound();
        $p->delete();
        $this->as('responsable_produits')->delete("/api/manage/products/{$p->id}/force")->assertOk();

        $this->assertNull(Product::withTrashed()->find($p->id));
        $this->assertSame([['produit.supprime', ['produit_id' => $p->id]]], $this->events());
    }

    public function test_force_delete_is_503_when_commandes_is_down(): void
    {
        Http::fake(['commandes/*' => Http::response('', 500)]);
        $p = $this->product();
        $p->delete();

        $this->as('responsable_produits')->delete("/api/manage/products/{$p->id}/force")->assertStatus(503);

        $this->assertNotNull(Product::withTrashed()->find($p->id));
    }

    // URL khawya + APP_ENV=local : jawab howa l'exemple dyal tableau 4
    public function test_local_without_urls_returns_the_documented_examples(): void
    {
        config(['services.medias.url' => null, 'services.commandes.url' => null]);
        $this->app->detectEnvironment(fn () => 'local');
        Http::fake();

        $this->assertSame('rouge-ab12.jpg', \App\Support\Medias::store($this->png('a.png'), 'Rouge'));
        $this->assertSame(4, \App\Support\Commandes::countForProduct(1));
        $this->assertSame(0, \App\Support\Commandes::countForProduct(2));
        Http::assertNothingSent();
    }

    public function test_internal_products_and_stats_need_the_service_token(): void
    {
        $p = $this->product(['promotion' => 10, 'image' => 'rouge.jpg', 'note_moyenne' => 4.5, 'nb_avis' => 2]);
        ProductVariant::create(['produit_id' => $p->id, 'volume_ml' => 50, 'quantite_stock' => 5]);
        $gone = $this->product(['quantite_stock' => 3]);
        $gone->delete();

        $this->getJson("/internal/products?ids={$p->id}")->assertUnauthorized();
        $this->getJson('/internal/stats', ['X-Service-Token' => 'faux'])->assertUnauthorized();

        $token = ['X-Service-Token' => 'secret'];
        $this->getJson("/internal/products?ids={$p->id},{$gone->id},999,abc", $token)->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.prix', 100)
            ->assertJsonPath('0.promotion', 10)
            ->assertJsonPath('0.supprime', false)
            ->assertJsonPath('0.note_moyenne', 4.5)
            ->assertJsonPath('0.variantes.0.prix', null)
            ->assertJsonPath('1.supprime', true);
        $this->getJson('/internal/products', $token)->assertOk()->assertExactJson([]);
        $this->getJson('/internal/stats', $token)->assertExactJson(['total' => 1, 'rupture' => 0, 'faible' => 0, 'unites' => 10]);
    }
}
