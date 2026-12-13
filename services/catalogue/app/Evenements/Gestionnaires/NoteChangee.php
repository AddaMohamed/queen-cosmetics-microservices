<?php

namespace App\Evenements\Gestionnaires;

// avis.note_changee {produit_id, note_moyenne, nb_avis}
class NoteChangee extends CopieProduit
{
    protected function regles(): array
    {
        return [
            'note_moyenne' => ['required', 'numeric', 'between:0,5'],
            'nb_avis'      => ['required', 'integer', 'min:0'],
        ];
    }
}
