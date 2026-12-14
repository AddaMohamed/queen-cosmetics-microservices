<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureServiceToken;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/health',
        then: fn () => Route::prefix('internal')->middleware([EnsureServiceToken::class, SubstituteBindings::class])
            ->group(__DIR__.'/../routes/internal.php'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->append(SecurityHeaders::class);
        // Seule la Gateway nous joint (réseau Docker) et elle ÉCRASE X-Forwarded-For : sans cela,
        // tous les clients ont l'IP de la Gateway et partagent les limites par IP (inscription, connexion).
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // L'API répond toujours en JSON (jamais de page HTML d'erreur)
        $exceptions->shouldRenderJsonWhen(fn (Request $r) => $r->is('api/*', 'internal/*') || $r->expectsJson());

        $exceptions->render(function (AuthenticationException $e, Request $r) {
            if ($r->is('api/*', 'internal/*')) {
                return response()->json(['message' => 'Session expirée : veuillez vous reconnecter.'], 401);
            }
        });
        $exceptions->render(function (NotFoundHttpException $e, Request $r) {
            if ($r->is('api/*', 'internal/*')) {
                $msg = $e->getPrevious() instanceof ModelNotFoundException || str_starts_with($e->getMessage(), 'The route') || $e->getMessage() === ''
                    ? 'Élément introuvable.'
                    : $e->getMessage();

                return response()->json(['message' => $msg], 404);
            }
        });
    })->create();
