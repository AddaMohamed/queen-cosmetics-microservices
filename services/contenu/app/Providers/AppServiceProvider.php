<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Comme le projet actuel : GET /api/advertisements renvoie une liste, pas {data: [...]} (le frontend lit la liste).
        JsonResource::withoutWrapping();

        // Utilisateur transmis par la Gateway (rempli par le middleware `role`).
        Request::macro('utilisateurId', fn (): ?int => $this->attributes->get('utilisateur_id'));
        Request::macro('utilisateurRole', fn (): ?string => $this->attributes->get('utilisateur_role'));

        // Envois d'images : 30 par minute et par utilisateur (comme le projet actuel).
        RateLimiter::for('uploads', fn (Request $r) => Limit::perMinute(30)->by($r->utilisateurId() ?: $r->ip()));
    }
}
