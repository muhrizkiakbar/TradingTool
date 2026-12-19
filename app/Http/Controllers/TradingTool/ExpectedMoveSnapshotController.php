<?php

namespace App\Http\Controllers\TradingTool;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExpectedMoveSnapshotRequest;
use App\Http\Requests\UpdateExpectedMoveLevelRequest;
use App\Http\Requests\UpdateExpectedMoveSnapshotRequest;
use App\Models\ExpectedMoveLevel;
use App\Models\ExpectedMoveSnapshot;
use App\Services\ExpectedMoveCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExpectedMoveSnapshotController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $bias = (string) $request->query('bias', 'all');
        $onlyRecorded = $request->boolean('only_recorded');

        $query = ExpectedMoveSnapshot::query()
            ->where('user_id', Auth::id())
            ->withCount(['levels', 'recordedLevels'])
            ->with('recordedLevels')
            ->latest();

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $like = '%'.$search.'%';
                $builder->where('title', 'like', $like)
                    ->orWhere('symbol', 'like', $like)
                    ->orWhere('notes', 'like', $like)
                    ->orWhere('spot_price', 'like', $like)
                    ->orWhereHas('levels', function (Builder $levelQuery) use ($like) {
                        $levelQuery->where('behavior_note', 'like', $like)
                            ->orWhere('touched_session', 'like', $like)
                            ->orWhere('label', 'like', $like);
                    });
            });
        }

        if ($bias !== 'all' && array_key_exists($bias, ExpectedMoveSnapshot::MARKET_BIASES)) {
            $query->where('market_bias', $bias);
        }

        if ($onlyRecorded) {
            $query->whereHas('recordedLevels');
        }

        $snapshots = $query->paginate(12)->withQueryString();

        if ($request->expectsJson()) {
            return response()->json([
                'snapshots' => $snapshots->getCollection()->map->toSummaryArray()->values()->all(),
                'meta' => [
                    'current_page' => $snapshots->currentPage(),
                    'last_page' => $snapshots->lastPage(),
                    'total' => $snapshots->total(),
                ],
            ]);
        }

        return view('trading-tool.expected-move.snapshots.index', [
            'snapshots' => $snapshots,
            'search' => $search,
            'selectedBias' => $bias,
            'onlyRecorded' => $onlyRecorded,
            'marketBiases' => ExpectedMoveSnapshot::MARKET_BIASES,
        ]);
    }

    public function store(
        StoreExpectedMoveSnapshotRequest $request,
        ExpectedMoveCalculator $calculator
    ): JsonResponse|RedirectResponse {
        $validated = $request->validated();
        $spot = (float) $validated['spot_price'];
        $ivPercent = (float) $validated['iv_percent'];
        $days = (int) $validated['days'];
        $decimals = (int) $validated['decimals'];
        $showExtremes = (bool) $validated['show_extremes'];

        $summary = $calculator->calculate($spot, $ivPercent, $days);
        $regimeKey = $calculator->regimeKey($ivPercent);
        $grid = $calculator->buildGrid($spot, $ivPercent, $days, $showExtremes);

        $draftBehaviors = [];
        foreach ($validated['levels'] ?? [] as $levelInput) {
            $key = $this->pctKey($levelInput['pct']);
            $draftBehaviors[$key] = [
                'behavior_status' => $levelInput['behavior_status'] ?? 'untested',
                'touched_session' => $this->nullableTrimmed($levelInput['touched_session'] ?? null),
                'behavior_note' => $this->nullableTrimmed($levelInput['behavior_note'] ?? null),
            ];
        }

        $snapshot = DB::transaction(function () use (
            $validated,
            $spot,
            $ivPercent,
            $days,
            $decimals,
            $showExtremes,
            $summary,
            $regimeKey,
            $grid,
            $draftBehaviors
        ) {
            $created = ExpectedMoveSnapshot::create([
                'user_id' => Auth::id(),
                'title' => $validated['title'],
                'symbol' => $validated['symbol'],
                'spot_price' => $spot,
                'iv_percent' => $ivPercent,
                'days' => $days,
                'decimals' => $decimals,
                'show_extremes' => $showExtremes,
                'expected_move' => $summary['expected_move'],
                'interval_size' => $summary['interval'],
                'regime_key' => $regimeKey,
                'session_date' => $validated['session_date'] ?? null,
                'market_bias' => $validated['market_bias'],
                'notes' => $this->nullableTrimmed($validated['notes'] ?? null),
            ]);

            $rows = array_map(function (array $level) use ($draftBehaviors) {
                $draft = $draftBehaviors[$this->pctKey($level['pct'])] ?? [
                    'behavior_status' => 'untested',
                    'touched_session' => null,
                    'behavior_note' => null,
                ];

                return [
                    'sort_order' => $level['sort_order'],
                    'pct' => $level['pct'],
                    'label' => $level['label'],
                    'sigma' => $level['sigma'],
                    'tier' => $level['tier'],
                    'price' => $level['price'],
                    'default_description' => $level['default_description'],
                    'behavior_status' => $draft['behavior_status'],
                    'touched_session' => $draft['touched_session'],
                    'behavior_note' => $draft['behavior_note'],
                ];
            }, $grid);

            $created->levels()->createMany($rows);

            return $created;
        });

        $snapshot->loadCount(['levels', 'recordedLevels'])->load('recordedLevels');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Level Expected Move berhasil disimpan.',
                'snapshot' => $snapshot->toSummaryArray(),
            ], 201);
        }

        return redirect()
            ->route('trading-tool.expected-move.snapshots.show', $snapshot)
            ->with('success', 'Level Expected Move berhasil disimpan.');
    }

    public function show(ExpectedMoveSnapshot $snapshot): View
    {
        abort_if($snapshot->user_id !== Auth::id(), 403);

        $snapshot->load('levels');

        return view('trading-tool.expected-move.snapshots.show', [
            'snapshot' => $snapshot,
            'marketBiases' => ExpectedMoveSnapshot::MARKET_BIASES,
            'behaviorStatuses' => ExpectedMoveLevel::BEHAVIOR_STATUSES,
            'initialDetailData' => [
                'snapshot' => $snapshot->toSummaryArray(),
                'levels' => $snapshot->levels
                    ->map(fn (ExpectedMoveLevel $level) => $level->toPayloadArray($snapshot->decimals))
                    ->values()
                    ->all(),
                'behaviorStatuses' => ExpectedMoveLevel::BEHAVIOR_STATUSES,
                'marketBiases' => ExpectedMoveSnapshot::MARKET_BIASES,
                'updateUrl' => route('trading-tool.expected-move.snapshots.update', $snapshot),
            ],
        ]);
    }

    public function update(
        UpdateExpectedMoveSnapshotRequest $request,
        ExpectedMoveSnapshot $snapshot
    ): JsonResponse|RedirectResponse {
        abort_if($snapshot->user_id !== Auth::id(), 403);

        $validated = $request->validated();

        DB::transaction(function () use ($snapshot, $validated) {
            $metadataFields = ['title', 'symbol', 'session_date', 'market_bias', 'notes'];
            $metadataUpdates = [];

            foreach ($metadataFields as $field) {
                if (array_key_exists($field, $validated)) {
                    $metadataUpdates[$field] = $field === 'notes'
                        ? $this->nullableTrimmed($validated[$field])
                        : $validated[$field];
                }
            }

            if ($metadataUpdates !== []) {
                $snapshot->update($metadataUpdates);
            }

            if (! empty($validated['levels'])) {
                $levelsById = $snapshot->levels()->get()->keyBy('id');

                foreach ($validated['levels'] as $levelInput) {
                    $level = $levelsById->get((int) $levelInput['id']);
                    if (! $level) {
                        continue;
                    }

                    $level->update([
                        'behavior_status' => $levelInput['behavior_status'],
                        'touched_session' => $this->nullableTrimmed($levelInput['touched_session'] ?? null),
                        'behavior_note' => $this->nullableTrimmed($levelInput['behavior_note'] ?? null),
                    ]);
                }
            }
        });

        $snapshot->refresh();
        $snapshot->loadCount(['levels', 'recordedLevels'])->load(['levels', 'recordedLevels']);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Perubahan catatan level berhasil disimpan.',
                'snapshot' => $snapshot->toSummaryArray(),
                'levels' => $snapshot->levels
                    ->map(fn (ExpectedMoveLevel $level) => $level->toPayloadArray($snapshot->decimals))
                    ->values()
                    ->all(),
            ]);
        }

        return redirect()
            ->route('trading-tool.expected-move.snapshots.show', $snapshot)
            ->with('success', 'Perubahan catatan level berhasil disimpan.');
    }

    public function updateLevel(
        UpdateExpectedMoveLevelRequest $request,
        ExpectedMoveSnapshot $snapshot,
        ExpectedMoveLevel $level
    ): JsonResponse|RedirectResponse {
        abort_if($snapshot->user_id !== Auth::id() || $level->snapshot_id !== $snapshot->id, 403);

        $validated = $request->validated();

        $level->update([
            'behavior_status' => $validated['behavior_status'],
            'touched_session' => $this->nullableTrimmed($validated['touched_session'] ?? null),
            'behavior_note' => $this->nullableTrimmed($validated['behavior_note'] ?? null),
        ]);

        $snapshot->loadCount(['levels', 'recordedLevels'])->load('recordedLevels');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Perilaku level '.$level->label.' tersimpan.',
                'level' => $level->fresh()->toPayloadArray($snapshot->decimals),
                'snapshot' => $snapshot->toSummaryArray(),
            ]);
        }

        return redirect()
            ->route('trading-tool.expected-move.snapshots.show', $snapshot)
            ->with('success', 'Perilaku level '.$level->label.' tersimpan.');
    }

    public function destroy(Request $request, ExpectedMoveSnapshot $snapshot): JsonResponse|RedirectResponse
    {
        abort_if($snapshot->user_id !== Auth::id(), 403);

        $snapshot->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Catatan level berhasil dihapus.',
            ]);
        }

        $redirectTo = $request->input('redirect_to') === 'archive'
            ? route('trading-tool.expected-move.snapshots.index')
            : route('trading-tool.expected-move.index');

        return redirect($redirectTo)
            ->with('success', 'Catatan level berhasil dihapus.');
    }

    private function pctKey(float|int|string $pct): string
    {
        return number_format((float) $pct, 1, '.', '');
    }

    private function nullableTrimmed(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
