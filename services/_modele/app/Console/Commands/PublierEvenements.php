<?php

namespace App\Console\Commands;

use App\Evenements\Outbox;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

/**
 * Envoie sur Redis les événements de evenements_sortants pas encore publiés.
 * Livraison « au moins une fois » : en cas de panne entre l'envoi et la mise à jour,
 * l'événement est renvoyé ; l'abonné l'ignore grâce à evenements_traites.
 */
class PublierEvenements extends Command
{
    protected $signature = 'evenements:publier {--once : Un seul passage puis arrêt}';

    protected $description = "Publie l'outbox (evenements_sortants) sur Redis Streams";

    public function handle(): int
    {
        do {
            $nombre = $this->publierUnLot();
            if ($nombre > 0) {
                $this->line("{$nombre} événement(s) publié(s)");
            }
            if (! $this->option('once') && $nombre === 0) {
                usleep(500_000);
            }
        } while (! $this->option('once'));

        return self::SUCCESS;
    }

    public function publierUnLot(int $taille = 100): int
    {
        return DB::transaction(function () use ($taille) {
            // SKIP LOCKED : deux publieurs du même service ne prennent jamais le même événement.
            $lignes = DB::select(
                'SELECT id, type, donnees, cree_le FROM evenements_sortants
                 WHERE publie_le IS NULL ORDER BY cree_le, id LIMIT ? FOR UPDATE SKIP LOCKED',
                [$taille]
            );

            if ($lignes === []) {
                return 0;
            }

            $redis = Redis::connection()->client();
            $flux = Outbox::flux();

            foreach ($lignes as $ligne) {
                $enveloppe = [
                    'id' => $ligne->id,
                    'type' => $ligne->type,
                    'version' => 1,
                    'occurred_at' => CarbonImmutable::parse($ligne->cree_le)->utc()->format('Y-m-d\TH:i:s.u\Z'),
                    'data' => json_decode($ligne->donnees, true, 512, JSON_THROW_ON_ERROR),
                ];

                $redis->xAdd($flux, '*', [
                    'evenement' => json_encode($enveloppe, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR),
                ]);
            }

            DB::table('evenements_sortants')
                ->whereIn('id', array_column($lignes, 'id'))
                ->update(['publie_le' => DB::raw('now()')]);

            return count($lignes);
        });
    }
}
