<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\TestCase;

// utilisateur.anonymise (identite) : le nom et l'e-mail disparaissent des commandes (config réelle).
class AbonnementsTest extends TestCase
{
    use RefreshDatabase;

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

    private function anonymiser(array $data, ?string $id = null): string
    {
        $id ??= (string) Str::uuid();
        Redis::connection()->client()->xAdd(config('evenements.prefixe').'identite', '*', ['event' => json_encode([
            'id' => $id, 'type' => 'utilisateur.anonymise', 'version' => 1, 'occurred_at' => now()->utc()->toIso8601ZuluString(), 'data' => $data,
        ])]);
        $this->artisan('evenements:consommer', ['--once' => true])->assertSuccessful();

        return $id;
    }

    private function commande(int $client): Order
    {
        return Order::create([
            'reference' => (string) Str::uuid(), 'client_id' => $client, 'client_nom' => 'Amina', 'client_email' => 'amina@example.test',
            'total' => 90, 'nom_livraison' => 'Amina B', 'telephone' => '0600000000', 'ville' => 'Casablanca', 'adresse' => '12 rue des Fleurs',
        ]);
    }

    public function test_name_and_email_are_replaced_on_every_order_of_that_client(): void
    {
        $a = $this->commande(1);
        $b = $this->commande(1);
        $autre = $this->commande(2);
        $data = ['utilisateur_id' => 1, 'nom' => 'Compte supprimé', 'email' => 'supprime-1@anonyme.invalid'];

        $id = $this->anonymiser($data);
        $this->anonymiser($data, $id);

        foreach ([$a, $b] as $commande) {
            $this->assertSame(['Compte supprimé', 'supprime-1@anonyme.invalid'], [$commande->refresh()->client_nom, $commande->client_email]);
        }
        $this->assertSame('Amina', $autre->refresh()->client_nom);
    }

    public function test_invalid_data_is_ignored_without_blocking_the_stream(): void
    {
        $commande = $this->commande(1);

        $this->anonymiser(['utilisateur_id' => 1]);
        $this->anonymiser(['utilisateur_id' => 'x', 'nom' => 'A', 'email' => 'a@b.test']);

        $this->assertSame('Amina', $commande->refresh()->client_nom);
        $attente = Redis::connection()->client()->xPending(config('evenements.prefixe').'identite', 'commandes');
        $this->assertSame(0, $attente[0]);
    }
}
