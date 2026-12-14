<?php

namespace Tests\Feature;

use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesProducts;
use Tests\TestCase;

// Les tests dyal B2. RefreshDatabase : koul test kaybda b base khawya.
// getJson = kandirou requête bhal frontend ; assert... = kant2kkdou mn jawab.
class ProductTest extends TestCase
{
    use CreatesProducts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost:8000']);
    }

    // Liste : li f stock l'awwal, taman b promo, w smiyat les champs b7al l9dim
    public function test_the_list_shows_in_stock_first_with_the_current_field_names(): void
    {
        $inStock = $this->product(['nom' => 'Gloss', 'promotion' => 25, 'prix' => 200, 'image' => 'gloss.jpg']);
        $soldOut = $this->product(['nom' => 'Khol', 'quantite_stock' => 0]);

        $this->getJson('/api/products')->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $inStock->id)
            ->assertJsonPath('1.id', $soldOut->id)
            ->assertJsonPath('0.price', 150)
            ->assertJsonPath('0.original_price', 200)
            ->assertJsonPath('0.image_url', 'http://localhost:8000/images/gloss.jpg')
            ->assertJsonPath('1.in_stock', false)
            ->assertJsonStructure([['id', 'name', 'category', 'price', 'original_price', 'promo', 'own_promotion', 'brand', 'sub_category', 'rating', 'rating_count', 'stock', 'deleted', 'in_stock', 'low_stock', 'image', 'image_url']]);
    }

    // Filtre catégorie w recherche
    public function test_category_and_search_filter_the_list(): void
    {
        $this->product(['nom' => 'Parfum Rose', 'categorie' => 'Parfums']);
        $this->product(['nom' => 'Mascara']);

        $this->getJson('/api/products?category=Parfums')->assertJsonCount(1)->assertJsonPath('0.name', 'Parfum Rose');
        $this->getJson('/api/products?search=ROSE')->assertJsonCount(1);
        $this->getJson('/api/products?search=%25')->assertOk()->assertJsonCount(0);   // « % » n'est pas un joker
    }

    // Fiche : taman dyal variantes, tartib dyal images, favoris w note
    public function test_the_product_page_has_variants_gallery_and_counts(): void
    {
        $p = $this->product(['prix' => 100, 'promotion' => 10, 'note_moyenne' => 4.5, 'nb_avis' => 2, 'nb_favoris' => 7]);
        ProductVariant::create(['produit_id' => $p->id, 'volume_ml' => 50, 'prix' => 80, 'quantite_stock' => 5]);
        ProductVariant::create(['produit_id' => $p->id, 'volume_ml' => 100, 'quantite_stock' => 5]);
        ProductImage::create(['produit_id' => $p->id, 'chemin_image' => 'b.jpg', 'ordre_affichage' => 2]);
        ProductImage::create(['produit_id' => $p->id, 'chemin_image' => 'a.jpg', 'ordre_affichage' => 1]);

        $this->getJson("/api/products/{$p->id}")->assertOk()
            ->assertJsonPath('variants.0.price', 72)
            ->assertJsonPath('variants.0.size', '50 ml')
            ->assertJsonPath('variants.1.price', 90)
            ->assertJsonPath('gallery.0.url', 'http://localhost:8000/images/a.jpg')
            ->assertJsonPath('loves', 7)
            ->assertJsonPath('rating', 4.5)
            ->assertJsonPath('rating_count', 2);
    }

    // Produit ma kaynch wla f corbeille = 404
    public function test_an_unknown_or_trashed_product_is_404(): void
    {
        $p = $this->product();
        $p->delete();

        $this->getJson("/api/products/{$p->id}")->assertNotFound()->assertExactJson(['message' => 'Élément introuvable.']);
        $this->getJson('/api/products/999999')->assertNotFound();
        $this->getJson('/api/products/abc')->assertNotFound();
        $this->getJson('/api/products/99999999999999999999999')->assertNotFound();
        $this->getJson('/api/products')->assertJsonCount(0);
    }

    // Suggestions : nafs sous-catégorie, l'mzyan f note l'awwal
    public function test_suggestions_prefer_the_same_sub_category_best_rated_first(): void
    {
        $inCart = $this->product();
        $good = $this->product(['note_moyenne' => 5, 'nb_avis' => 1]);
        $plain = $this->product();
        $this->product(['quantite_stock' => 0]);
        $this->product(['sous_categorie' => 'Yeux']);

        $this->getJson("/api/products/suggestions?ids={$inCart->id}")->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $good->id)
            ->assertJsonPath('1.id', $plain->id);
    }

    // ids ghaltin w limit kbira wla salba
    public function test_suggestions_ignore_invalid_ids_and_cap_the_limit(): void
    {
        $inCart = $this->product();
        for ($i = 0; $i < 14; $i++) {
            $this->product();
        }

        $this->getJson('/api/products/suggestions?ids=abc,,-')->assertOk()->assertJsonCount(0);
        $this->getJson("/api/products/suggestions?ids={$inCart->id}&limit=500")->assertJsonCount(12);
        $this->getJson("/api/products/suggestions?ids={$inCart->id}&limit=-3")->assertJsonCount(1);
    }

    // Catégories bla tikrar, mrtbin, bla li f corbeille
    public function test_categories_are_distinct_sorted_and_ignore_trash(): void
    {
        $this->product(['categorie' => 'Parfums']);
        $this->product(['categorie' => 'Maquillage']);
        $this->product(['categorie' => 'Maquillage']);
        $this->product(['categorie' => null]);
        $this->product(['categorie' => 'Soins'])->delete();

        $this->getJson('/api/categories')->assertOk()->assertExactJson(['Maquillage', 'Parfums']);
    }
}
