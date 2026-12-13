<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InternalController extends Controller
{
    /** Utilisée par la Gateway (auth_request) : auth:sanctum a déjà refusé les jetons invalides. */
    public function introspect(Request $request): Response
    {
        return response()->noContent(200)->withHeaders([
            'X-User-Id'   => $request->user()->id,
            'X-User-Role' => $request->user()->role,
        ]);
    }

    public function user(User $user): JsonResponse
    {
        return response()->json(['id' => $user->id, 'nom' => $user->nom, 'email' => $user->email, 'image' => $user->image, 'role' => $user->role]);
    }

    public function stats(): JsonResponse
    {
        $roles = User::where('role', '<>', 'admin')->selectRaw('role, COUNT(*) as n')->groupBy('role')->pluck('n', 'role');

        return response()->json(['roles' => (object) $roles->all(), 'total' => (int) $roles->sum()]);
    }
}
