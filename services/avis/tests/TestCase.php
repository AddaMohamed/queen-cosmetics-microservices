<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected bool $productExists = true;

    protected bool $catalogueDown = false;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Http::fake([
            'catalogue.test/*' => fn ($r) => $this->catalogueDown ? Http::response('', 500) : Http::response(
                $this->productExists ? [['id' => (int) $r->data()['ids'], 'nom' => 'Rouge', 'supprime' => false]] : []),
            'identite.test/*' => fn () => Http::response(['id' => 1, 'nom' => 'Sara Test', 'email' => 'sara@test.ma', 'image' => 'sara.jpg']),
        ]);
    }

    protected function client(int $id = 1): array
    {
        return ['X-User-Id' => (string) $id, 'X-User-Role' => 'client'];
    }

    protected function admin(): array
    {
        return ['X-User-Id' => '99', 'X-User-Role' => 'admin'];
    }

    /** Notes publiées, dans l'ordre : [[produit_id, note_moyenne, nb_avis], ...] */
    protected function ratings(): array
    {
        return DB::table('evenements_sortants')->orderBy('cree_le')->pluck('donnees')->map(function ($d) {
            $d = json_decode($d, true);

            return [$d['produit_id'], (float) $d['note_moyenne'], $d['nb_avis']];
        })->all();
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
