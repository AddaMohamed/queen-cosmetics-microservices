<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\FauxServices;
use Tests\TestCase;

class PanierTest extends TestCase
{
    use FauxServices;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fauxServices();
    }

    private function verifier(array $items)
    {
        return $this->postJson('/api/cart/check', ['items' => $items]);
    }

    public function test_prices_and_total_come_from_the_catalogue(): void
    {
        $r = $this->verifier([['id' => 1, 'quantity' => 2], ['id' => 3, 'variant_id' => 7, 'quantity' => 1]])->assertOk();

        $r->assertJsonPath('total', 400)->assertJsonPath('count', 3)->assertJsonPath('warnings', [])
            ->assertJsonPath('lines.0.price', 90)->assertJsonPath('lines.0.original_price', 100)->assertJsonPath('lines.0.promo', 10)
            ->assertJsonPath('lines.0.image_url', 'http://gateway.test/images/p1.jpg')
            ->assertJsonPath('lines.1.price', 220)->assertJsonPath('lines.1.variant_size', '30 ml')->assertJsonPath('lines.1.variant_color', '#f1c27d');
    }

    public function test_invalid_lines_are_removed_or_adjusted(): void
    {
        $this->produits[2]['quantite_stock'] = 0;
        $this->produits[4] = $this->produit(4, 'Ancien', ['supprime' => true]);

        $r = $this->verifier([
            ['id' => 1, 'quantity' => 20], ['id' => 2, 'quantity' => 1], ['id' => 3, 'quantity' => 1],
            ['id' => 4, 'quantity' => 1], ['id' => 99, 'quantity' => 1], ['pack_id' => 99, 'quantity' => 1],
        ])->assertOk();

        $this->assertCount(1, $r['lines']);
        $r->assertJsonPath('lines.0.quantity', 5);
        $this->assertSame([
            'Quantité de « Rouge » ajustée au stock disponible (5).',
            '« Vernis » n\'est plus disponible : retiré du panier.',
            'Choisissez à nouveau une option pour « Fond de teint » : retiré du panier.',
            "Un produit n'existe plus et a été retiré du panier.",
            "Un produit n'existe plus et a été retiré du panier.",
            "Un pack n'est plus disponible et a été retiré du panier.",
        ], $r['warnings']);
    }

    public function test_pack_line_stock_follows_its_products(): void
    {
        $r = $this->verifier([['pack_id' => 4, 'quantity' => 9]])->assertOk();

        $r->assertJsonPath('lines.0.name', 'Duo')->assertJsonPath('lines.0.stock', 4)->assertJsonPath('lines.0.quantity', 4)
            ->assertJsonPath('total', 480)->assertJsonPath('lines.0.products.1.quantity', 2);

        $this->packs[4]['est_actif'] = false;
        $this->verifier([['pack_id' => 4, 'quantity' => 1]])->assertOk()->assertJsonPath('lines', []);
    }

    public function test_empty_cart_calls_nobody(): void
    {
        $this->verifier([])->assertOk()->assertExactJson(['lines' => [], 'total' => 0, 'count' => 0, 'warnings' => []]);
        Http::assertNothingSent();
    }

    public function test_invalid_data_is_422(): void
    {
        $this->verifier([['id' => 1, 'quantity' => 0]])->assertStatus(422)->assertJsonValidationErrors('items.0.quantity');
        $this->postJson('/api/cart/check', [])->assertStatus(422)->assertJsonValidationErrors('items');
    }

    public function test_catalogue_down_is_503(): void
    {
        $this->pannes['catalogue'] = 500;

        $this->verifier([['id' => 1, 'quantity' => 1]])->assertStatus(503)->assertJsonStructure(['message']);
    }
}
