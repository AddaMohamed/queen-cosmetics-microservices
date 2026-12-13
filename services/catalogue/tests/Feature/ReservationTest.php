<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\CreatesProducts;
use Tests\TestCase;

// B6 : réserver, confirmer, libérer le stock, expiration 10 min.
class ReservationTest extends TestCase
{
    use CreatesProducts, RefreshDatabase;

    private function reserver(string $ref, array $lignes)
    {
        return $this->commeService()->postJson('/internal/stock/reservations', ['reference' => $ref, 'lignes' => $lignes]);
    }

    private function ligne(Product $p, int $quantite = 1, ?int $variante = null): array
    {
        return ['produit_id' => $p->id, 'variante_id' => $variante, 'quantite' => $quantite];
    }

    private function stock(Product $p): int
    {
        return (int) Product::withTrashed()->find($p->id)->quantite_stock;
    }

    private function expirer(string $ref): void
    {
        DB::update("UPDATE reservations_stock SET expire_le = now() - interval '1 second' WHERE commande_reference = ?", [$ref]);
    }

    public function test_two_orders_on_the_last_item_only_one_succeeds(): void
    {
        $p = $this->product(['nom' => 'Rouge', 'quantite_stock' => 1]);

        $this->reserver(Str::uuid(), [$this->ligne($p)])->assertCreated();
        $this->reserver(Str::uuid(), [$this->ligne($p)])
            ->assertStatus(409)
            ->assertExactJson(['message' => 'Stock insuffisant pour « Rouge ».', 'produit_id' => $p->id]);

        $this->assertSame(0, $this->stock($p));
    }

    public function test_all_or_nothing(): void
    {
        $a = $this->product(['quantite_stock' => 5]);
        $b = $this->product(['quantite_stock' => 1]);

        $this->reserver(Str::uuid(), [$this->ligne($a, 2), $this->ligne($b, 2)])
            ->assertStatus(409)->assertJsonPath('produit_id', $b->id);

        $this->assertSame(5, $this->stock($a));
        $this->assertDatabaseCount('reservations_stock', 0);
    }

    public function test_same_reference_reserves_once(): void
    {
        $p = $this->product(['quantite_stock' => 3]);
        $ref = (string) Str::uuid();

        $this->reserver($ref, [$this->ligne($p, 2)])->assertCreated();
        $this->reserver($ref, [$this->ligne($p, 2)])->assertCreated();

        $this->assertSame(1, $this->stock($p));
    }

    // commandes kat7rrer mn b3d échec, w client kay3awd b nafs l'Idempotency-Key
    public function test_a_released_or_expired_reference_reserves_again(): void
    {
        $p = $this->product(['quantite_stock' => 3]);
        $ref = (string) Str::uuid();

        $this->reserver($ref, [$this->ligne($p, 2)])->assertCreated();
        $this->commeService()->deleteJson("/internal/stock/reservations/$ref")->assertNoContent();
        $this->reserver($ref, [$this->ligne($p, 1)])->assertCreated();
        $this->assertSame(2, $this->stock($p));

        $this->expirer($ref);   // la boucle n'est pas encore passée
        $this->reserver($ref, [$this->ligne($p, 2)])->assertCreated();
        $this->assertSame(1, $this->stock($p));
        $this->commeService()->postJson("/internal/stock/reservations/$ref/confirm")->assertNoContent();
    }

    public function test_repeated_lines_are_added_up(): void
    {
        $p = $this->product(['quantite_stock' => 3]);

        $this->reserver(Str::uuid(), [$this->ligne($p, 2), $this->ligne($p, 2)])->assertStatus(409);

        $this->assertSame(3, $this->stock($p));
    }

    public function test_variants_keep_the_product_total(): void
    {
        $p = $this->product(['quantite_stock' => 5]);
        $rouge = $p->variants()->create(['couleur' => '#ff0000', 'quantite_stock' => 2]);
        $p->variants()->create(['couleur' => '#000000', 'quantite_stock' => 3]);
        $ref = (string) Str::uuid();

        $this->reserver(Str::uuid(), [$this->ligne($p)])->assertStatus(409);                  // variante obligatoire
        $this->reserver(Str::uuid(), [$this->ligne($p, 1, 999999)])->assertStatus(409);       // variante inconnue
        $this->reserver(Str::uuid(), [$this->ligne($p, 3, $rouge->id)])->assertStatus(409);   // stock de la variante
        $this->reserver($ref, [$this->ligne($p, 2, $rouge->id)])->assertCreated();

        $this->assertSame(0, $rouge->fresh()->quantite_stock);
        $this->assertSame(3, $this->stock($p));

        $this->commeService()->deleteJson("/internal/stock/reservations/$ref")->assertNoContent();
        $this->assertSame(2, $rouge->fresh()->quantite_stock);
        $this->assertSame(5, $this->stock($p));
    }

