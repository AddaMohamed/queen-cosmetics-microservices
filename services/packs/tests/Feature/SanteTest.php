<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SanteTest extends TestCase
{
    public function test_health_repond_avec_base_et_redis(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'base' => 'ok', 'redis' => 'ok']);
    }

    public function test_route_inconnue_en_json(): void
    {
        $this->getJson('/api/nexiste-pas')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Élément introuvable.']);
    }

    public function test_ip_du_client_transmise_par_la_gateway(): void
    {
        // Les limites « par IP » (429) doivent voir l'IP du client, pas celle de la Gateway.
        Route::get('/test-ip', fn (Request $r) => ['ip' => $r->ip()]);

        $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
            ->withHeader('X-Forwarded-For', '41.250.10.20')
            ->getJson('/test-ip')
            ->assertExactJson(['ip' => '41.250.10.20']);
    }
}
