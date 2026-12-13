<?php

use App\Http\Middleware\JetonService;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        then: function () {
            // /health, /internal/* (appelées par les autres services) et /images/* (via la Gateway).
            Route::middleware('api')->group(base_path('routes/interne.php'));
            Route::group([], base_path('routes/images.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['service.token' => JetonService::class]);
        $middleware->append(SecurityHeaders::class);

        // Joignable seulement par la Gateway, qui ÉCRASE X-Forwarded-For avec l'IP du client.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Un service ne répond qu'en JSON (format d'erreur Laravel, messages du projet actuel).
        $exceptions->shouldRenderJsonWhen(fn (Request $r) => true);

        $exceptions->render(function (NotFoundHttpException $e, Request $r) {
            $msg = $e->getPrevious() instanceof ModelNotFoundException || str_starts_with($e->getMessage(), 'The route') || $e->getMessage() === ''
                ? 'Élément introuvable.'
                : $e->getMessage();

            return response()->json(['message' => $msg], 404);
        });
    })->create();
