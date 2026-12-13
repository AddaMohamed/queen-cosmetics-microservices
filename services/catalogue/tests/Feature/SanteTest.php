<?php

namespace Tests\Feature;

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
}
