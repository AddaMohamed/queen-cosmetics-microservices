<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** POST et DELETE /internal/medias : succès, refus (jeton), donnée invalide (règle 11). */
class MediasInterneTest extends TestCase
{
    // ---------- POST /internal/medias ----------

    public static function formatsAcceptes(): array
    {
        return [
            'jpg' => ['jpeg', 'jpg'],
            'png' => ['png', 'png'],
            'webp' => ['webp', 'webp'],
            'gif' => ['gif', 'gif'],
        ];
    }

    #[DataProvider('formatsAcceptes')]
    public function test_envoi_accepte(string $methode, string $extension): void
    {
        $reponse = $this->commeService()
            ->post('/internal/medias', ['fichier' => $this->fichier('photo.'.$extension, $this->$methode()), 'nom' => 'Rouge à lèvres Queen'])
            ->assertCreated()
            ->assertJsonStructure(['fichier', 'url']);

        $fichier = $reponse->json('fichier');
        $this->assertMatchesRegularExpression('/^rouge-a-levres-queen-[0-9a-f]{8}\.'.$extension.'$/', $fichier);
        $this->assertSame('http://localhost:8000/images/'.$fichier, $reponse->json('url'));
        $this->assertSame([$fichier], $this->enregistres());
        $this->assertSame($this->$methode(), file_get_contents($this->dossier.'/'.$fichier));
    }

    public function test_l_extension_envoyee_est_ignoree(): void
    {
        // Un PNG envoyé sous le nom « a.jpg » est enregistré en .png (type réel).
        $fichier = $this->commeService()
            ->post('/internal/medias', ['fichier' => $this->fichier('a.jpg', $this->png()), 'nom' => 'a'])
            ->assertCreated()->json('fichier');

        $this->assertStringEndsWith('.png', $fichier);
    }

    public function test_nom_vide_ou_special_donne_un_nom_sur(): void
    {
        $fichier = $this->commeService()
            ->post('/internal/medias', ['fichier' => $this->fichier('a.png', $this->png()), 'nom' => '../../etc/passwd'])
            ->assertCreated()->json('fichier');

        $this->assertMatchesRegularExpression('/^etcpasswd-[0-9a-f]{8}\.png$/', $fichier);

        $fichier = $this->commeService()
            ->post('/internal/medias', ['fichier' => $this->fichier('a.png', $this->png()), 'nom' => '日本語'])
            ->assertCreated()->json('fichier');

        $this->assertMatchesRegularExpression('/^image-[0-9a-f]{8}\.png$/', $fichier);
    }

    public function test_envoi_sans_jeton_de_service(): void
    {
        $this->post('/internal/medias', ['fichier' => $this->fichier('a.png', $this->png()), 'nom' => 'a'], ['Accept' => 'application/json'])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Jeton de service invalide.']);

        $this->withHeaders(['X-Service-Token' => 'mauvais', 'Accept' => 'application/json'])
            ->post('/internal/medias', ['fichier' => $this->fichier('a.png', $this->png()), 'nom' => 'a'])
            ->assertUnauthorized();

        $this->assertSame([], $this->enregistres());
    }

    public static function fichiersRefuses(): array
    {
        return [
            'svg' => ['logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><script>alert(1)</script></svg>', "Format d'image non accepté (JPG, PNG, WEBP ou GIF)."],
            'svg renommé en png' => ['logo.png', '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"/>', "Format d'image non accepté (JPG, PNG, WEBP ou GIF)."],
            'php' => ['shell.php', '<?php system($_GET["c"]);', "Format d'image non accepté (JPG, PNG, WEBP ou GIF)."],
            'php renommé en jpg' => ['photo.jpg', '<?php system($_GET["c"]);', "Format d'image non accepté (JPG, PNG, WEBP ou GIF)."],
            'html renommé en png' => ['photo.png', '<html><script>alert(1)</script></html>', "Format d'image non accepté (JPG, PNG, WEBP ou GIF)."],
            'texte' => ['notes.txt', 'bonjour', "Format d'image non accepté (JPG, PNG, WEBP ou GIF)."],
            'pdf' => ['doc.pdf', "%PDF-1.4\n%fake", "Format d'image non accepté (JPG, PNG, WEBP ou GIF)."],
        ];
    }

