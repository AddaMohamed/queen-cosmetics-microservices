<?php

namespace App\Evenements;

/**
 * Traite un type d'événement reçu. Appelé dans une transaction : si la méthode lève une exception,
 * rien n'est enregistré et l'événement sera relu plus tard.
 */
interface Gestionnaire
{
    /**
     * @param  array  $data       Le champ "data" de l'enveloppe
     * @param  array  $evenement  L'enveloppe complète {id, type, version, occurred_at, data}
     */
    public function traiter(array $data, array $evenement): void;
}
