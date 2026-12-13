<?php

namespace Tests\Feature;

use App\Models\PromoAnnouncement;
use App\Models\Usp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Barres du haut et liens Service (admin) : succès, refus de rôle, données invalides. */
class BarresAdminTest extends TestCase
{
    use RefreshDatabase;

    // ---------- lecture admin ----------

    public function test_lecture_admin_donne_tout_meme_les_inactifs(): void
    {
        Usp::create(['texte' => 'Inactif', 'est_actif' => false]);
        PromoAnnouncement::create(['texte' => 'Inactive', 'couleur_fond' => '#000000', 'couleur_texte' => '#ffffff', 'est_actif' => false]);

        $this->commeAdmin()->getJson('/api/admin/top-bars')->assertOk()
            ->assertJsonPath('usps.0.text', 'Inactif')
            ->assertJsonPath('usps.0.active', false)
            ->assertJsonPath('promos.0.text', 'Inactive')
            ->assertJsonPath('header.name', 'QUEEN-Cosmetics');
    }

    public static function routesAdmin(): array
    {
        return [
            ['GET', '/api/admin/top-bars'], ['POST', '/api/admin/usps'], ['PUT', '/api/admin/usps/1'], ['DELETE', '/api/admin/usps/1'],
            ['POST', '/api/admin/promos'], ['PUT', '/api/admin/promos/1'], ['DELETE', '/api/admin/promos/1'],
            ['PUT', '/api/admin/header'], ['PUT', '/api/admin/service-links'],
        ];
    }

    #[DataProvider('routesAdmin')]
    public function test_refus_sans_connexion_et_pour_les_autres_roles(string $methode, string $url): void
    {
        $this->json($methode, $url, [])->assertUnauthorized();
        foreach (['client', 'responsable_produits', 'responsable_commandes'] as $role) {
            $this->commeRole($role)->json($methode, $url, [])->assertForbidden();
        }
    }

    // ---------- avantages (usps) ----------

    public function test_avantage_creation_modification_suppression(): void
    {
        $id = $this->commeAdmin()->postJson('/api/admin/usps', ['icone' => 'truck', 'texte' => 'Livraison 48 h', 'lien' => '/products', 'ordre_affichage' => 3, 'est_actif' => true])
            ->assertCreated()
            ->assertJsonPath('message', 'Avantage « Livraison 48 h » ajouté.')
            ->assertJsonPath('usp.icon', 'truck')
            ->assertJsonPath('usp.order', 3)
            ->json('usp.id');

        $this->commeAdmin()->putJson("/api/admin/usps/$id", ['texte' => 'Livraison 24 h', 'est_actif' => false])
            ->assertOk()->assertJsonPath('message', 'Avantage « Livraison 24 h » mis à jour.')->assertJsonPath('usp.active', false);
        $this->assertDatabaseHas('usps', ['id' => $id, 'texte' => 'Livraison 24 h', 'ordre_affichage' => 0, 'est_actif' => false]);

        $this->commeAdmin()->deleteJson("/api/admin/usps/$id")->assertOk()->assertJsonPath('message', 'Avantage « Livraison 24 h » supprimé.');
        $this->assertDatabaseCount('usps', 0);
        $this->commeAdmin()->deleteJson("/api/admin/usps/$id")->assertNotFound()->assertJsonPath('message', 'Élément introuvable.');
    }

    public static function avantagesInvalides(): array
    {
        $ok = ['texte' => 'Texte', 'est_actif' => true];

        return [
            'texte vide' => [['texte' => ''] + $ok, 'texte', 'Le texte est obligatoire (255 caractères max).'],
            'texte trop long' => [['texte' => str_repeat('a', 256)] + $ok, 'texte', 'Le texte est obligatoire (255 caractères max).'],
            'icône inconnue' => [['icone' => 'rocket'] + $ok, 'icone', 'Icône inconnue.'],
            'lien javascript' => [['lien' => 'javascript:alert(1)'] + $ok, 'lien', 'Lien invalide : commencez par / (page du site) ou https://.'],
            'lien autre domaine //' => [['lien' => '//evil.test'] + $ok, 'lien', 'Lien invalide : commencez par / (page du site) ou https://.'],
            'lien autre domaine /\\' => [['lien' => '/\\evil.test'] + $ok, 'lien', 'Lien invalide : commencez par / (page du site) ou https://.'],
            'ordre 1000' => [['ordre_affichage' => 1000] + $ok, 'ordre_affichage', "L'ordre doit être un entier entre 0 et 999."],
            'actif manquant' => [['texte' => 'Texte'], 'est_actif', null],
        ];
    }

    #[DataProvider('avantagesInvalides')]
    public function test_avantage_donnees_invalides(array $champs, string $erreur, ?string $message): void
    {
        $r = $this->commeAdmin()->postJson('/api/admin/usps', $champs)->assertUnprocessable();
        $message ? $r->assertJsonPath("errors.$erreur.0", $message) : $r->assertJsonValidationErrors($erreur);
        $this->assertDatabaseCount('usps', 0);
    }

    public function test_avantage_modification_invalide_ou_introuvable(): void
    {
        $usp = Usp::create(['texte' => 'Garde', 'est_actif' => true]);

        $this->commeAdmin()->putJson("/api/admin/usps/{$usp->id}", ['texte' => '', 'est_actif' => true])->assertUnprocessable();
        $this->commeAdmin()->putJson('/api/admin/usps/999', ['texte' => 'x', 'est_actif' => true])->assertNotFound();
        $this->assertDatabaseHas('usps', ['id' => $usp->id, 'texte' => 'Garde']);
    }

    // ---------- annonces promo ----------

