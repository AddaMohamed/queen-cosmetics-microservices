<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\User;
use App\Support\Outbox;
use App\Support\Services;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($this->payload($request->user()));
    }

    public function update(Request $request): JsonResponse
    {
        $request->merge([
            'nom'       => trim((string) $request->input('nom')),
            'telephone' => preg_replace('/[\s.\-]/', '', (string) $request->input('telephone')),
            'adresse'   => trim((string) $request->input('adresse')),
        ]);
        $data = $request->validate([
            'nom'            => ['required', 'string', 'min:3', 'max:100'],
            'telephone'      => ['nullable', 'regex:/^(\+212|00212|0)[5-7]\d{8}$/'],
            'adresse'        => ['nullable', 'string', 'max:255'],
            // Clients majeurs uniquement : né au plus tard il y a 18 ans jour pour jour. NoOverflow : un 29 février donne le 28, pas le 1er mars
            'date_naissance' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.now()->subYearsNoOverflow(18)->toDateString(), 'after:1900-01-01'],
        ], [
            'nom.*'            => 'Le nom est obligatoire (3 à 100 caractères).',
            'telephone.*'      => 'Numéro de téléphone invalide (ex : 06 12 34 56 78).',
            'adresse.*'        => "L'adresse ne doit pas dépasser 255 caractères.",
            'date_naissance.before_or_equal' => 'Vous devez avoir au moins 18 ans.',
            'date_naissance.*' => 'Date de naissance invalide.',
        ]);

        $user = $request->user();
        DB::transaction(function () use ($user, $data) {
            $user->update(['nom' => $data['nom'], 'date_naissance' => $data['date_naissance'] ?? null]);

            $phone   = $data['telephone'] ?? '';
            $address = $data['adresse'] ?? '';
            $key     = ['utilisateur_id' => $user->id, 'est_principale' => true];
            if ($phone === '' && $address === '') {
                Address::where($key)->delete();
            } else {
                // ville est NOT NULL mais absente de ce formulaire : la commande la redemande à la livraison
                $existing = Address::where($key)->first();
                Address::updateOrCreate($key, ['telephone' => $phone, 'adresse_complete' => $address, 'ville' => $existing?->ville ?? '']);
            }
            Outbox::add('utilisateur.modifie', $user->eventData());
        });

        return response()->json(['message' => 'Vos informations sont enregistrées.', 'profile' => $this->payload($user->fresh())]);
    }

    public function updateImage(Request $request): JsonResponse
    {
        $request->validate(
            ['image' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp,image/gif', 'max:3072', 'dimensions:max_width=6000,max_height=6000']],
            ['image.mimetypes' => "Format d'image non accepté (JPG, PNG, WEBP ou GIF).", 'image.max' => "L'image ne doit pas dépasser 3 Mo.", 'image.*' => 'Image invalide.']
        );

        $user = $request->user();
        $this->setImage($user, Services::storeImage($request->file('image'), 'avatar'));

        return response()->json(['message' => 'Photo de profil mise à jour.', 'profile' => $this->payload($user->fresh())]);
    }

    public function destroyImage(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->setImage($user, null);

        return response()->json(['message' => 'Photo de profil supprimée.', 'profile' => $this->payload($user->fresh())]);
    }

    /**
     * DELETE /api/profile : suppression définitive.
     * Avec un historique de commandes, le compte est anonymisé : les commandes restent pour la comptabilité.
     */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        // Mot de passe exigé : un token volé ne suffit pas pour effacer le compte.
        // Même verrou que la connexion (5 échecs → 5 min), sinon cette route servirait à deviner le mot de passe.
        $key = 'delete-account:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json(['message' => 'Trop de tentatives. Réessayez dans '.ceil(RateLimiter::availableIn($key) / 60).' minute(s).'], 429);
        }
        $request->validate(['password' => ['required', 'string', 'max:72']], ['password.*' => 'Entrez votre mot de passe pour confirmer.']);
        if (! Hash::check($request->input('password'), $user->mot_de_passe)) {
            RateLimiter::hit($key, 300);

            return response()->json(['message' => 'Mot de passe incorrect.', 'errors' => ['password' => ['Mot de passe incorrect.']]], 422);
        }
        RateLimiter::clear($key);

        $orders = Services::orders([$user->id])[$user->id] ?? ['total' => 0, 'en_cours' => 0];
        if ($orders['en_cours'] > 0) {
            return response()->json(['message' => 'Suppression impossible : vous avez une commande en cours. Attendez sa livraison.'], 422);
        }

        $image = $user->image;
        DB::transaction(function () use ($user, $orders) {
            Address::where('utilisateur_id', $user->id)->delete();
            $user->tokens()->delete();

            // Avis, favoris et réclamations : chaque service nettoie en recevant l'événement
            if ($orders['total'] > 0) {
                $user->forceFill([
                    'nom'            => 'Compte supprimé',
                    'email'          => "supprime-{$user->id}@compte-supprime.invalid",
                    'mot_de_passe'   => Str::random(64),
                    'date_naissance' => null,
                    'image'          => null,
                    'anonymise_le'   => now(),
                ])->save();
                Outbox::add('utilisateur.anonymise', ['utilisateur_id' => $user->id, 'nom' => $user->nom, 'email' => $user->email]);
            } else {
                $user->delete();
                Outbox::add('utilisateur.supprime', ['utilisateur_id' => $user->id]);
            }
        });
        Services::deleteImage($image);

        return response()->json(['message' => 'Votre compte a été supprimé.']);
    }

    private function payload(User $user): array
    {
        $address = Address::where('utilisateur_id', $user->id)->where('est_principale', true)->first();

        return [
            'name'       => $user->nom,
            'email'      => $user->email,
            'phone'      => $address?->telephone ?: '',
            'address'    => $address?->adresse_complete ?: '',
            'birth_date' => $user->date_naissance?->format('Y-m-d') ?? '',
            'image_url'  => $user->image ? asset('images/'.$user->image) : null,
        ];
    }

    private function setImage(User $user, ?string $file): void
    {
        $old = $user->image;
        DB::transaction(function () use ($user, $file) {
            $user->update(['image' => $file]);
            Outbox::add('utilisateur.modifie', $user->eventData());
        });
        Services::deleteImage($old);
    }
}
