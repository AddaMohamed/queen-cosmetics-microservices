<?php

namespace App\Console\Commands;

use App\Support\Stock;
use Illuminate\Console\Command;

// Katkhdem f boucle (docker/demarrer.sh) : réservations li ma t'confirmawch f 10 min
class LibererReservations extends Command
{
    protected $signature = 'stock:liberer-expirees';

    protected $description = 'Rend le stock des réservations non confirmées et expirées';

    public function handle(): int
    {
        if ($n = Stock::releaseExpired()) {
            $this->info("$n réservation(s) expirée(s) libérée(s).");
        }

        return self::SUCCESS;
    }
}
