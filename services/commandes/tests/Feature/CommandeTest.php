<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\FauxServices;
use Tests\TestCase;

class CommandeTest extends TestCase
{
    use FauxServices, RefreshDatabase;

    private const RESERVER = 'POST /internal/stock/reservations';

    protected function setUp(): void
    {
        parent::setUp();
        $this->fauxServices();
    }

    private function assertRienEnregistre(): void
    {
        $this->assertDatabaseCount('commandes', 0);
        $this->assertDatabaseCount('evenements_sortants', 0);
    }

    public function test_client_places_an_order(): void
    {
        $cle = (string) Str::uuid();

        $r = $this->commander(cle: $cle)->assertCreated();

        $id = $r['order']['id'];
        $r->assertJsonPath('message', "Commande #$id enregistrée — vous réglerez à la livraison.")
            ->assertJsonPath('order.total', 180)
            ->assertJsonPath('order.status', 'En attente')
            ->assertJsonPath('order.is_new', true)
            ->assertJsonPath('order.delivery.phone', '0612345678')
            ->assertJsonPath('order.payment', ['method' => 'Livraison', 'status' => 'Non paye', 'amount' => 180])
            ->assertJsonPath('order.items.0.name', 'Rouge')
            ->assertJsonPath('order.items.0.quantity', 2)
            ->assertJsonPath('order.items.0.unit_price', 90)
            ->assertJsonPath('order.items.0.image_url', 'http://gateway.test/images/p1.jpg')
            ->assertJsonMissingPath('order.client');
        $this->assertDatabaseHas('commandes', ['id' => $id, 'reference' => $cle, 'client_id' => 1, 'client_nom' => 'Amina', 'client_email' => 'amina@example.test']);
        $this->assertDatabaseHas('historique_statuts', ['commande_id' => $id, 'statut' => 'En attente', 'par_id' => 1]);

        $evenement = DB::table('evenements_sortants')->sole();
        $this->assertSame('commande.creee', $evenement->type);
        $data = json_decode($evenement->donnees, true);
        $this->assertEqualsCanonicalizing(['commande_id', 'reference', 'client_id', 'client_nom', 'client_email', 'total', 'statut', 'date_commande'], array_keys($data));
        $this->assertSame($cle, $data['reference']);

        // La référence du stock = celle de la commande ; l'ancienne réservation est libérée avant
        $this->assertSame(["DELETE /internal/stock/reservations/$cle", self::RESERVER, "POST /internal/stock/reservations/$cle/confirm"], $this->appelsStock());
        Http::assertSent(fn (Request $q) => str_ends_with($q->url(), '/reservations') && $q['reference'] === $cle
            && $q['lignes'] === [['produit_id' => 1, 'variante_id' => null, 'quantite' => 2]]);
    }

    public function test_sending_twice_creates_one_order(): void
    {
        $cle = (string) Str::uuid();

        $premier = $this->commander(cle: $cle)->assertCreated();
        $second = $this->commander(cle: strtoupper($cle))->assertOk();

        $this->assertSame($premier['order']['id'], $second['order']['id']);
        $this->assertDatabaseCount('commandes', 1);
        $this->assertDatabaseCount('evenements_sortants', 1);
        $this->assertCount(3, $this->appelsStock());
    }

    public function test_key_of_another_client_or_still_running_is_409(): void
    {
        $cle = (string) Str::uuid();
        $this->commander(cle: $cle)->assertCreated();
        $this->commander(client: 2, cle: $cle)->assertStatus(409);

        $autre = (string) Str::uuid();
        config(['database.connections.autre' => config('database.connections.pgsql')]);
        DB::connection('autre')->select('SELECT pg_advisory_lock(hashtextextended(?, 0))', [$autre]);
        $this->commander(cle: $autre)->assertStatus(409);
        DB::purge('autre');

        $this->commander(cle: $autre)->assertCreated();
        $this->commander(cle: 'pas-un-uuid')->assertStatus(422)->assertJsonValidationErrors('Idempotency-Key');
    }

    // Un produit du pack à la corbeille : le pack entier n'est plus vendable (sinon plein prix pour moins de produits)
    public function test_pack_with_a_deleted_product_cannot_be_ordered(): void
    {
        $this->produits[2]['supprime'] = true;

        $this->commander(['items' => [['pack_id' => 4, 'quantity' => 1]]])->assertStatus(422)->assertJsonValidationErrors('items');
        $this->assertRienEnregistre();
        $this->postJson('/api/cart/check', ['items' => [['pack_id' => 4, 'quantity' => 1]]])->assertOk()->assertJsonPath('count', 0);
    }

    public function test_not_enough_stock_is_422(): void
    {
        $this->pannes['reserver'] = 409;

        $this->commander()->assertStatus(422)->assertJsonPath('errors.items.0', 'Stock insuffisant pour « Rouge ».');
        $this->assertRienEnregistre();
    }

