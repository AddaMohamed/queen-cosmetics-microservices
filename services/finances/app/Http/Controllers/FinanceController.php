<?php

namespace App\Http\Controllers;

use App\Services\FinanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Page /admin/finances (AdminController::finances du projet actuel). */
class FinanceController extends Controller
{
    public function index(Request $request, FinanceService $finance): JsonResponse
    {
        $filter = in_array($request->query('filter'), ['paye', 'encaisser'], true) ? $request->query('filter') : '';

        return response()->json([
            'summary' => $finance->summary(),
            'days' => $finance->perDay(14),
            'payments' => $finance->payments($filter),
            'filter' => $filter,
        ]);
    }
}
