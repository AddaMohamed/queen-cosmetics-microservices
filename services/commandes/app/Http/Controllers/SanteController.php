<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class SanteController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $etat = ['base' => 'ok', 'redis' => 'ok'];

        try {
            DB::select('SELECT 1');
        } catch (Throwable) {
            $etat['base'] = 'indisponible';
        }

        try {
            Redis::connection()->client()->ping();
        } catch (Throwable) {
            $etat['redis'] = 'indisponible';
        }

        $ok = ! in_array('indisponible', $etat, true);

        return response()->json(
            ['status' => $ok ? 'ok' : 'degrade', 'service' => config('evenements.service')] + $etat,
            $ok ? 200 : 503
        );
    }
}
