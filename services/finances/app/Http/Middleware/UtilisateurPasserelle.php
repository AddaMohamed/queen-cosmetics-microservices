<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route::middleware('role:admin,responsable_commandes')
 *
 * La Gateway vérifie le jeton (introspect) puis ÉCRASE les en-têtes X-User-Id et X-User-Role.
 * Le service lit donc l'utilisateur dans ces en-têtes ; il ne voit jamais le jeton.
 * Sans rôle demandé (`role`), la route exige seulement un utilisateur connecté.
 */
class UtilisateurPasserelle
{
    public const ROLES = ['client', 'admin', 'responsable_produits', 'responsable_commandes'];

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $id = $request->header('X-User-Id');
        $role = $request->header('X-User-Role');

        if (! is_string($id) || ! ctype_digit($id) || (int) $id < 1 || ! in_array($role, self::ROLES, true)) {
            return response()->json(['message' => 'Veuillez vous connecter pour continuer.'], 401);
        }

        if ($roles !== [] && ! in_array($role, $roles, true)) {
            Log::warning('acces_refuse', ['user' => (int) $id, 'role' => $role, 'route' => $request->path()]);

            return response()->json(['message' => "Accès refusé : cette page n'est pas disponible avec votre compte."], 403);
        }

        $request->attributes->set('utilisateur_id', (int) $id);
        $request->attributes->set('utilisateur_role', $role);

        return $next($request);
    }
}
