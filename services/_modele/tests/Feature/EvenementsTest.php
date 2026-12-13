<?php

namespace Tests\Feature;

use App\Evenements\Gestionnaire;
use App\Evenements\Outbox;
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

    public function test_outbox_publie_une_seule_fois_avec_l_enveloppe(): void
    {
        DB::transaction(fn () => Outbox::enregistrer('modele.teste', ['produit_id' => 5, 'prix' => 12.0, 'nom' => 'Crème éclat']));

        $this->artisan('evenements:publier', ['--once' => true])->assertSuccessful();
        $this->artisan('evenements:publier', ['--once' => true])->assertSuccessful();

        $messages = $this->redis()->xRange($this->prefixe.'modele', '-', '+');
        $this->assertCount(1, $messages);

        $evenement = json_decode(array_values($messages)[0]['evenement'], true);
        $this->assertTrue(Str::isUuid($evenement['id']));
        $this->assertSame('modele.teste', $evenement['type']);
        $this->assertSame(1, $evenement['version']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d\.\d{6}Z$/', $evenement['occurred_at']);
        // jsonb (PostgreSQL) ne garde pas l'ordre des clés : on compare le contenu.
        $this->assertEquals(['produit_id' => 5, 'prix' => 12.0, 'nom' => 'Crème éclat'], $evenement['data']);

        $this->assertSame(0, DB::table('evenements_sortants')->whereNull('publie_le')->count());
    }

    public function test_outbox_annulee_avec_la_transaction(): void
    {
        try {
            DB::transaction(function () {
                Outbox::enregistrer('modele.teste', ['x' => 1]);
                throw new RuntimeException('échec du changement');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(0, DB::table('evenements_sortants')->count());
    }

    public function test_consommateur_ignore_les_doublons_et_acquitte(): void
    {
        $flux = $this->prefixe.'catalogue';
        $id = (string) Str::uuid();
        $this->redis()->xAdd($flux, '*', ['evenement' => $this->enveloppe(id: $id)]);
        $this->redis()->xAdd($flux, '*', ['evenement' => $this->enveloppe(id: $id)]);           // doublon
        $this->redis()->xAdd($flux, '*', ['evenement' => $this->enveloppe('produit.modifie')]); // pas abonné
        $this->redis()->xAdd($flux, '*', ['evenement' => '{pas du json']);                     // illisible

        $this->artisan('evenements:consommer', ['--once' => true])->assertSuccessful();

        $this->assertSame([['produit_id' => 12]], GestionnaireDeTest::$recus);
        $this->assertSame(1, DB::table('evenements_traites')->where('event_id', $id)->count());
        $this->assertSame(0, $this->redis()->xPending($flux, 'modele')[0]);
    }

    public function test_echec_du_gestionnaire_puis_reprise(): void
    {
        $flux = $this->prefixe.'catalogue';
        $id = (string) Str::uuid();
        $this->redis()->xAdd($flux, '*', ['evenement' => $this->enveloppe(id: $id)]);

        GestionnaireDeTest::$echouer = true;
        $this->artisan('evenements:consommer', ['--once' => true])->assertSuccessful();

        $this->assertSame([], GestionnaireDeTest::$recus);
        $this->assertSame(0, DB::table('evenements_traites')->count());
        $this->assertSame(1, $this->redis()->xPending($flux, 'modele')[0]);

        // Le service redémarre : le message non acquitté est repris.
        GestionnaireDeTest::$echouer = false;
        config(['evenements.reprise_apres_ms' => 0]);
        $this->artisan('evenements:consommer', ['--once' => true])->assertSuccessful();

        $this->assertSame([['produit_id' => 12]], GestionnaireDeTest::$recus);
        $this->assertSame(1, DB::table('evenements_traites')->where('event_id', $id)->count());
        $this->assertSame(0, $this->redis()->xPending($flux, 'modele')[0]);
    }

    public function test_de_bout_en_bout_entre_deux_services(): void
    {
        // « catalogue » publie...
        config(['evenements.service' => 'catalogue']);
        DB::transaction(fn () => Outbox::enregistrer('produit.supprime', ['produit_id' => 33]));
        $this->artisan('evenements:publier', ['--once' => true])->assertSuccessful();

        // ... « modele » consomme.
        config(['evenements.service' => 'modele']);
        $this->artisan('evenements:consommer', ['--once' => true])->assertSuccessful();

        $this->assertSame([['produit_id' => 33]], GestionnaireDeTest::$recus);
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