    public function test_unknown_or_trashed_product_is_409(): void
    {
        $p = $this->product();
        $p->delete();

        $this->reserver(Str::uuid(), [$this->ligne($p)])->assertStatus(409)->assertJsonPath('produit_id', $p->id);
        $this->reserver(Str::uuid(), [['produit_id' => 999999, 'variante_id' => null, 'quantite' => 1]])->assertStatus(409);
    }

    public function test_release_gives_the_stock_back_once(): void
    {
        $p = $this->product(['quantite_stock' => 3]);
        $ref = (string) Str::uuid();
        $this->reserver($ref, [$this->ligne($p, 2)])->assertCreated();
        $p->delete();   // corbeille entre-temps : le stock revient quand même

        $this->commeService()->deleteJson("/internal/stock/reservations/$ref")->assertNoContent();
        $this->commeService()->deleteJson("/internal/stock/reservations/$ref")->assertNoContent();
        $this->commeService()->deleteJson('/internal/stock/reservations/'.Str::uuid())->assertNoContent();

        $this->assertSame(3, $this->stock($p));
    }

    public function test_confirmed_reservation_does_not_expire_but_can_be_released(): void
    {
        $p = $this->product(['quantite_stock' => 3]);
        $ref = (string) Str::uuid();
        $this->reserver($ref, [$this->ligne($p, 2)])->assertCreated();

        $this->commeService()->postJson("/internal/stock/reservations/$ref/confirm")->assertNoContent();
        $this->commeService()->postJson("/internal/stock/reservations/$ref/confirm")->assertNoContent();
        $this->expirer($ref);
        $this->artisan('stock:liberer-expirees')->assertSuccessful();
        $this->assertSame(1, $this->stock($p));

        // Commande refusée : le stock revient
        $this->commeService()->deleteJson("/internal/stock/reservations/$ref")->assertNoContent();
        $this->assertSame(3, $this->stock($p));
    }

    public function test_unconfirmed_reservation_expires_after_ten_minutes(): void
    {
        $p = $this->product(['quantite_stock' => 3]);
        $ref = (string) Str::uuid();
        $this->reserver($ref, [$this->ligne($p, 2)])->assertCreated();
        $minutes = DB::scalar('SELECT EXTRACT(EPOCH FROM (expire_le - cree_le)) / 60 FROM reservations_stock WHERE commande_reference = ?', [$ref]);
        $this->assertEquals(10, (float) $minutes);

        $this->artisan('stock:liberer-expirees')->assertSuccessful();
        $this->assertSame(1, $this->stock($p));   // pas encore expirée

        $this->expirer($ref);
        $this->artisan('stock:liberer-expirees')->assertSuccessful();
        $this->artisan('stock:liberer-expirees')->assertSuccessful();
        $this->assertSame(3, $this->stock($p));

        $this->commeService()->postJson("/internal/stock/reservations/$ref/confirm")->assertStatus(409);
    }

    public function test_confirm_is_409_when_unknown_or_expired(): void
    {
        $p = $this->product(['quantite_stock' => 3]);
        $ref = (string) Str::uuid();
        $this->reserver($ref, [$this->ligne($p, 2)])->assertCreated();
        $this->expirer($ref);   // la boucle n'est pas encore passée

        $this->commeService()->postJson("/internal/stock/reservations/$ref/confirm")->assertStatus(409)->assertJsonStructure(['message']);
        $this->assertSame(3, $this->stock($p));
        $this->commeService()->postJson('/internal/stock/reservations/'.Str::uuid().'/confirm')->assertStatus(409);
    }

    public function test_invalid_data_is_422(): void
    {
        $p = $this->product();

        $this->reserver('pas-un-uuid', [$this->ligne($p)])->assertStatus(422)->assertJsonValidationErrors('reference');
        $this->reserver(Str::uuid(), [])->assertStatus(422)->assertJsonValidationErrors('lignes');
        $this->reserver(Str::uuid(), [$this->ligne($p, 0)])->assertStatus(422)->assertJsonValidationErrors('lignes.0.quantite');
    }

    public function test_the_service_token_is_required(): void
    {
        $ref = Str::uuid();

        $this->postJson('/internal/stock/reservations', [])->assertUnauthorized();
        $this->postJson("/internal/stock/reservations/$ref/confirm")->assertUnauthorized();
        $this->deleteJson("/internal/stock/reservations/$ref")->assertUnauthorized();
    }
}