    #[DataProvider('fichiersRefuses')]
    public function test_format_refuse(string $nomFichier, string $contenu, string $message): void
    {
        $this->commeService()
            ->post('/internal/medias', ['fichier' => $this->fichier($nomFichier, $contenu), 'nom' => 'test'])
            ->assertUnprocessable()
            ->assertExactJson(['message' => $message, 'errors' => ['fichier' => [$message]]]);

        $this->assertSame([], $this->enregistres());
    }

    public function test_image_trop_lourde(): void
    {
        // PNG valide suivi de 3 Mo de données : plus de 3 Mo au total.
        $gros = $this->png().str_repeat("\0", 3 * 1024 * 1024);

        $this->commeService()
            ->post('/internal/medias', ['fichier' => $this->fichier('gros.png', $gros), 'nom' => 'gros'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.fichier.0', "L'image ne doit pas dépasser 3 Mo.");

        $this->assertSame([], $this->enregistres());
    }

    public function test_image_trop_grande_en_pixels(): void
    {
        $this->commeService()
            ->post('/internal/medias', ['fichier' => $this->fichier('large.png', $this->png(6001, 10)), 'nom' => 'large'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.fichier.0', 'Image invalide.');

        // La limite est incluse : 6000 x 6000 passe.
        $this->commeService()
            ->post('/internal/medias', ['fichier' => $this->fichier('limite.png', $this->png(6000, 6000)), 'nom' => 'limite'])
            ->assertCreated();
    }

    public function test_champs_manquants(): void
    {
        $this->commeService()
            ->post('/internal/medias', ['nom' => 'sans fichier'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.fichier.0', "Aucune image n'a été envoyée.");

        $this->commeService()
            ->post('/internal/medias', ['fichier' => $this->fichier('a.png', $this->png())])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nom.0', "Le nom de l'image est obligatoire.");

        $this->commeService()
            ->post('/internal/medias', ['fichier' => 'pas-un-fichier', 'nom' => 'a'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('fichier');

        $this->assertSame([], $this->enregistres());
    }

    // ---------- DELETE /internal/medias/{fichier} ----------

    public function test_suppression(): void
    {
        $fichier = $this->commeService()
            ->post('/internal/medias', ['fichier' => $this->fichier('a.png', $this->png()), 'nom' => 'a'])
            ->json('fichier');

        $this->commeService()->delete('/internal/medias/'.$fichier)->assertNoContent();
        $this->assertSame([], $this->enregistres());

        // Rappel : même résultat (un service peut réessayer après une panne).
        $this->commeService()->delete('/internal/medias/'.$fichier)->assertNoContent();
    }

    public function test_suppression_sans_jeton_de_service(): void
    {
        // (withHeaders reste actif pour tout le test : on dépose le fichier sans passer par l'API.)
        mkdir($this->dossier, 0775, true);
        file_put_contents($this->dossier.'/a-1234abcd.png', $this->png());

        $this->deleteJson('/internal/medias/a-1234abcd.png')->assertUnauthorized();
        $this->assertSame(['a-1234abcd.png'], $this->enregistres());
    }

    public static function nomsInvalides(): array
    {
        return [
            'traversée' => ['..%2F..%2F.env'],
            'traversée simple' => ['..'],
            'sous-dossier' => ['dossier%2Fa-1234abcd.png'],
            'php' => ['shell-1234abcd.php'],
            'majuscules' => ['Photo-1234abcd.PNG'],
            'sans extension' => ['photo'],
        ];
    }

    #[DataProvider('nomsInvalides')]
    public function test_suppression_nom_invalide(string $nom): void
    {
        // Un fichier qui ne doit pas être touché, même à côté du dossier.
        $hors = dirname($this->dossier).'/medias-hors-dossier.png';
        file_put_contents($hors, 'important');

        $this->commeService()->delete('/internal/medias/'.$nom)->assertNotFound();

        $this->assertFileExists($hors);
        @unlink($hors);
    }
}
