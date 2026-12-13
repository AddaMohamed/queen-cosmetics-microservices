<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use RuntimeException;

class PublishEvents extends Command
{
    protected $signature = 'events:publish {--once : un seul passage}';

    protected $description = 'Publie les événements en attente sur le flux Redis queen.identite';

    public function handle(): int
    {
        do {
            // shortcut: un seul exemplaire de cette commande ; avec plusieurs, ajouter FOR UPDATE SKIP LOCKED
            $rows = DB::table('evenements_sortants')->whereNull('publie_le')->orderBy('cree_le')->limit(100)->get();
            foreach ($rows as $row) {
                $event = [
                    'id'          => $row->id,
                    'type'        => $row->type,
                    'version'     => 1,
                    'occurred_at' => Carbon::parse($row->cree_le)->utc()->toIso8601String(),
                    'data'        => json_decode($row->donnees, true),
                ];
                if (! Redis::xadd('queen.identite', '*', ['event' => json_encode($event)])) {
                    throw new RuntimeException('Publication Redis refusée.');   // reste en attente
                }
                DB::table('evenements_sortants')->where('id', $row->id)->update(['publie_le' => now()]);
            }
            if (! $this->option('once') && $rows->isEmpty()) {
                sleep(1);
            }
        } while (! $this->option('once'));

        return self::SUCCESS;
    }
}