    private function promo(array $plus = []): array
    {
        return ['texte' => '-20 % ce week-end', 'couleur_fond' => '#725A65', 'couleur_texte' => '#FFFFFF', 'est_actif' => true] + $plus;
    }

    public function test_promo_creation_modification_suppression(): void
    {
        $id = $this->commeAdmin()->postJson('/api/admin/promos', $this->promo(['date_debut' => '2026-12-01T00:00:00Z', 'date_fin' => '2026-12-31T23:59:00Z']))
            ->assertCreated()->assertJsonPath('message', 'Annonce promo ajoutée.')
            ->assertJsonPath('promo.text', '-20 % ce week-end')
            ->assertJsonPath('promo.starts_at', '2026-12-01T00:00:00+00:00')
            ->json('promo.id');

        $this->commeAdmin()->putJson("/api/admin/promos/$id", $this->promo(['texte' => 'Nouveau']))
            ->assertOk()->assertJsonPath('message', 'Annonce promo mise à jour.')->assertJsonPath('promo.starts_at', null);

        $this->commeAdmin()->deleteJson("/api/admin/promos/$id")->assertOk()->assertJsonPath('message', 'Annonce promo supprimée.');
        $this->assertDatabaseCount('annonces_promo', 0);
        $this->commeAdmin()->deleteJson("/api/admin/promos/$id")->assertNotFound();
    }

    public static function promosInvalides(): array
    {
        return [
            'texte vide' => [['texte' => ''], 'texte', 'Le texte est obligatoire (255 caractères max).'],
            'couleur sans #' => [['couleur_fond' => 'red'], 'couleur_fond', 'Couleur invalide (exemple : #725A65).'],
            'couleur 3 chiffres' => [['couleur_texte' => '#fff'], 'couleur_texte', 'Couleur invalide (exemple : #725A65).'],
            'date invalide' => [['date_debut' => 'demain'], 'date_debut', 'Date de début invalide.'],
            'fin avant début' => [['date_debut' => '2026-12-10T00:00:00Z', 'date_fin' => '2026-12-01T00:00:00Z'], 'date_fin', 'La date de fin doit être après la date de début.'],
            'fin = début' => [['date_debut' => '2026-12-10T00:00:00Z', 'date_fin' => '2026-12-10T00:00:00Z'], 'date_fin', 'La date de fin doit être après la date de début.'],
            'lien invalide' => [['lien' => 'ftp://x'], 'lien', 'Lien invalide : commencez par / (page du site) ou https://.'],
        ];
    }

    #[DataProvider('promosInvalides')]
    public function test_promo_donnees_invalides(array $champs, string $erreur, string $message): void
    {
        $this->commeAdmin()->postJson('/api/admin/promos', $champs + $this->promo())
            ->assertUnprocessable()->assertJsonPath("errors.$erreur.0", $message);
        $this->assertDatabaseCount('annonces_promo', 0);
    }

    // ---------- marque ----------

    public function test_marque_modification(): void
    {
        $this->commeAdmin()->putJson('/api/admin/header', ['nom_marque' => 'QUEEN', 'couleur_fond' => '#111111', 'couleur_texte' => '#D4AF37', 'est_actif' => false])
            ->assertOk()->assertJsonPath('message', 'Barre de marque mise à jour.')
            ->assertJsonPath('header', ['name' => 'QUEEN', 'background' => '#111111', 'color' => '#D4AF37', 'active' => false]);

        $this->assertDatabaseCount('parametres_header', 1);
    }

    public function test_marque_donnees_invalides(): void
    {
        $this->commeAdmin()->putJson('/api/admin/header', ['nom_marque' => '', 'couleur_fond' => 'noir', 'couleur_texte' => '#D4AF37'])
            ->assertUnprocessable()->assertJsonValidationErrors(['nom_marque', 'couleur_fond', 'est_actif']);
        $this->assertDatabaseHas('parametres_header', ['nom_marque' => 'QUEEN-Cosmetics']);
    }

    // ---------- liens service ----------

    public function test_liens_service_modification(): void
    {
        $this->commeAdmin()->putJson('/api/admin/service-links', ['whatsapp' => 'https://wa.me/212612345678', 'facebook' => null, 'gmail' => 'queen@example.com'])
            ->assertOk()->assertJsonPath('message', 'Liens Service mis à jour.')
            ->assertJsonPath('links.whatsapp', 'https://wa.me/212612345678')
            ->assertJsonPath('links.gmail', 'queen@example.com');

        $this->getJson('/api/service-links')->assertJsonPath('whatsapp', 'https://wa.me/212612345678');
    }

    public static function liensInvalides(): array
    {
        return [
            'whatsapp sans https' => [['whatsapp' => 'wa.me/2126'], 'whatsapp', 'Lien WhatsApp invalide (exemple : https://wa.me/212612345678).'],
            'facebook javascript' => [['facebook' => 'javascript:alert(1)'], 'facebook', 'Lien Facebook invalide : commencez par https://.'],
            'instagram ftp' => [['instagram' => 'ftp://x.test'], 'instagram', 'Lien Instagram invalide : commencez par https://.'],
            'twitter texte' => [['twitter' => 'moi'], 'twitter', 'Lien X invalide : commencez par https://.'],
            'gmail invalide' => [['gmail' => 'pas-un-mail'], 'gmail', 'Adresse e-mail invalide.'],
        ];
    }

    #[DataProvider('liensInvalides')]
    public function test_liens_service_invalides(array $champs, string $erreur, string $message): void
    {
        $this->commeAdmin()->putJson('/api/admin/service-links', $champs)
            ->assertUnprocessable()->assertJsonPath("errors.$erreur.0", $message);
    }
}
