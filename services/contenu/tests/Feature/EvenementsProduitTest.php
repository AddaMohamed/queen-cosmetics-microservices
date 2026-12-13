<?php

namespace Tests\Feature;

use App\Evenements\Gestionnaires\ProduitModifie;
use App\Evenements\Gestionnaires\ProduitSupprime;
use App\Models\Advertisement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Événements reçus de catalogue (contracts/events.md) : produit.modifie et produit.supprime. */
class EvenementsProduitTest extends TestCase
{
    use RefreshDatabase;

    private function evenement(string $type, array $data): array
    {
        return ['id' => (string) Str::uuid(), 'type' => $type, 'version' => 1, 'occurred_at' => now()->toIso8601String(), 'data' => $data];
    }

    public function test_abonnements_declares(): void
    {
        $this->assertSame(
            ['produit.modifie' => ProduitModifie::class, 'produit.supprime' => ProduitSupprime::class],
            config('evenements.abonnements.catalogue'),
        );
        $this->assertSame('contenu', config('evenements.service'));
    }

    public function test_produit_modifie_met_a_jour_le_nom_et_se_rejoue_sans_effet_double(): void
    {
        $lie = Advertisement::create(['titre' => 'A', 'reduction' => 10, 'produit_id' => 5, 'produit_nom' => 'Ancien']);
        $autre = Advertisement::create(['titre' => 'B', 'reduction' => 10, 'produit_id' => 6, 'produit_nom' => 'Autre']);
        $sans = Advertisement::create(['titre' => 'C', 'reduction' => 0]);
        $data = ['produit_id' => 5, 'nom' => 'Nouveau nom'];

        (new ProduitModifie)->traiter($data, $this->evenement('produit.modifie', $data));
        (new ProduitModifie)->traiter($data, $this->evenement('produit.modifie', $data));

        $this->assertSame('Nouveau nom', $lie->fresh()->produit_nom);
        $this->assertSame('Autre', $autre->fresh()->produit_nom);
        $this->assertNull($sans->fresh()->produit_nom);
        $this->getJson('/api/advertisements')->assertJsonFragment(['product_name' => 'Nouveau nom']);
    }

    public function test_produit_supprime_delie_la_publicite_sans_la_supprimer(): void
    {
        $lie = Advertisement::create(['titre' => 'A', 'reduction' => 10, 'produit_id' => 5, 'produit_nom' => 'Rouge', 'image' => 'a-1234abcd.png']);
        $autre = Advertisement::create(['titre' => 'B', 'reduction' => 10, 'produit_id' => 6, 'produit_nom' => 'Autre']);
        $data = ['produit_id' => 5];

        (new ProduitSupprime)->traiter($data, $this->evenement('produit.supprime', $data));
        (new ProduitSupprime)->traiter($data, $this->evenement('produit.supprime', $data));

        $lie = $lie->fresh();
        $this->assertNull($lie->produit_id);
        $this->assertNull($lie->produit_nom);
        $this->assertSame('a-1234abcd.png', $lie->image);
        $this->assertSame(6, $autre->fresh()->produit_id);
        $this->assertDatabaseCount('publicites', 2);
    }

    public function test_le_consommateur_traite_les_vrais_evenements_du_flux_catalogue(): void
    {
        // Flux isolés pour ce test (Redis est partagé) ; les abonnements sont ceux de config/evenements.php.
        $prefixe = 'test.'.Str::random(8).'.';
        config(['evenements.prefixe' => $prefixe]);
        $redis = Redis::connection()->client();
        $lie = Advertisement::create(['titre' => 'A', 'reduction' => 10, 'produit_id' => 5, 'produit_nom' => 'Ancien']);
        $autre = Advertisement::create(['titre' => 'B', 'reduction' => 10, 'produit_id' => 6, 'produit_nom' => 'Autre']);
        $modifie = $this->evenement('produit.modifie', ['produit_id' => 5, 'nom' => 'Nouveau']);   // même id deux fois = doublon
        $supprime = $this->evenement('produit.supprime', ['produit_id' => 6]);

        try {
            $redis->xAdd($prefixe.'catalogue', '*', ['event' => json_encode($modifie)]);
            $redis->xAdd($prefixe.'catalogue', '*', ['event' => json_encode($modifie)]);   // doublon : sans effet
            $redis->xAdd($prefixe.'catalogue', '*', ['event' => json_encode($supprime)]);
            $this->artisan('evenements:consommer', ['--once' => true])->assertSuccessful();
        } finally {
            foreach ($redis->keys($prefixe.'*') as $cle) {
                $redis->del($cle);
            }
        }

        $this->assertSame('Nouveau', $lie->fresh()->produit_nom);
        $this->assertNull($autre->fresh()->produit_id);
        $this->assertDatabaseCount('evenements_traites', 2);
    }
}
