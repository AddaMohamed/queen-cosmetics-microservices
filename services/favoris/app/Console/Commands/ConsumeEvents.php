<?php

namespace App\Console\Commands;

use App\Support\Favorites;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Throwable;

class ConsumeEvents extends Command
{
    private const STREAMS = ['queen.identite', 'queen.catalogue'];

    private const GROUP = 'favoris';

    protected $signature = 'events:consume {--once : un seul passage}';

    protected $description = 'Applique les événements utilisateur.* et produit.supprime';

    public function handle(): int
    {
        foreach (self::STREAMS as $stream) {
            Redis::xgroup('CREATE', $stream, self::GROUP, '0', true);   // sans effet si le groupe existe
        }

        do {
            // « 0 » : reçus mais pas encore acquittés (échec ou arrêt) ; « > » : nouveaux
            $handled = $this->read('0') + $this->read('>');
            if (! $this->option('once') && ! $handled) {
                sleep(1);
            }
        } while (! $this->option('once'));

        return self::SUCCESS;
    }

    private function read(string $from): int
    {
        $batches = Redis::xreadgroup(self::GROUP, 'favoris-1', array_fill_keys(self::STREAMS, $from), 100);
        $handled = 0;

        foreach ($batches ?: [] as $stream => $messages) {
            foreach ($messages as $messageId => $fields) {
                $event = json_decode($fields['event'] ?? '', true);
                try {
                    if (isset($event['id'], $event['type'], $event['data'])) {
                        Favorites::apply($event);
                    }
                    Redis::xack($stream, self::GROUP, [$messageId]);   // seulement après traitement
                    $handled++;
                } catch (Throwable $e) {
                    report($e);   // non acquitté : sera repris au passage suivant
                }
            }
        }

        return $handled;
    }
}
