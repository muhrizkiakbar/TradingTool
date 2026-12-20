<?php

namespace App\Http\Controllers\TradingTool;

use App\Http\Controllers\Controller;
use App\Models\ExpectedMoveLevel;
use App\Models\ExpectedMoveSnapshot;
use App\Services\GoldMarketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ExpectedMoveController extends Controller
{
    public function index(Request $request, GoldMarketService $goldMarket): View
    {
        $preloadedParameters = null;
        $snapshotId = $request->query('snapshot');

        if ($snapshotId !== null && $snapshotId !== '') {
            $snapshot = ExpectedMoveSnapshot::query()->find($snapshotId);
            if ($snapshot) {
                abort_if($snapshot->user_id !== Auth::id(), 403);
                $preloadedParameters = $snapshot->toCalculatorParameters();
            }
        }

        $savedSnapshots = ExpectedMoveSnapshot::query()
            ->where('user_id', Auth::id())
            ->withCount(['levels', 'recordedLevels'])
            ->with('recordedLevels')
            ->latest()
            ->limit(12)
            ->get();

        $totalSavedCount = ExpectedMoveSnapshot::query()
            ->where('user_id', Auth::id())
            ->count();

        $goldHistory = $goldMarket->history(
            $request->query('gold_date'),
            $request->query('gold_from'),
            $request->query('gold_to'),
            $request->boolean('gold_only_open')
        );

        return view('trading-tool.expected-move.index', [
            'initialCalculatorData' => [
                'preloaded' => $preloadedParameters,
                'snapshots' => $savedSnapshots->map->toSummaryArray()->values()->all(),
                'totalSavedCount' => $totalSavedCount,
                'behaviorStatuses' => ExpectedMoveLevel::BEHAVIOR_STATUSES,
                'marketBiases' => ExpectedMoveSnapshot::MARKET_BIASES,
                'symbolPresets' => [
                    'XAU/USD',
                    'XAG/USD',
                    'EUR/USD',
                    'GBP/USD',
                    'USD/JPY',
                    'EUR/JPY',
                    'BTC/USD',
                    'NAS100',
                ],
                'goldHistory' => $goldHistory,
                'routes' => [
                    'snapshotsIndex' => route('trading-tool.expected-move.snapshots.index'),
                    'snapshotsStore' => route('trading-tool.expected-move.snapshots.store'),
                    'goldHistory' => route('trading-tool.expected-move.gold-history'),
                ],
                'todayDate' => now()->format('Y-m-d'),
            ],
        ]);
    }

    public function goldHistory(Request $request, GoldMarketService $goldMarket): JsonResponse
    {
        $history = $goldMarket->history(
            $request->query('date'),
            $request->query('from'),
            $request->query('to'),
            $request->boolean('only_open')
        );

        return response()->json($history);
    }
}
