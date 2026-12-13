<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Format;
use App\Support\Reviews;
use App\Support\Services;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function index(int $product): JsonResponse
    {
        $rows = DB::table('avis_produits')->where('produit_id', $product)->where('est_approuve', true)
            ->orderByDesc('date_avis')->limit(50)->get();

        return response()->json($rows->map(fn ($r) => [
            'id'           => $r->id,
            'author'       => explode(' ', trim($r->auteur_nom))[0],   // prénom seulement
            'author_image' => Format::image($r->auteur_image),
            'rating'       => $r->note,
            'comment'      => $r->commentaire,
            'date'         => Format::date($r->date_avis),
        ]));
    }

    public function mine(Request $request, int $product): JsonResponse|Response
    {
        $r = DB::table('avis_produits')->where($this->mineKey($request, $product))->first();

        return $r
            ? response()->json(['rating' => $r->note, 'comment' => $r->commentaire, 'approved' => (bool) $r->est_approuve, 'date' => Format::date($r->date_avis)])
            : response()->noContent();
    }

    public function store(Request $request, int $product): JsonResponse
    {
        $found = Services::product($product);
        abort_if(! $found, 404);

        $data = $request->validate([
            'note'        => ['required', 'integer', 'between:1,5'],
            'commentaire' => ['nullable', 'string', 'max:1000'],
        ], ['note.*' => 'Choisissez une note de 1 à 5.', 'commentaire.*' => 'Commentaire trop long (1000 caractères max).']);

        $userId = (int) $request->header('X-User-Id');
        Reviews::save($userId, $found, Services::user($userId), (int) $data['note'], $data['commentaire'] ?? null);

        return response()->json(['message' => 'Merci ! Votre avis sera visible après validation par notre équipe.'], 201);
    }

    public function destroyMine(Request $request, int $product): JsonResponse
    {
        return Reviews::change($this->mineKey($request, $product))
            ? response()->json(['message' => 'Votre avis a été supprimé.'])
            : response()->json(['message' => "Vous n'avez pas d'avis sur ce produit."], 404);
    }

    public function adminIndex(): JsonResponse
    {
        $rows = DB::table('avis_produits')->orderBy('est_approuve')->orderByDesc('date_avis')->limit(300)->get();

        return response()->json($rows->map(fn ($r) => [
            'id'       => $r->id,
            'product'  => $r->produit_nom,
            'author'   => $r->auteur_nom,
            'email'    => $r->auteur_email,
            'rating'   => $r->note,
            'comment'  => $r->commentaire,
            'date'     => Format::date($r->date_avis),
            'approved' => (bool) $r->est_approuve,
        ]));
    }

    public function adminUpdate(Request $request, int $review): JsonResponse
    {
        $approved = (bool) $request->validate(['approved' => ['required', 'boolean']])['approved'];
        abort_if(! Reviews::change(['id' => $review], $approved), 404);

        return response()->json(['message' => $approved ? 'Avis approuvé : il est visible sur le site.' : 'Avis retiré du site.']);
    }

    public function adminDestroy(int $review): JsonResponse
    {
        abort_if(! Reviews::change(['id' => $review]), 404);

        return response()->json(['message' => 'Avis supprimé.']);
    }

    private function mineKey(Request $request, int $product): array
    {
        return ['produit_id' => $product, 'utilisateur_id' => (int) $request->header('X-User-Id')];
    }
}
