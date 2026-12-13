<?php

namespace Tests\Feature;

use App\Models\ThemeSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** /api/admin/theme et /api/admin/theme/logo : succès, refus de rôle, données invalides. */
class ApparenceAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_modification_partielle_garde_les_autres_valeurs(): void
    {
        $this->commeAdmin()->putJson('/api/admin/theme', ['accent' => '#112233', 'card_radius' => '16', 'card_border' => '0', 'button_style' => 'pill', 'price_color' => null])
            ->assertOk()->assertJsonPath('message', 'Apparence enregistrée.')
            ->assertJsonPath('theme.accent', '#112233')
            ->assertJsonPath('theme.card_radius', 16)
            ->assertJsonPath('theme.card_border', false)
            ->assertJsonPath('theme.button_style', 'pill')
            ->assertJsonPath('theme.page_bg', '#f9f3f2');

        $this->getJson('/api/theme')->assertJsonPath('accent', '#112233')->assertJsonPath('card_radius', 16);
        $this->commeAdmin()->putJson('/api/admin/theme', ['nav_bg' => '#abcdef'])->assertJsonPath('theme.accent', '#112233');
    }

    public function test_retour_a_l_apparence_d_origine(): void
    {
        $this->fauxServices();
        $this->commeAdmin()->putJson('/api/admin/theme', ['accent' => '#112233'])->assertOk();
        ThemeSetting::first()->update(['valeurs' => ['accent' => '#112233', 'logo' => 'logo-1234abcd.png']]);

        $this->commeAdmin()->deleteJson('/api/admin/theme')
            ->assertOk()->assertJsonPath('message', "Apparence d'origine rétablie.")
            ->assertJsonPath('theme.accent', '#735a65')->assertJsonPath('theme.logo_url', null);

        $this->assertSame([['DELETE', '/internal/medias/logo-1234abcd.png']], $this->appelsMedias());
        // Le service continue de fonctionner après la remise à zéro
        $this->commeAdmin()->putJson('/api/admin/theme', ['accent' => '#445566'])->assertOk()->assertJsonPath('theme.accent', '#445566');
    }

    public static function themesInvalides(): array
    {
        return [
            'couleur sans #' => [['accent' => 'violet'], 'accent', 'Couleur invalide : utilisez le format #RRGGBB.'],
            'couleur 3 chiffres' => [['nav_bg' => '#fff'], 'nav_bg', 'Couleur invalide : utilisez le format #RRGGBB.'],
            'injection css' => [['page_bg' => '#fff;}body{display:none'], 'page_bg', 'Couleur invalide : utilisez le format #RRGGBB.'],
            'prix invalide' => [['price_color' => 'rouge'], 'price_color', 'Couleur invalide : utilisez le format #RRGGBB.'],
            'police inconnue' => [['font_body' => 'comic-sans'], 'font_body', 'Choix invalide.'],
            'style de bouton' => [['button_style' => 'triangle'], 'button_style', 'Choix invalide.'],
            'largeur' => [['site_width' => 'enorme'], 'site_width', 'Choix invalide.'],
            'ombre' => [['card_shadow' => 'xxl'], 'card_shadow', 'Choix invalide.'],
            'rayon 25' => [['card_radius' => 25], 'card_radius', 'Valeur hors limites.'],
            'bordure texte' => [['card_border' => 'peut-être'], 'card_border', 'Valeur invalide.'],
        ];
    }

    #[DataProvider('themesInvalides')]
    public function test_modification_donnees_invalides(array $champs, string $erreur, string $message): void
    {
        $this->commeAdmin()->putJson('/api/admin/theme', $champs)->assertUnprocessable()->assertJsonPath("errors.$erreur.0", $message);
        $this->getJson('/api/theme')->assertJsonPath('accent', '#735a65');
    }

    public static function routesAdmin(): array
    {
        return [['PUT', '/api/admin/theme'], ['DELETE', '/api/admin/theme'], ['POST', '/api/admin/theme/logo'], ['DELETE', '/api/admin/theme/logo']];
    }

    #[DataProvider('routesAdmin')]
    public function test_refus_sans_connexion_et_pour_les_autres_roles(string $methode, string $url): void
    {
        $this->json($methode, $url, [])->assertUnauthorized();
        foreach (['client', 'responsable_produits', 'responsable_commandes'] as $role) {
            $this->commeRole($role)->json($methode, $url, [])->assertForbidden();
        }
    }

    // ---------- logo ----------

    public function test_logo_envoi_puis_remplacement_puis_retrait(): void
    {
        $this->fauxServices();

        $this->commeAdmin()->post('/api/admin/theme/logo', ['logo' => $this->fichier('logo.png', $this->png())])
            ->assertOk()->assertJsonPath('message', 'Logo enregistré.')
            ->assertJsonPath('theme.logo_url', 'http://localhost:8000/images/image-00000001.png');
        $this->getJson('/api/theme')->assertJsonPath('logo_url', 'http://localhost:8000/images/image-00000001.png');

        $this->commeAdmin()->post('/api/admin/theme/logo', ['logo' => $this->fichier('logo2.png', $this->png())])
            ->assertOk()->assertJsonPath('theme.logo_url', 'http://localhost:8000/images/image-00000002.png');

        $this->commeAdmin()->deleteJson('/api/admin/theme/logo')
            ->assertOk()->assertJsonPath('message', "Logo d'origine rétabli.")->assertJsonPath('theme.logo_url', null);

        $this->assertSame([
            ['POST', '/internal/medias'],
            ['POST', '/internal/medias'], ['DELETE', '/internal/medias/image-00000001.png'],
            ['DELETE', '/internal/medias/image-00000002.png'],
        ], $this->appelsMedias());
    }

    public static function logosInvalides(): array
    {
        return [
            'gif (accepté par medias, pas pour le logo)' => ['logo.gif', 'gif'],
            'svg' => ['logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'],
            'php renommé' => ['logo.png', '<?php echo 1;'],
            '2 Mo dépassés' => ['logo.png', 'gros'],
            '4001 px' => ['logo.png', 'large'],
        ];
    }

    #[DataProvider('logosInvalides')]
    public function test_logo_refuse_avant_tout_envoi(string $nom, string $type): void
    {
        $this->fauxServices();
        $contenu = match ($type) {
            'gif' => $this->gif(),
            'gros' => $this->png().str_repeat("\0", 2 * 1024 * 1024 + 10),
            'large' => $this->png(4001, 10),
            default => $type,
        };

        $this->commeAdmin()->post('/api/admin/theme/logo', ['logo' => $this->fichier($nom, $contenu)])
            ->assertUnprocessable()->assertJsonPath('errors.logo.0', 'Logo invalide : JPG, PNG ou WEBP, 2 Mo et 4000 px maximum.');

        $this->assertSame([], $this->appelsMedias());
        $this->getJson('/api/theme')->assertJsonPath('logo_url', null);
    }

    public function test_logo_manquant(): void
    {
        $this->commeAdmin()->postJson('/api/admin/theme/logo', [])->assertUnprocessable()->assertJsonValidationErrors('logo');
    }

    public function test_logo_medias_indisponible_garde_l_ancien(): void
    {
        $this->fauxServices(medias: 'panne');

        $this->commeAdmin()->post('/api/admin/theme/logo', ['logo' => $this->fichier('logo.png', $this->png())])
            ->assertStatus(503)->assertJsonPath('message', 'Service des images indisponible.');
        $this->getJson('/api/theme')->assertJsonPath('logo_url', null);
    }
}
