<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protège les routes /internal/* : seul un autre service (qui connaît SERVICE_TOKEN) peut les appeler.
 * La Gateway refuse déjà /internal depuis l'extérieur ; ceci est la deuxième barrière.
 */
class JetonService
{
    public function handle(Request $request, Closure $next): Response
    {
        $attendu = (string) config('services.interne.token');
        $recu = $request->header('X-Service-Token');

        if ($attendu === '' || ! is_string($recu) || ! hash_equals($attendu, $recu)) {
            return response()->json(['message' => 'Jeton de service invalide.'], 401);
        }

        return $next($request);
    }
}
