<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;

abstract class TestCase extends BaseTestCase
{
    protected string $dossier;

    protected function setUp(): void
    {
        parent::setUp();

        // Dossier d'images jetable pour chaque test.
        $this->dossier = sys_get_temp_dir().DIRECTORY_SEPARATOR.'medias-test-'.bin2hex(random_bytes(4));
        config(['medias.dossier' => $this->dossier]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dossier.DIRECTORY_SEPARATOR.'*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->dossier);

        parent::tearDown();
    }

    /** En-tête d'un appel venant d'un autre service. */
    protected function commeService(): static
    {
        return $this->withHeaders(['X-Service-Token' => config('services.interne.token'), 'Accept' => 'application/json']);
    }

    /**
     * Vrai fichier sur disque : son type est lu dans son CONTENU (comme en production),
     * pas déduit de l'extension (ce que ferait UploadedFile::fake()).
     */
    protected function fichier(string $nom, string $contenu): UploadedFile
    {
        $chemin = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($chemin, $contenu);

        return new UploadedFile($chemin, $nom, null, null, true);
    }

    protected function png(int $largeur = 1, int $hauteur = 1): string
    {
        if ($largeur === 1 && $hauteur === 1) {
            return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        }

        // En-tête PNG avec des dimensions choisies (seul IHDR est lu pour mesurer l'image).
        $ihdr = pack('NNCCCCC', $largeur, $hauteur, 8, 2, 0, 0, 0);
        $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n".$chunk('IHDR', $ihdr).$chunk('IEND', '');
    }

    protected function gif(): string
    {
        return base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
    }

    protected function webp(): string
    {
        return base64_decode('UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==');
    }

    protected function jpeg(): string
    {
        return base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
    }

    /** Fichiers actuellement enregistrés. */
    protected function enregistres(): array
    {
        return array_map('basename', glob($this->dossier.DIRECTORY_SEPARATOR.'*') ?: []);
    }
}
