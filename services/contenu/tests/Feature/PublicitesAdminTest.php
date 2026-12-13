<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** /api/admin/advertisements : succès, refus de rôle, données invalides (règle 11). */
class PublicitesAdminTest extends TestCase
{
    use RefreshDatabase;

    private const PRODUIT = ['id' => 5, 'nom' => 'Rouge à lèvres', 'supprime' => false];

    private function donnees(array $plus = []): array
    {
        return ['titre' => 'Soldes', 'reduction' => 20] + $plus;
    }

    // ---------- création ----------

    public function test_creation_avec_image_et_produit(): void
    {
        $this->fauxServices([self::PRODUIT]);

        $this->commeAdmin()->post('/api/admin/advertisements', $this->donnees([
            'produit_id' => 5, 'image' => $this->fichier('a.png', $this->png()),
        ]))->assertCreated()
            ->assertJsonPath('message', "Publicité « Soldes » ajoutée : elle défile déjà sur l'accueil.")
            ->assertJsonPath('advertisement.title', 'Soldes')
            ->assertJsonPath('advertisement.reduction', 20)
            ->assertJsonPath('advertisement.product_id', 5)
            ->assertJsonPath('advertisement.product_name', 'Rouge à lèvres')
            ->assertJsonPath('advertisement.image_url', 'http://localhost:8000/images/image-00000001.png');

        $this->assertDatabaseHas('publicites', ['titre' => 'Soldes', 'produit_id' => 5, 'produit_nom' => 'Rouge à lèvres', 'image' => 'image-00000001.png']);
        $this->assertSame([['POST', '/internal/medias']], $this->appelsMedias());
    }

    public function test_creation_sans_image_ni_produit(): void
    {
        $this->fauxServices();

        $this->commeAdmin()->post('/api/admin/advertisements', ['titre' => '  Nouveautés  '])
            ->assertCreated()
            ->assertJsonPath('advertisement.title', 'Nouveautés')
            ->assertJsonPath('advertisement.reduction', 0)
            ->assertJsonPath('advertisement.image_url', null);

        $this->assertSame([], $this->appelsMedias());
    }

    public function test_creation_sans_connexion(): void
    {
        $this->postJson('/api/admin/advertisements', $this->donnees())
            ->assertUnauthorized()->assertJsonPath('message', 'Veuillez vous connecter pour continuer.');
        $this->assertDatabaseCount('publicites', 0);
    }

    public function test_creation_refusee_aux_autres_roles(): void
    {
        foreach (['client', 'responsable_produits', 'responsable_commandes'] as $role) {
            $this->commeRole($role)->postJson('/api/admin/advertisements', $this->donnees())->assertForbidden();
        }
        $this->assertDatabaseCount('publicites', 0);
    }

