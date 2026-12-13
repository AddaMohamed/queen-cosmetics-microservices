<?php

namespace Tests\Feature;

use App\Evenements\Gestionnaire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class EvenementsTest extends TestCase
{
    use RefreshDatabase;

    private string $prefixe;

    protected function setUp(): void
    {
        parent::setUp();

        // Flux isolés pour ce test (Redis est partagé).
        $this->prefixe = 'test.'.Str::random(8).'.';
        config([
            'evenements.prefixe' => $this->prefixe,
            'evenements.abonnements' => ['catalogue' => ['produit.supprime' => GestionnaireDeTest::class]],
        ]);
        GestionnaireDeTest::$recus = [];
        GestionnaireDeTest::$echouer = false;
    }

    protected function tearDown(): void
    {
        $redis = Redis::connection()->client();
        foreach ($redis->keys($this->prefixe.'*') as $cle) {
            $redis->del($cle);
        }

        parent::tearDown();
    }

    private function redis()
    {
        return Redis::connection()->client();
    }

    private function enveloppe(string $type = 'produit.supprime', array $data = ['produit_id' => 12], ?string $id = null): string
    {
        return json_encode([
            'id' => $id ?? (string) Str::uuid(),
            'type' => $type,
            'version' => 1,
            'occurred_at' => now()->utc()->toIso8601ZuluString(),
            'data' => $data,
        ]);
    }

    public function test_consommateur_ignore_les_doublons_et_acquitte(): void
    {
        $flux = $this->prefixe.'catalogue';
        $id = (string) Str::uuid();
        $this->redis()->xAdd($flux, '*', ['event' => $this->enveloppe(id: $id)]);
        $this->redis()->xAdd($flux, '*', ['event' => $this->enveloppe(id: $id)]);           // doublon
        $this->redis()->xAdd($flux, '*', ['event' => $this->enveloppe('produit.modifie')]); // pas abonné
        $this->redis()->xAdd($flux, '*', ['event' => '{pas du json']);                     // illisible

        $this->artisan('evenements:consommer', ['--once' => true])->assertSuccessful();

        $this->assertSame([['produit_id' => 12]], GestionnaireDeTest::$recus);
        $this->assertSame(1, DB::table('evenements_traites')->where('event_id', $id)->count());
        $this->assertSame(0, $this->redis()->xPending($flux, 'packs')[0]);
    }

    public function test_echec_du_gestionnaire_puis_reprise(): void
    {
        $flux = $this->prefixe.'catalogue';
        $id = (string) Str::uuid();
        $this->redis()->xAdd($flux, '*', ['event' => $this->enveloppe(id: $id)]);

        GestionnaireDeTest::$echouer = true;
        $this->artisan('evenements:consommer', ['--once' => true])->assertSuccessful();

        $this->assertSame([], GestionnaireDeTest::$recus);
        $this->assertSame(0, DB::table('evenements_traites')->count());
        $this->assertSame(1, $this->redis()->xPending($flux, 'packs')[0]);

        // Le service redémarre : le message non acquitté est repris.
        GestionnaireDeTest::$echouer = false;
        config(['evenements.reprise_apres_ms' => 0]);
        $this->artisan('evenements:consommer', ['--once' => true])->assertSuccessful();

        $this->assertSame([['produit_id' => 12]], GestionnaireDeTest::$recus);
        $this->assertSame(1, DB::table('evenements_traites')->where('event_id', $id)->count());
        $this->assertSame(0, $this->redis()->xPending($flux, 'packs')[0]);
    }
}

class GestionnaireDeTest implements Gestionnaire
{
    public static array $recus = [];

    public static bool $echouer = false;

    public function traiter(array $data, array $evenement): void
    {
        if (self::$echouer) {
            throw new RuntimeException('panne simulée');
        }
        self::$recus[] = $data;
    }
}
