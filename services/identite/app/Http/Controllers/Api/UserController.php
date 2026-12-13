<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\Outbox;
use App\Support\Services;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Admin : gestion de tous les utilisateurs SAUF les comptes admin */
class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $users  = User::where('role', '<>', 'admin')->orderByDesc('id')->get();
        $orders = Services::orders($users->pluck('id')->all());
        $users->each(fn (User $u) => $u->setAttribute('orders_count', $orders[$u->id]['total'] ?? 0));

        return response()->json(UserResource::collection($users)->resolve());
    }

    public function store(UserRequest $request): JsonResponse
    {
        $user = User::create([
            'nom'          => $request->input('nom'),
            'email'        => $request->input('email'),
            'role'         => $request->input('role'),
            'mot_de_passe' => $request->input('password'),
        ]);

        return response()->json(['message' => "Utilisateur « {$user->nom} » créé.", 'user' => new UserResource($user)], 201);
    }

    public function update(UserRequest $request, User $user): JsonResponse
    {
        $this->abortIfAdmin($user);

        $data = $request->only('nom', 'email', 'role');
        if ($request->filled('password')) {
            $data['mot_de_passe'] = $request->input('password');
        }
        DB::transaction(function () use ($user, $data) {
            $user->update($data);
            $user->tokens()->delete();   // force une reconnexion (rôle / mot de passe changés)
            Outbox::add('utilisateur.modifie', $user->eventData());
        });

        return response()->json(['message' => "Utilisateur « {$user->nom} » mis à jour.", 'user' => new UserResource($user)]);
    }

    /** DELETE /api/admin/users/{user} — refusé s'il a déjà passé des commandes */
    public function destroy(User $user): JsonResponse
    {
        $this->abortIfAdmin($user);

        if ((Services::orders([$user->id])[$user->id]['total'] ?? 0) > 0) {
            return response()->json(['message' => "Suppression impossible : « {$user->nom} » a déjà passé des commandes."], 422);
        }
        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
            Outbox::add('utilisateur.supprime', ['utilisateur_id' => $user->id]);
        });
        Services::deleteImage($user->image);

        return response()->json(['message' => "Utilisateur « {$user->nom} » supprimé."]);
    }

    private function abortIfAdmin(User $user): void
    {
        abort_if($user->isAdmin(), 404, 'Utilisateur introuvable (les comptes admin ne sont pas modifiables).');
    }
}
