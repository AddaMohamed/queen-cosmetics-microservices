<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Format;
use App\Support\Services;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sujet'   => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'sujet.*'   => 'Indiquez le sujet (150 caractères maximum).',
            'message.*' => 'Écrivez votre message (2000 caractères maximum).',
        ]);

        $userId = (int) $request->header('X-User-Id');
        $author = Services::user($userId);
        DB::table('reclamations')->insert($data + [
            'utilisateur_id' => $userId, 'auteur_nom' => $author['nom'], 'auteur_email' => $author['email'],
        ]);

        return response()->json(['message' => 'Votre report a été envoyé.'], 201);
    }

    public function adminIndex(): JsonResponse
    {
        $rows = DB::table('reclamations')->orderByDesc('id')->limit(300)->get();

        return response()->json($rows->map(fn ($r) => [
            'id'      => $r->id,
            'author'  => $r->auteur_nom ?? 'Compte supprimé',
            'email'   => $r->auteur_email,
            'subject' => $r->sujet,
            'message' => $r->message,
            'date'    => Format::date($r->date_reclamation),
        ]));
    }
}
