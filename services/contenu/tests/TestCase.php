<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /**
     * Appelé par RefreshDatabase juste AVANT migrate:fresh (qui efface toutes les tables).
     * Refuse de continuer si on n'est pas sur la base de test : la base de dev ne doit jamais être effacée.
     */
    protected function beforeRefreshingDatabase()
    {
        $base = (string) config('database.connections.'.config('database.default').'.database');
        if (! str_ends_with($base, '_test')) {
            throw new \RuntimeException("Tests refusés : la base « $base » n'est pas une base de test (nom en _test).");
        }
    }

    /** En-têtes ajoutés par la Gateway pour un utilisateur connecté. */
    protected function commeRole(string $role = 'client', int $id = 1): static
    {
        return $this->withHeaders(['X-User-Id' => (string) $id, 'X-User-Role' => $role, 'Accept' => 'application/json']);
    }

    protected function commeAdmin(): static
    {
        return $this->commeRole('admin');
    }

    /** En-tête d'un appel venant d'un autre service. */
    protected function commeService(): static
    {
        return $this->withHeaders(['X-Service-Token' => config('services.interne.token')]);
    }

    /**
     * Simule medias et catalogue (aucun vrai appel réseau).
     * $produits : produits connus du catalogue, ex. [['id' => 5, 'nom' => 'Rouge', 'supprime' => false]].
     * $medias   : 'ok' (201/204), 'panne' (pas de réponse) ou 'refus' (422 sur l'envoi).
     */
    protected function fauxServices(array $produits = [], string $medias = 'ok', bool $cataloguePanne = false): void
    {
        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $req) use ($produits, $medias, $cataloguePanne) {
            $url = $req->url();
            if (str_starts_with($url, 'http://catalogue:8004/internal/products')) {
                if ($cataloguePanne) {
                    throw new \Illuminate\Http\Client\ConnectionException('catalogue hors service');
                }
                parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
                $ids = array_map('intval', explode(',', $q['ids'] ?? ''));

                return Http::response(array_values(array_filter($produits, fn ($p) => in_array($p['id'], $ids, true))), 200);
            }
            if (str_starts_with($url, 'http://medias:8009/internal/medias')) {
                if ($medias === 'panne') {
                    throw new \Illuminate\Http\Client\ConnectionException('medias hors service');
                }
                if ($req->method() === 'DELETE') {
                    return Http::response('', 204);
                }
                if ($medias === 'refus') {
                    return Http::response(['message' => 'x', 'errors' => ['fichier' => ["Format d'image non accepté (JPG, PNG, WEBP ou GIF)."]]], 422);
                }
                static $n = 0;

                return Http::response(['fichier' => 'image-0000000'.(++$n).'.png', 'url' => 'http://localhost:8000/images/image-0000000'.$n.'.png'], 201);
            }

            return Http::response('inattendu', 500);
        });
    }

    /** Appels faits vers medias : liste de [méthode, chemin]. */
    protected function appelsMedias(): array
    {
        return Http::recorded()
            ->filter(fn ($paire) => str_starts_with($paire[0]->url(), 'http://medias:8009'))
            ->map(fn ($paire) => [$paire[0]->method(), parse_url($paire[0]->url(), PHP_URL_PATH)])
            ->values()->all();
    }

    /** Vrai fichier sur disque : le type est lu dans son CONTENU (comme en production). */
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
        $ihdr = pack('NNCCCCC', $largeur, $hauteur, 8, 2, 0, 0, 0);
        $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n".$chunk('IHDR', $ihdr).$chunk('IEND', '');
    }

    protected function gif(): string
    {
        return base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
    }
}
