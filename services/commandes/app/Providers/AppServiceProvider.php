<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Utilisateur transmis par la Gateway (rempli par le middleware `role`).
        Request::macro('utilisateurId', fn (): ?int => $this->attributes->get('utilisateur_id'));
        Request::macro('utilisateurRole', fn (): ?string => $this->attributes->get('utilisateur_role'));
    }
}
