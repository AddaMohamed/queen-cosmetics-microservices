<?php

namespace App\Console\Commands;

use App\Evenements\Gestionnaire;
use App\Evenements\Outbox;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Throwable;

/**
 * Lit les flux des émetteurs auxquels ce service est abonné (config/evenements.php).
 *
 * Pour chaque message : dans UNE transaction, on note l'id dans evenements_traites puis on appelle
 * le gestionnaire ; on acquitte (XACK) seulement après le commit. Un doublon est acquitté sans être rejoué.
 * Un message non acquitté (service arrêté, erreur) est repris après `reprise_apres_ms`.
 */
class ConsommerEvenements extends Command
{
    protected $signature = 'evenements:consommer {--once : Un seul passage, sans attente}';

    protected $description = 'Consomme les événements des autres services (Redis Streams, inbox)';

    private string $groupe;

    private string $consommateur;

    public function handle(): int
    {
        $abonnements = config('evenements.abonnements', []);

        if ($abonnements === []) {
            $this->line('Aucun abonnement : rien à consommer.');
            if (! $this->option('once')) {
                // Rester en vie sans tourner à vide (relancé par demarrer.sh sinon).
                while (true) {
                    sleep(3600);
                }
            }

            return self::SUCCESS;
        }

        $this->groupe = config('evenements.service');
        $this->consommateur = gethostname() ?: 'consommateur';
        $redis = Redis::connection()->client();

        foreach (array_keys($abonnements) as $emetteur) {
            $this->creerGroupe($redis, Outbox::flux($emetteur));
        }

        do {
            foreach ($abonnements as $emetteur => $types) {
                $this->reprendreEnAttente($redis, Outbox::flux($emetteur), $types);
            }

            $flux = [];
            foreach (array_keys($abonnements) as $emetteur) {
                $flux[Outbox::flux($emetteur)] = '>';
            }

            $attente = $this->option('once') ? null : (int) config('evenements.attente_ms');
            $lus = $redis->xReadGroup($this->groupe, $this->consommateur, $flux, 50, $attente) ?: [];

            foreach ($lus as $nomFlux => $messages) {
                $emetteur = Str::after($nomFlux, config('evenements.prefixe'));
                foreach ($messages as $idMessage => $champs) {
                    $this->traiter($redis, $nomFlux, $idMessage, $champs, $abonnements[$emetteur] ?? []);
                }
            }
        } while (! $this->option('once'));

        return self::SUCCESS;
    }

    private function creerGroupe($redis, string $flux): void
    {
        try {
            // '0' : un nouveau groupe lit aussi les événements déjà présents ; MKSTREAM crée le flux.
            $redis->xGroup('CREATE', $flux, $this->groupe, '0', true);
        } catch (Throwable $e) {
            if (! str_contains($e->getMessage(), 'BUSYGROUP')) {
                throw $e;
            }
        }
        $redis->clearLastError();
    }

    private function reprendreEnAttente($redis, string $flux, array $types): void
    {
        $resultat = $redis->xAutoClaim($flux, $this->groupe, $this->consommateur, (int) config('evenements.reprise_apres_ms'), '0-0', 50);
        foreach ($resultat[1] ?? [] as $idMessage => $champs) {
            $this->traiter($redis, $flux, $idMessage, $champs, $types);
        }
    }

    public function traiter($redis, string $flux, string $idMessage, array $champs, array $types): void
    {
        $evenement = json_decode($champs['evenement'] ?? '', true);

        if (! is_array($evenement) || ! Str::isUuid($evenement['id'] ?? null) || ! is_string($evenement['type'] ?? null)) {
            // Message illisible : le garder bloquerait le flux pour toujours.
            Log::error('evenement_invalide', ['flux' => $flux, 'message' => $idMessage]);
            $redis->xAck($flux, $this->groupe, [$idMessage]);

            return;
        }

        $classe = $types[$evenement['type']] ?? null;
        if ($classe === null) {
            // Type qui ne concerne pas ce service.
            $redis->xAck($flux, $this->groupe, [$idMessage]);

            return;
        }

        try {
            DB::transaction(function () use ($evenement, $classe) {
                $nouveau = DB::affectingStatement(
                    'INSERT INTO evenements_traites (event_id) VALUES (?) ON CONFLICT DO NOTHING',
                    [$evenement['id']]
                );

                if ($nouveau === 1) {
                    /** @var Gestionnaire $gestionnaire */
                    $gestionnaire = app($classe);
                    $gestionnaire->traiter($evenement['data'] ?? [], $evenement);
                }
            });
        } catch (Throwable $e) {
            // Pas d'acquittement : l'événement sera repris.
            Log::error('evenement_echec', ['flux' => $flux, 'id' => $evenement['id'], 'type' => $evenement['type'], 'erreur' => $e->getMessage()]);

            return;
        }

        $redis->xAck($flux, $this->groupe, [$idMessage]);
    }
}
