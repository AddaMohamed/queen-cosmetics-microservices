<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** GET /images/{fichier} (public, via la Gateway) et /health. */
class ImagesTest extends TestCase
{
    private function envoyer(string $nom = 'rouge'): string
    {
        return $this->commeService()
            ->post('/internal/medias', ['fichier' => $this->fichier('a.png', $this->png()), 'nom' => $nom])
            ->json('fichier');
    }

    public function test_affichage_public(): void
    {
        $fichier = $this->envoyer();

        $reponse = $this->get('/images/'.$fichier)->assertOk();

        $reponse->assertHeader('Content-Type', 'image/png');
        $reponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $reponse->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");
        $this->assertStringContainsString('immutable', $reponse->headers->get('Cache-Control'));
        $this->assertSame($this->png(), $reponse->streamedContent());
    }

    public function test_affichage_inconnu(): void
    {
        $this->getJson('/images/inconnu-1234abcd.png')->assertNotFound()->assertExactJson(['message' => 'Élément introuvable.']);
    }

    public static function chemins(): array
    {
        return [
            'traversée' => ['..%2F..%2F.env'],
            'php' => ['shell-1234abcd.php'],
            'svg' => ['logo-1234abcd.svg'],
            'sous-dossier' => ['a%2Fb-1234abcd.png'],
        ];
    }

    #[DataProvider('chemins')]
    public function test_affichage_chemin_interdit(string $chemin): void
    {
        // Même si le fichier existe à cet endroit, seuls les noms produits par ce service sont servis.
        mkdir($this->dossier, 0775, true);
        file_put_contents($this->dossier.'/shell-1234abcd.php', '<?php echo 1;');
        file_put_contents($this->dossier.'/logo-1234abcd.svg', '<svg/>');

        $this->get('/images/'.$chemin)->assertNotFound();
    }

    public function test_health(): void
    {
        $this->getJson('/health')->assertOk()->assertExactJson(['status' => 'ok', 'service' => 'medias', 'disque' => 'ok']);
    }

    public function test_health_degrade_si_le_dossier_est_inutilisable(): void
    {
        // Un FICHIER à la place du dossier : impossible d'y écrire des images.
        $faux = sys_get_temp_dir().'/medias-fichier-'.bin2hex(random_bytes(4));
        file_put_contents($faux, 'x');
        config(['medias.dossier' => $faux.'/images']);

        $this->getJson('/health')->assertStatus(503)->assertJson(['status' => 'degrade', 'disque' => 'indisponible']);
        @unlink($faux);
    }
}
