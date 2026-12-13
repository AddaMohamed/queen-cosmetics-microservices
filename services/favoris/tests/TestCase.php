<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /** Ce que répond le catalogue simulé, par id. Un id absent est inconnu. */
    protected array $products = [];

    protected bool $catalogueDown = false;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Http::fake(['catalogue.test/*' => function ($request) {
            if ($this->catalogueDown) {
                return Http::response('', 500);
            }
            $ids = explode(',', $request->data()['ids']);

            return Http::response(array_values(array_intersect_key($this->products, array_flip($ids))));
        }]);
    }

    protected function product(int $id, array $attrs = []): void
    {
        $this->products[$id] = $attrs + [
            'id' => $id, 'nom' => "P{$id}", 'prix' => 100, 'promotion' => 0, 'quantite_stock' => 5, 'supprime' => false,
        ];
    }

    protected function client(int $id = 1, string $role = 'client'): array
    {
        return ['X-User-Id' => (string) $id, 'X-User-Role' => $role];
    }

    /** Compteurs publiés, dans l'ordre : [[produit_id, nb_favoris], ...] */
    protected function counts(): array
    {
        return DB::table('evenements_sortants')->where('type', 'favori.compte_change')->orderBy('cree_le')->pluck('donnees')
            ->map(fn ($d) => array_values(array_replace(['produit_id' => 0, 'nb_favoris' => 0], json_decode($d, true))))->all();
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
