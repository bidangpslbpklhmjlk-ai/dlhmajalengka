<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PeriodClosureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CloseOverduePeriodsController extends Controller
{
    public function __invoke(Request $request, PeriodClosureService $closureService): JsonResponse
    {
        $configuredSecret = config('services.cron.secret');
        $providedSecret = (string) $request->bearerToken();

        if (! is_string($configuredSecret)
            || $configuredSecret === ''
            || $providedSecret === ''
            || ! hash_equals($configuredSecret, $providedSecret)) {
            return response()->json(['success' => false], 401);
        }

        return response()->json([
            'success' => true,
            'closed_periods' => $closureService->closeOverdue(),
        ]);
    }
}
