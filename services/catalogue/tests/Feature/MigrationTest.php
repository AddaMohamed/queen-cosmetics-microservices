<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationTest extends TestCase
{
    use RefreshDatabase;

    // Test : mn b3d migration, wach les 6 tables kaynin ?
    public function test_the_migration_creates_the_catalogue_tables(): void
    {
        foreach (['produits', 'variantes_produits', 'images_produits', 'reservations_stock', 'evenements_sortants', 'evenements_traites'] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
    }
}