    // B7 : panne après réservation = stock rendu
    public function test_failure_after_the_reservation_gives_the_stock_back(): void
    {
        foreach (['reserver', 'confirmer'] as $etape) {
            $cle = (string) Str::uuid();
            $this->pannes = [$etape => 500];

            $this->commander(cle: $cle)->assertStatus(503);

            $appels = $this->appelsStock();
            $this->assertSame("DELETE /internal/stock/reservations/$cle", end($appels));
            $this->assertRienEnregistre();
        }
    }

    public function test_failure_while_saving_gives_the_stock_back(): void
    {
        $this->produits[1]['nom'] = str_repeat('x', 200);   // ne rentre pas dans nom_produit
        $cle = (string) Str::uuid();

        $this->commander(cle: $cle)->assertStatus(500);

        $this->assertSame(["DELETE /internal/stock/reservations/$cle", self::RESERVER, "DELETE /internal/stock/reservations/$cle"], $this->appelsStock());
        $this->assertRienEnregistre();
    }

    public function test_identite_down_is_503_without_touching_stock(): void
    {
        $this->pannes['identite'] = 500;

        $this->commander()->assertStatus(503);
        $this->assertSame([], $this->appelsStock());
    }

    public function test_pack_is_split_on_its_products(): void
    {
        $r = $this->commander(['items' => [['pack_id' => 4, 'quantity' => 1], ['id' => 1, 'quantity' => 1]]])->assertCreated();

        $r->assertJsonPath('order.total', 210)->assertJsonPath('order.items.0.pack_name', 'Duo')
            ->assertJsonPath('order.items.0.unit_price', 60)->assertJsonPath('order.items.1.unit_price', 30)
            ->assertJsonPath('order.items.1.quantity', 2)->assertJsonPath('order.items.2.pack_name', null);
        // Le même produit dans un pack et à l'unité : une seule ligne de stock
        Http::assertSent(fn (Request $q) => str_ends_with($q->url(), '/reservations') && $q['lignes'] === [
            ['produit_id' => 1, 'variante_id' => null, 'quantite' => 2], ['produit_id' => 2, 'variante_id' => null, 'quantite' => 2],
        ]);
    }

    public function test_variant_is_copied_on_the_order(): void
    {
        $this->commander(['items' => [['id' => 3, 'variant_id' => 7, 'quantity' => 1]]])->assertCreated()
            ->assertJsonPath('order.items.0.variant_color', '#f1c27d')->assertJsonPath('order.items.0.variant_size', '30 ml')
            ->assertJsonPath('order.total', 220);
    }

    public function test_items_no_longer_sellable_are_422(): void
    {
        $cas = [
            [[['id' => 99, 'quantity' => 1]], "Un produit de votre panier n'existe plus."],
            [[['id' => 3, 'quantity' => 1]], 'Choisissez une option pour « Fond de teint ».'],
            [[['id' => 3, 'variant_id' => 8, 'quantity' => 1]], "Une option de « Fond de teint » n'existe plus."],
            [[['pack_id' => 99, 'quantity' => 1]], "Un pack de votre panier n'est plus disponible."],
        ];
        foreach ($cas as [$items, $message]) {
            $this->commander(['items' => $items])->assertStatus(422)->assertJsonPath('errors.items.0', $message);
        }
        $this->packs[4]['produits'][] = ['produit_id' => 3, 'quantite' => 1];   // produit à options dans un pack
        $this->commander(['items' => [['pack_id' => 4, 'quantity' => 1]]])->assertStatus(422)->assertJsonPath('errors.items.0', "« Duo » n'est plus disponible.");

        $this->assertSame([], $this->appelsStock());
        $this->assertRienEnregistre();
    }

    public function test_invalid_data_is_422(): void
    {
        $this->commander(['items' => [], 'telephone' => '123', 'majeur' => false, 'nom' => 'ab', 'ville' => '', 'adresse' => 'court'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items', 'telephone', 'majeur', 'nom', 'ville', 'adresse'])
            ->assertJsonPath('errors.items.0', 'Votre panier est vide.');
        $this->commander(['items' => [['id' => 1, 'quantity' => 21]]])->assertStatus(422)->assertJsonValidationErrors('items.0.quantity');
    }

    public function test_only_a_client_can_order(): void
    {
        $this->postJson('/api/orders', [])->assertUnauthorized();
        $this->commeRole('admin')->postJson('/api/orders', [])->assertForbidden();
        $this->commeRole('responsable_commandes')->postJson('/api/orders', [])->assertForbidden();
    }

    public function test_at_most_five_pending_orders(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->commander()->assertCreated();
        }

        $this->commander()->assertStatus(429)->assertJsonPath('message', "Vous avez déjà 5 commandes en attente. Patientez leur traitement avant d'en passer une nouvelle.");
        $this->commander(client: 2)->assertCreated();
    }

    public function test_at_most_ten_orders_per_hour(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->commander()->assertCreated();
            DB::table('commandes')->update(['statut' => 'Livree']);
        }

        $this->commander()->assertStatus(429)->assertJsonPath('message', 'Trop de commandes en peu de temps. Réessayez plus tard.');
    }
}
