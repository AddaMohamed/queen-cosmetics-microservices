<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConsumeEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_acquitte_seulement_apres_traitement(): void
    {
        DB::table('favoris')->insert(['utilisateur_id' => 1, 'produit_id' => 7]);
        $ok = ['event' => json_encode(['id' => (string) Str::uuid(), 'type' => 'produit.supprime', 'data' => ['produit_id' => 7]])];
        $echec = ['event' => json_encode(['id' => 'pas-un-uuid', 'type' => 'produit.supprime', 'data' => ['produit_id' => 7]])];

        Redis::shouldReceive('xgroup')->twice();
        Redis::shouldReceive('xreadgroup')->twice()->andReturn([], ['queen.catalogue' => ['1-0' => $ok, '2-0' => $echec]]);
        Redis::shouldReceive('xack')->once()->with('queen.catalogue', 'favoris', ['1-0']);

        $this->artisan('events:consume --once')->assertSuccessful();
        $this->assertDatabaseCount('favoris', 0);
    }
}
