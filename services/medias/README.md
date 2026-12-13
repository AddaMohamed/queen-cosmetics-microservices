# Service `medias` (port 8009)

Stocke et affiche les images du site (produits, packs, avatars, publicités, logo).
Copié de `services/_modele` puis réduit : **pas de base de données, pas de Redis, pas d'événements**
(c'est pourquoi `medias` n'a pas de base dans `docs/postgresql-microservices.sql`).

| Route | Qui l'appelle | Réponse |
|---|---|---|
| `POST /internal/medias` (multipart : `fichier`, `nom`) | un autre service, avec `X-Service-Token` | `201 {fichier, url}` · `422` · `401` |
| `DELETE /internal/medias/{fichier}` | un autre service, avec `X-Service-Token` | `204` (aussi si le fichier n'existe plus) · `401` · `404` (nom invalide) |
| `GET /images/{fichier}` | le navigateur, par la Gateway (`/images/*`) | l'image · `404` |
| `GET /health` | Docker | `200` / `503` (dossier non inscriptible) |

## Règles (celles du projet actuel)

- Formats : JPG, PNG, WEBP, GIF — **d'après le contenu du fichier**. Un SVG, un script PHP ou un HTML, même renommé
  en `.jpg`, est refusé (`422`, « Format d'image non accepté (JPG, PNG, WEBP ou GIF). »).
- 3 Mo maximum (« L'image ne doit pas dépasser 3 Mo. »), 6000 × 6000 px maximum (« Image invalide. »).
- Le nom enregistré est `<slug de nom>-<8 hex>.<ext>` ; l'extension vient du type réel, jamais du nom envoyé.
- `url` = `APP_URL` + `/images/<fichier>`. `APP_URL` doit être l'adresse de la **Gateway** (`http://localhost:8000`).
- Seuls les noms de ce format sont servis ou supprimés : pas de traversée de dossier (`..`), pas de `.php`/`.svg`.

Le service qui appelle valide aussi ses champs (messages du projet actuel) ; `medias` est la dernière barrière.
Les limites plus strictes d'un cas précis (le logo : 2 Mo, 4000 px, sans GIF) restent dans le service qui l'envoie (`contenu`).

## Appeler ce service depuis un autre service (Laravel)

```php
try {
    $reponse = Http::timeout(3)   // délai maximum d'un appel interne : 3 secondes
        ->withHeaders(['X-Service-Token' => config('services.interne.token')])
        ->attach('fichier', file_get_contents($request->file('image')->getRealPath()), 'image')
        ->post('http://medias:8009/internal/medias', ['nom' => $request->input('nom')]);
} catch (ConnectionException) {
    abort(503, 'Service des images indisponible.');
}

if ($reponse->status() === 422) {
    return response()->json($reponse->json(), 422);   // même format d'erreur, messages du projet actuel
}
abort_unless($reponse->status() === 201, 503, 'Service des images indisponible.');

$fichier = $reponse->json('fichier');   // à enregistrer dans la base du service (colonne image)
```

## Reprendre les images du projet actuel (une fois)

Les 160 fichiers de `QUEEN_Cosmetics-V2/backend-laravel/public/images` respectent déjà le format de noms.

```powershell
docker compose cp ..\QUEEN_Cosmetics-V2\backend-laravel\public\images\. medias:/app/storage/app/images/
docker compose exec -u root medias chown -R www-data:www-data /app/storage/app/images
```

Les images vivent dans le volume Docker `medias_images` : `docker compose down -v` les supprime (ainsi que les bases).

## Tests

```bash
docker compose run --rm --no-deps -e APP_KEY=base64:$(openssl rand -base64 32) medias php artisan test
```

Pas de PostgreSQL ici : aucun accès à une base. Les tests écrivent dans un dossier temporaire.