    public static function donneesInvalides(): array
    {
        return [
            'titre vide' => [['titre' => ''], 'titre', 'Le titre est obligatoire (100 caractères max).'],
            'titre trop long' => [['titre' => str_repeat('a', 101)], 'titre', 'Le titre est obligatoire (100 caractères max).'],
            'réduction 91' => [['reduction' => 91], 'reduction', 'La réduction doit être un entier entre 0 et 90 (0 = pas de badge).'],
            'réduction négative' => [['reduction' => -1], 'reduction', 'La réduction doit être un entier entre 0 et 90 (0 = pas de badge).'],
            'réduction texte' => [['reduction' => 'beaucoup'], 'reduction', 'La réduction doit être un entier entre 0 et 90 (0 = pas de badge).'],
            'produit inconnu' => [['produit_id' => 999], 'produit_id', 'Produit introuvable.'],
            'produit en corbeille' => [['produit_id' => 6], 'produit_id', 'Produit introuvable.'],
            'produit sans réduction' => [['produit_id' => 5, 'reduction' => 0], 'reduction', 'Pour lier un produit, indiquez une réduction supérieure à 0.'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('donneesInvalides')]
    public function test_creation_donnees_invalides(array $champs, string $erreur, string $message): void
    {
        $this->fauxServices([self::PRODUIT, ['id' => 6, 'nom' => 'Corbeille', 'supprime' => true]]);

        $this->commeAdmin()->postJson('/api/admin/advertisements', $champs + $this->donnees())
            ->assertUnprocessable()->assertJsonPath("errors.$erreur.0", $message);

        $this->assertDatabaseCount('publicites', 0);
        $this->assertSame([], $this->appelsMedias());
    }

    public static function imagesInvalides(): array
    {
        return [
            'svg' => ['logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>', "Format d'image non accepté (JPG, PNG, WEBP ou GIF)."],
            'php renommé' => ['photo.jpg', '<?php echo 1;', "Format d'image non accepté (JPG, PNG, WEBP ou GIF)."],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('imagesInvalides')]
    public function test_creation_image_refusee(string $nom, string $contenu, string $message): void
    {
        $this->fauxServices();

        $this->commeAdmin()->post('/api/admin/advertisements', $this->donnees(['image' => $this->fichier($nom, $contenu)]))
            ->assertUnprocessable()->assertJsonPath('errors.image.0', $message);

        $this->assertSame([], $this->appelsMedias());
    }

    public function test_creation_image_trop_lourde_ou_trop_grande(): void
    {
        $this->fauxServices();

        $this->commeAdmin()->post('/api/admin/advertisements', $this->donnees(['image' => $this->fichier('g.png', $this->png().str_repeat("\0", 3 * 1024 * 1024))]))
            ->assertUnprocessable()->assertJsonPath('errors.image.0', "L'image ne doit pas dépasser 3 Mo.");

        $this->commeAdmin()->post('/api/admin/advertisements', $this->donnees(['image' => $this->fichier('l.png', $this->png(6001, 10))]))
            ->assertUnprocessable()->assertJsonPath('errors.image.0', 'Image invalide ou trop grande (6000 px maximum).');

        $this->assertSame([], $this->appelsMedias());
    }

    public function test_creation_catalogue_indisponible(): void
    {
        $this->fauxServices(cataloguePanne: true);

        $this->commeAdmin()->postJson('/api/admin/advertisements', $this->donnees(['produit_id' => 5]))
            ->assertStatus(503)->assertJsonPath('message', 'Catalogue indisponible. Réessayez dans un instant.');
        $this->assertDatabaseCount('publicites', 0);
    }

    public function test_creation_medias_indisponible_ne_cree_rien(): void
    {
        $this->fauxServices(medias: 'panne');

        $this->commeAdmin()->post('/api/admin/advertisements', $this->donnees(['image' => $this->fichier('a.png', $this->png())]))
            ->assertStatus(503)->assertJsonPath('message', 'Service des images indisponible.');
        $this->assertDatabaseCount('publicites', 0);
    }

    public function test_appels_internes_avec_le_jeton_et_un_delai_de_3_secondes(): void
    {
        $this->fauxServices([self::PRODUIT]);

        $this->commeAdmin()->post('/api/admin/advertisements', $this->donnees(['produit_id' => 5, 'image' => $this->fichier('a.png', $this->png())]))->assertCreated();

        Http::assertSent(fn ($req) => str_contains($req->url(), 'catalogue:8004/internal/products?ids=5')
            && $req->hasHeader('X-Service-Token', config('services.interne.token')));
        Http::assertSent(fn ($req) => str_contains($req->url(), 'medias:8009/internal/medias')
            && $req->hasHeader('X-Service-Token', config('services.interne.token')));
    }

    public function test_creation_limitee_a_30_envois_par_minute(): void
    {
        $this->fauxServices();

        for ($i = 0; $i < 30; $i++) {
            $this->commeAdmin()->postJson('/api/admin/advertisements', ['titre' => ''])->assertUnprocessable();
        }
        $this->commeAdmin()->postJson('/api/admin/advertisements', ['titre' => ''])->assertStatus(429);
    }

    // ---------- modification ----------

    public function test_modification_remplace_l_image_et_supprime_l_ancienne(): void
    {
        $this->fauxServices([self::PRODUIT]);
        $ad = Advertisement::create(['titre' => 'Avant', 'reduction' => 10, 'image' => 'avant-1234abcd.png']);

        $this->commeAdmin()->post("/api/admin/advertisements/{$ad->id}", $this->donnees(['produit_id' => 5, 'image' => $this->fichier('n.png', $this->png())]))
            ->assertOk()
            ->assertJsonPath('message', 'Publicité « Soldes » mise à jour.')
            ->assertJsonPath('advertisement.product_name', 'Rouge à lèvres')
            ->assertJsonPath('advertisement.image_url', 'http://localhost:8000/images/image-00000001.png');

        $this->assertDatabaseHas('publicites', ['id' => $ad->id, 'titre' => 'Soldes', 'image' => 'image-00000001.png']);
        $this->assertSame([['POST', '/internal/medias'], ['DELETE', '/internal/medias/avant-1234abcd.png']], $this->appelsMedias());
    }

    public function test_modification_sans_image_garde_l_image_et_retire_le_produit(): void
    {
        $this->fauxServices();
        $ad = Advertisement::create(['titre' => 'Avant', 'reduction' => 10, 'image' => 'avant-1234abcd.png', 'produit_id' => 5, 'produit_nom' => 'Rouge']);

        $this->commeAdmin()->post("/api/admin/advertisements/{$ad->id}", $this->donnees())->assertOk();

        $this->assertDatabaseHas('publicites', ['id' => $ad->id, 'image' => 'avant-1234abcd.png', 'produit_id' => null, 'produit_nom' => null]);
        $this->assertSame([], $this->appelsMedias());
    }

    public function test_modification_refus_et_introuvable(): void
    {
        $this->fauxServices();
        $ad = Advertisement::create(['titre' => 'Avant', 'reduction' => 10]);

        // (les en-têtes d'un commeRole() restent actifs pour tout le test : l'appel sans connexion passe en premier)
        $this->postJson("/api/admin/advertisements/{$ad->id}", $this->donnees())->assertUnauthorized();
        $this->commeRole('client')->postJson("/api/admin/advertisements/{$ad->id}", $this->donnees())->assertForbidden();
        $this->commeAdmin()->postJson('/api/admin/advertisements/999', $this->donnees())->assertNotFound()->assertJsonPath('message', 'Élément introuvable.');
        $this->commeAdmin()->postJson("/api/admin/advertisements/{$ad->id}", ['titre' => ''])->assertUnprocessable();
        $this->assertDatabaseHas('publicites', ['id' => $ad->id, 'titre' => 'Avant']);
    }

    // ---------- suppression ----------

    public function test_suppression_supprime_aussi_l_image(): void
    {
        $this->fauxServices();
        $ad = Advertisement::create(['titre' => 'Soldes', 'reduction' => 10, 'image' => 'soldes-1234abcd.png']);

        $this->commeAdmin()->deleteJson("/api/admin/advertisements/{$ad->id}")
            ->assertOk()->assertJsonPath('message', 'Publicité « Soldes » supprimée.');

        $this->assertDatabaseCount('publicites', 0);
        $this->assertSame([['DELETE', '/internal/medias/soldes-1234abcd.png']], $this->appelsMedias());
    }

    public function test_suppression_reussit_meme_si_medias_est_en_panne(): void
    {
        $this->fauxServices(medias: 'panne');
        $ad = Advertisement::create(['titre' => 'Soldes', 'reduction' => 10, 'image' => 'soldes-1234abcd.png']);

        $this->commeAdmin()->deleteJson("/api/admin/advertisements/{$ad->id}")->assertOk();
        $this->assertDatabaseCount('publicites', 0);
    }

    public function test_suppression_refus_et_introuvable(): void
    {
        $this->fauxServices();
        $ad = Advertisement::create(['titre' => 'Soldes', 'reduction' => 10]);

        $this->deleteJson("/api/admin/advertisements/{$ad->id}")->assertUnauthorized();   // sans en-têtes : en premier
        $this->commeRole('responsable_produits')->deleteJson("/api/admin/advertisements/{$ad->id}")->assertForbidden();
        $this->commeAdmin()->deleteJson('/api/admin/advertisements/999')->assertNotFound();
        $this->assertDatabaseCount('publicites', 1);
    }
}
