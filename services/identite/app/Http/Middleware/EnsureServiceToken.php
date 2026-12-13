<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureServiceToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.internal_token');
        abort_if($expected === '' || ! hash_equals($expected, (string) $request->header('X-Service-Token')), 403, 'Accès interne refusé.');

        return $next($request);
    }
}
