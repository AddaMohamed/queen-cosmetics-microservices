<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    protected const PASSWORD = 'Secret123';

    /** Ce que répond le service Commandes simulé : [id => ['total' => n, 'en_cours' => n]] */
    protected array $orders = [];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Http::fake([
            'commandes.test/*' => fn () => Http::response($this->orders),
            'medias.test/*'    => Http::response(['fichier' => 'avatar-abc.png'], 201),
        ]);
    }

    protected function user(string $role = 'client', array $attrs = []): User
    {
        static $n = 0;
        $n++;

        return User::create($attrs + [
            'nom'          => "Test {$role} {$n}",
            'email'        => "{$role}{$n}@test.ma",
            'mot_de_passe' => self::PASSWORD,
            'role'         => $role,
        ]);
    }

    protected function actingAsRole(string $role): User
    {
        $user = $this->user($role);
        Sanctum::actingAs($user);

        return $user;
    }

    protected function events(): array
    {
        return DB::table('evenements_sortants')->orderBy('cree_le')->pluck('type')->all();
    }

    /** Avant que RefreshDatabase vide quoi que ce soit (beforeRefreshingDatabase serait écrasé par le trait). */
    protected function setUpTraits()
    {
        $base = (string) config('database.connections.'.config('database.default').'.database');
        if (! str_ends_with($base, '_test')) {
            throw new \RuntimeException("Tests refusés : la base « $base » n'est pas une base de test (nom en _test).");
        }

        return parent::setUpTraits();
    }
}
