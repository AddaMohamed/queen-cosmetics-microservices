<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * L'identité vient des en-têtes X-User-Id / X-User-Role posés par la Gateway (qui écrase ceux du client).
 * Ce service ne doit donc jamais être exposé sans elle.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! ctype_digit((string) $request->header('X-User-Id'))) {
            return response()->json(['message' => 'Veuillez vous connecter pour continuer.'], 401);
        }

        if (! in_array($request->header('X-User-Role'), $roles, true)) {
            return response()->json(['message' => "Accès refusé : cette page n'est pas disponible avec votre compte."], 403);
        }

        return $next($request);
    }
}
