<?php

namespace App\Http\Controllers;

use App\Models\ExpectedMovePotentialArea;
use App\Services\ExpectedMoveCalculator;
use App\Services\ExpectedMoveComparisonService;
use App\Services\GoldMarketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Serves the trading workspace dashboard, 5-day snapshot search/comparison, and potential areas.
 */
class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        GoldMarketService $gold,
        ExpectedMoveCalculator $calculator,
        ExpectedMoveComparisonService $comparison
    ): View {
        $userId = (int) Auth::id();
        $goldQuotes = $gold->quotes();
        $timezone = (string) config('services.market_intelligence.timezone', 'Asia/Makassar');
        $goldReference = $this->buildGoldReference($goldQuotes, $calculator);

        $requestedIds = $this->parseSnapshotIds($request);
        $tolerance = $this->parseTolerance($request);

        $comparisonData = $comparison->compare($userId, $requestedIds, $tolerance);
        $searchSnapshots = $comparison->searchSnapshots($userId, '', 'all', 24);
        $availableSymbols = $comparison->availableSymbols($userId);

        $potentialAreas = ExpectedMovePotentialArea::query()
            ->where('user_id', $userId)
            ->latest()
            ->get()
            ->map->toArrayPayload()
            ->values()
            ->all();

        return view('dashboard', [
            'gold' => $goldQuotes,
            'goldReference' => $goldReference,
            'timezone' => $timezone,
            'initialDashboardData' => [
                'comparison' => $comparisonData,
                'pickerSnapshots' => $searchSnapshots,
                'availableSymbols' => $availableSymbols,
                'potentialAreas' => $potentialAreas,
                'zoneTypes' => ExpectedMovePotentialArea::ZONE_TYPES,
                'areaStatuses' => ExpectedMovePotentialArea::STATUSES,
                'maxSlots' => ExpectedMoveComparisonService::MAX_SLOTS,
                'routes' => [
                    'dashboard' => route('dashboard'),
                    'searchSnapshots' => route('dashboard.snapshots'),
                    'compare' => route('dashboard.compare'),
                    'storeArea' => route('dashboard.potential-areas.store'),
                ],
            ],
        ]);
    }

    public function snapshots(Request $request, ExpectedMoveComparisonService $comparison): JsonResponse
    {
        $search = (string) $request->query('q', '');
        $symbol = (string) $request->query('symbol', 'all');

        return response()->json([
            'snapshots' => $comparison->searchSnapshots((int) Auth::id(), $search, $symbol, 24),
        ]);
    }

    public function compare(Request $request, ExpectedMoveComparisonService $comparison): JsonResponse
    {
        $ids = $this->parseSnapshotIds($request);
        $tolerance = $this->parseTolerance($request);

        return response()->json([
            'comparison' => $comparison->compare((int) Auth::id(), $ids, $tolerance),
        ]);
    }

    private function buildGoldReference(array $goldQuotes, ExpectedMoveCalculator $calculator): ?array
    {
        $gvz = $goldQuotes['gvz']['quote']['value'] ?? null;
        $open = $goldQuotes['open']['quote']['value'] ?? null;

        if (! is_numeric($gvz) || ! is_numeric($open) || (float) $open <= 0) {
            return null;
        }

        $calc = $calculator->calculate((float) $open, (float) $gvz, 1);

        return [
            'expected_move_formatted' => number_format($calc['expected_move'], 2, '.', ','),
            'interval_formatted' => number_format($calc['interval'], 2, '.', ','),
            'upper1_formatted' => number_format($calc['upper1'], 2, '.', ','),
            'lower1_formatted' => number_format($calc['lower1'], 2, '.', ','),
            'upper2_formatted' => number_format($calc['upper2'], 2, '.', ','),
            'lower2_formatted' => number_format($calc['lower2'], 2, '.', ','),
            'regime_key' => $calculator->regimeKey((float) $gvz),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function parseSnapshotIds(Request $request): array
    {
        $raw = $request->query('snapshots', []);

        if (is_string($raw)) {
            return array_filter(explode(',', $raw), fn (string $part) => trim($part) !== '');
        }

        return is_array($raw) ? $raw : [];
    }

    private function parseTolerance(Request $request): ?float
    {
        $raw = $request->query('tolerance');
        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return null;
        }

        $value = (float) $raw;

        return $value > 0 ? $value : null;
    }
}
