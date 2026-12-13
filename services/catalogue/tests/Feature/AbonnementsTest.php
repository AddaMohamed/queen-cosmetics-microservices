<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Support\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\CreatesProducts;
use Tests\TestCase;

// Copies note / avis / favoris du produit, mises à jour par avis et favoris (config/evenements.php réelle).
class AbonnementsTest extends TestCase
{
    use CreatesProducts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['evenements.prefixe' => 'test.'.Str::random(8).'.']);   // Redis est partagé
    }

    protected function tearDown(): void
    {
        $redis = Redis::connection()->client();
        foreach ($redis->keys(config('evenements.prefixe').'*') as $cle) {
            $redis->del($cle);
        }

        parent::tearDown();
    }

    private function recevoir(string $emetteur, string $type, array $data, ?string $id = null): string
    {
        $id ??= (string) Str::uuid();
        Redis::connection()->client()->xAdd(config('evenements.prefixe').$emetteur, '*', ['event' => json_encode([
            'id' => $id, 'type' => $type, 'version' => 1, 'occurred_at' => now()->utc()->toIso8601ZuluString(), 'data' => $data,
        ])]);
        $this->artisan('evenements:consommer', ['--once' => true])->assertSuccessful();

        return $id;
    }

    private function copies(Product $p): array
    {
        $p = Product::withTrashed()->find($p->id);

        return [$p->note_moyenne, $p->nb_avis, $p->nb_favoris];
    }

    private function note(int $produit, float $moyenne, int $n, ?string $id = null): string
    {
        return $this->recevoir('avis', 'avis.note_changee', ['produit_id' => $produit, 'note_moyenne' => $moyenne, 'nb_avis' => $n], $id);
    }

    public function test_rating_and_favorites_reach_the_product_page(): void
    {
        $p = $this->product();

        $this->note($p->id, 4.33, 3);
        $this->recevoir('favoris', 'favori.compte_change', ['produit_id' => $p->id, 'nb_favoris' => 7]);

        $this->assertSame([4.33, 3, 7], $this->copies($p));
        $this->getJson("/api/products/{$p->id}")->assertOk()
            ->assertJsonPath('rating', 4.3)->assertJsonPath('rating_count', 3)->assertJsonPath('loves', 7);
    }

    public function test_the_same_event_received_twice_changes_nothing(): void
    {
        $p = $this->product();

        $ancien = $this->note($p->id, 2, 1);
        $this->note($p->id, 3, 2);
        $this->note($p->id, 2, 1, $ancien);   // renvoi de l'ancien

        $this->assertSame([3.0, 2, 0], $this->copies($p));
    }

    public function test_a_trashed_product_is_updated_and_an_unknown_one_ignored(): void
    {
        $p = $this->product();
        $p->delete();

        $this->note($p->id, 5, 1);
        $this->recevoir('favoris', 'favori.compte_change', ['produit_id' => 999999, 'nb_favoris' => 1]);

        $this->assertSame([5.0, 1, 0], $this->copies($p));
    }

    private function refuser(string $reference, ?string $id = null): string
    {
        return $this->recevoir('commandes', 'commande.refusee', ['commande_id' => 1, 'reference' => $reference], $id);
    }

    public function test_a_refused_order_gives_the_stock_back_once(): void
    {
        $p = $this->product(['quantite_stock' => 5]);
        $ref = (string) Str::uuid();
        Stock::reserve($ref, [['produit_id' => $p->id, 'variante_id' => null, 'quantite' => 2]]);
        Stock::confirm($ref);   // commande enregistrée

        $id = $this->refuser($ref);
        $this->refuser($ref, $id);   // le même événement
        $this->refuser($ref);        // un autre événement pour la même commande

        $this->assertSame(5, Product::find($p->id)->quantite_stock);
    }

    public function test_a_refusal_without_reservation_or_with_bad_data_changes_nothing(): void
    {
        $p = $this->product(['quantite_stock' => 5]);

        $this->refuser((string) Str::uuid());
        $this->refuser('pas-un-uuid');

        $this->assertSame(5, Product::find($p->id)->quantite_stock);
        $attente = Redis::connection()->client()->xPending(config('evenements.prefixe').'commandes', 'catalogue');
        $this->assertSame(0, $attente[0]);
    }

    public function test_invalid_data_is_ignored_without_blocking_the_stream(): void
    {
        $p = $this->product();

        $this->note($p->id, 9, 1);
        $this->recevoir('favoris', 'favori.compte_change', ['produit_id' => $p->id, 'nb_favoris' => -1]);
        $this->recevoir('favoris', 'favori.compte_change', ['produit_id' => $p->id]);

        $this->assertSame([0.0, 0, 0], $this->copies($p));
        foreach (['avis', 'favoris'] as $emetteur) {
            $attente = Redis::connection()->client()->xPending(config('evenements.prefixe').$emetteur, 'catalogue');
            $this->assertSame(0, $attente[0]);
        }
    }
}
