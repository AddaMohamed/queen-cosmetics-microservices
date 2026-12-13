<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\HeaderSetting;
use App\Models\PromoAnnouncement;
use App\Models\ServiceLink;
use App\Models\Usp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lectures publiques : sans connexion, comme le site actuel. */
class VitrinePubliqueTest extends TestCase
{
    use RefreshDatabase;

    public function test_publicites_vide_puis_la_plus_recente_d_abord(): void
    {
        // Une liste JSON (pas {data: [...]}), comme le projet actuel : l'accueil et /admin/publicites la lisent telle quelle.
        $this->getJson('/api/advertisements')->assertOk()->assertExactJson([]);

        Advertisement::create(['titre' => 'Ancienne', 'reduction' => 0]);
        Advertisement::create(['titre' => 'Récente', 'reduction' => 20, 'image' => 'rouge-1234abcd.png', 'produit_id' => 5, 'produit_nom' => 'Rouge']);

        $this->getJson('/api/advertisements')->assertOk()
            ->assertJsonPath('0.title', 'Récente')
            ->assertJsonPath('0.reduction', 20)
            ->assertJsonPath('0.image_url', 'http://localhost:8000/images/rouge-1234abcd.png')
            ->assertJsonPath('0.product_id', 5)
            ->assertJsonPath('0.product_name', 'Rouge')
            ->assertJsonPath('1.title', 'Ancienne')
            ->assertJsonPath('1.image_url', null)
            ->assertJsonPath('1.product_id', null);
    }

    public function test_barres_seuls_les_elements_actifs_et_la_promo_en_cours(): void
    {
        Usp::create(['texte' => 'Livraison', 'icone' => 'truck', 'ordre_affichage' => 2, 'est_actif' => true]);
        Usp::create(['texte' => 'Paiement', 'ordre_affichage' => 1, 'est_actif' => true]);
        Usp::create(['texte' => 'Caché', 'est_actif' => false]);
        PromoAnnouncement::create(['texte' => 'Expirée', 'couleur_fond' => '#000000', 'couleur_texte' => '#ffffff', 'est_actif' => true, 'date_fin' => now()->subDay()]);
        PromoAnnouncement::create(['texte' => 'Future', 'couleur_fond' => '#000000', 'couleur_texte' => '#ffffff', 'est_actif' => true, 'date_debut' => now()->addDay()]);
        PromoAnnouncement::create(['texte' => 'Inactive', 'couleur_fond' => '#000000', 'couleur_texte' => '#ffffff', 'est_actif' => false]);
        PromoAnnouncement::create(['texte' => 'En cours', 'couleur_fond' => '#111111', 'couleur_texte' => '#eeeeee', 'est_actif' => true, 'date_debut' => now()->subDay(), 'date_fin' => now()->addDay()]);

        $r = $this->getJson('/api/top-bars')->assertOk();
        $this->assertSame(['Paiement', 'Livraison'], array_column($r->json('usps'), 'text'));
        $r->assertJsonPath('usps.1.icon', 'truck');
        $r->assertJsonPath('promo.text', 'En cours');
        $r->assertJsonPath('promo.background', '#111111');
        $r->assertJsonPath('brand', ['name' => 'QUEEN-Cosmetics', 'background' => '#000000', 'color' => '#D4AF37', 'active' => true]);
    }

    public function test_barres_sans_marque_ni_promo(): void
    {
        HeaderSetting::query()->update(['est_actif' => false]);

        $this->getJson('/api/top-bars')->assertOk()->assertExactJson(['usps' => [], 'promo' => null, 'brand' => null]);
    }

    public function test_liens_service(): void
    {
        $this->getJson('/api/service-links')->assertOk()
            ->assertExactJson(['whatsapp' => null, 'facebook' => null, 'instagram' => null, 'twitter' => null, 'gmail' => null]);

        ServiceLink::query()->update(['whatsapp' => 'https://wa.me/212612345678', 'gmail' => 'queen@example.com']);

        $this->getJson('/api/service-links')->assertOk()
            ->assertJsonPath('whatsapp', 'https://wa.me/212612345678')
            ->assertJsonPath('gmail', 'queen@example.com')
            ->assertJsonPath('facebook', null);
    }

    public function test_apparence_d_origine(): void
    {
        $this->getJson('/api/theme')->assertOk()
            ->assertJsonPath('nav_bg', '#ffffff')
            ->assertJsonPath('page_bg', '#f9f3f2')
            ->assertJsonPath('accent', '#735a65')
            ->assertJsonPath('font_heading', 'lora')
            ->assertJsonPath('card_radius', 6)
            ->assertJsonPath('card_border', true)
            ->assertJsonPath('price_color', null)
            ->assertJsonPath('logo_url', null)
            ->assertJsonMissing(['logo' => null]);
    }
}
