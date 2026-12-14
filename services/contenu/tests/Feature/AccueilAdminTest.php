<?php

namespace Tests\Feature;

use App\Models\HomeSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** /api/home et /api/admin/home : succès, refus de rôle, données invalides. */
class AccueilAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_accueil_d_origine_visible_par_tous(): void
    {
        $this->getJson('/api/home')->assertOk()
            ->assertJsonPath('services_visible', true)
            ->assertJsonPath('reviews_title', 'Ce que nos clients en disent')
            ->assertJsonPath('spotlight_product_id', null);
    }

    public function test_modification_partielle(): void
    {
        $this->fauxServices([['id' => 5, 'nom' => 'Rouge', 'supprime' => false]]);

        $this->commeAdmin()->putJson('/api/admin/home', ['brands_visible' => '0', 'spotlight_product_id' => '5'])
            ->assertOk()->assertJsonPath('message', 'Accueil enregistré.')
            ->assertJsonPath('home.brands_visible', false)
            ->assertJsonPath('home.spotlight_product_id', 5)
            ->assertJsonPath('home.reviews_visible', true);

        $this->commeAdmin()->putJson('/api/admin/home', ['reviews_title' => 'Avis'])->assertJsonPath('home.spotlight_product_id', 5);
    }

    public function test_marques_gerees_par_l_admin(): void
    {
        $this->getJson('/api/home')->assertJsonPath('brands', null);

        $marques = [['name' => 'Dior', 'active' => '1'], ['name' => 'MAC', 'active' => '0']];
        $this->commeAdmin()->putJson('/api/admin/home', ['brands' => $marques])->assertOk()
            ->assertJsonPath('home.brands', [['name' => 'Dior', 'active' => true], ['name' => 'MAC', 'active' => false]]);

        $this->commeAdmin()->putJson('/api/admin/home', ['brands' => []])->assertJsonPath('home.brands', []);
    }

    public static function donneesInvalides(): array
    {
        return [
            'couleur' => [['spotlight_color' => 'rouge'], 'spotlight_color'],
            'titre vide' => [['reviews_title' => ''], 'reviews_title'],
            'service sans texte' => [['services' => array_fill(0, 4, ['title' => 'A', 'text' => ''])], 'services.0.text'],
            'trois services' => [['services' => array_fill(0, 3, ['title' => 'A', 'text' => 'B'])], 'services'],
            'marque en double' => [['brands' => [['name' => 'Dior', 'active' => true], ['name' => 'dior', 'active' => true]]], 'brands.0.name'],
            'produit inconnu' => [['spotlight_product_id' => 99], 'spotlight_product_id'],
        ];
    }

    #[DataProvider('donneesInvalides')]
    public function test_donnee_invalide(array $data, string $field): void
    {
        $this->fauxServices();

        $this->commeAdmin()->putJson('/api/admin/home', $data)->assertStatus(422)->assertJsonValidationErrors($field);
        $this->assertNull(HomeSetting::first());
    }

    public function test_retour_a_l_origine(): void
    {
        $this->commeAdmin()->putJson('/api/admin/home', ['brands_visible' => false])->assertOk();

        $this->commeAdmin()->deleteJson('/api/admin/home')->assertOk()->assertJsonPath('home.brands_visible', true);
        $this->assertNull(HomeSetting::first());
    }

    #[DataProvider('routesAdmin')]
    public function test_refus_aux_non_admins(string $method, string $url): void
    {
        $this->commeRole('client')->json($method, $url)->assertForbidden();
    }

    public static function routesAdmin(): array
    {
        return [['PUT', '/api/admin/home'], ['DELETE', '/api/admin/home']];
    }
}
