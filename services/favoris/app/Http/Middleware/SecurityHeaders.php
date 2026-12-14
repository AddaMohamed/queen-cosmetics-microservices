<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // PHP ajoute « X-Powered-By: PHP/8.x » : la version exacte aide à cibler une faille connue
        header_remove('X-Powered-By');
        $response->headers->remove('X-Powered-By');

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Pas de garde Laravel ici : le client connecté se reconnaît à l'en-tête de la Gateway
        if ($request->is('api/*') && $request->header('X-User-Id')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
