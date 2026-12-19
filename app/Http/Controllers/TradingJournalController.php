<?php

namespace App\Http\Controllers;

use App\Http\Requests\CloseTradingJournalRequest;
use App\Http\Requests\TradingJournalRequest;
use App\Models\ExpectedMoveSnapshot;
use App\Models\TradingJournal;
use App\Services\TradingJournalAnalytics;
use App\Services\TradingJournalCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TradingJournalController extends Controller
{
    public function index(Request $request, TradingJournalAnalytics $analytics): View
    {
        $userId = Auth::id();
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', 'all'),
            'outcome' => (string) $request->query('outcome', 'all'),
            'side' => (string) $request->query('side', 'all'),
            'strategy' => trim((string) $request->query('strategy', 'all')),
            'from' => (string) $request->query('from', ''),
            'to' => (string) $request->query('to', ''),
        ];

        $baseQuery = TradingJournal::query()
            ->where('user_id', $userId);

        $filteredQuery = (clone $baseQuery);
        $this->applyFilters($filteredQuery, $filters);

        $journals = (clone $filteredQuery)
            ->with('expectedMoveSnapshot:id,title,symbol,spot_price')
            ->orderByDesc('opened_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $summary = $analytics->summarize(clone $filteredQuery);

        $usedStrategies = TradingJournal::query()
            ->where('user_id', $userId)
            ->whereNotNull('strategy')
            ->where('strategy', '!=', '')
            ->distinct()
            ->orderBy('strategy')
            ->pluck('strategy')
            ->all();

        $expectedMoveSnapshots = ExpectedMoveSnapshot::query()
            ->where('user_id', $userId)
            ->latest()
            ->limit(25)
            ->get(['id', 'title', 'symbol', 'spot_price', 'session_date']);

        $prefill = $this->resolvePrefill($request, $userId);

        return view('trading-journals.index', [
            'journals' => $journals,
            'summary' => $summary,
            'filters' => $filters,
            'usedStrategies' => $usedStrategies,
            'expectedMoveSnapshots' => $expectedMoveSnapshots,
            'prefill' => $prefill,
            'options' => $this->formOptions(),
            'hasActiveFilters' => $this->hasActiveFilters($filters),
        ]);
    }

    public function store(
        TradingJournalRequest $request,
        TradingJournalCalculator $calculator
    ): RedirectResponse {
        $data = $this->prepareJournalPayload($request->validated(), $calculator);
        $data['user_id'] = Auth::id();

        TradingJournal::create($data);

        return redirect()
            ->route('trading-journals.index')
            ->with('success', 'Catatan trade berhasil disimpan.');
    }

    public function show(TradingJournal $tradingJournal): View
    {
        abort_if($tradingJournal->user_id !== Auth::id(), 403);

        $tradingJournal->load('expectedMoveSnapshot:id,title,symbol,spot_price,session_date');

        $expectedMoveSnapshots = ExpectedMoveSnapshot::query()
            ->where('user_id', Auth::id())
            ->latest()
            ->limit(25)
            ->get(['id', 'title', 'symbol', 'spot_price', 'session_date']);

        return view('trading-journals.show', [
            'journal' => $tradingJournal,
            'expectedMoveSnapshots' => $expectedMoveSnapshots,
            'options' => $this->formOptions(),
        ]);
    }

    public function update(
        TradingJournalRequest $request,
        TradingJournal $tradingJournal,
        TradingJournalCalculator $calculator
    ): RedirectResponse {
        abort_if($tradingJournal->user_id !== Auth::id(), 403);

        $data = $this->prepareJournalPayload($request->validated(), $calculator);
        $tradingJournal->update($data);

        return redirect()
            ->route('trading-journals.show', $tradingJournal)
            ->with('success', 'Catatan trade berhasil diperbarui.');
    }

    public function close(
        CloseTradingJournalRequest $request,
        TradingJournal $tradingJournal,
        TradingJournalCalculator $calculator
    ): RedirectResponse {
        abort_if($tradingJournal->user_id !== Auth::id(), 403);

        $validated = $request->validated();

        $merged = [
            'symbol' => $tradingJournal->symbol,
            'side' => $tradingJournal->side,
            'status' => 'closed',
            'entry_price' => $tradingJournal->entry_price,
            'stop_loss' => $tradingJournal->stop_loss,
            'take_profit' => $tradingJournal->take_profit,
            'exit_price' => $validated['exit_price'],
            'lot' => $tradingJournal->lot,
            'commission' => $validated['commission'] ?? 0,
        ];

        $metrics = $calculator->calculate($merged);

        $tradingJournal->update([
            'status' => 'closed',
            'exit_price' => $validated['exit_price'],
            'commission' => $validated['commission'] ?? 0,
            'closed_at' => $validated['closed_at'] ?? now(),
            'emotion' => $validated['emotion'] ?? $tradingJournal->emotion,
            'mistake_tags' => $validated['mistake_tags'] ?? $tradingJournal->mistake_tags,
            'evaluation_notes' => $validated['evaluation_notes'] ?? $tradingJournal->evaluation_notes,
            ...$metrics,
        ]);

        $outcomeLabel = $tradingJournal->outcomeMeta()['label'] ?? 'Closed';

        return redirect()
            ->route('trading-journals.index')
            ->with('success', "Trade {$tradingJournal->symbol} ditutup ({$outcomeLabel}).");
    }

    public function destroy(TradingJournal $tradingJournal): RedirectResponse
    {
        abort_if($tradingJournal->user_id !== Auth::id(), 403);

        $tradingJournal->delete();

        return redirect()
            ->route('trading-journals.index')
            ->with('success', 'Catatan trade berhasil dihapus.');
    }

    private function prepareJournalPayload(array $validated, TradingJournalCalculator $calculator): array
    {
        if (! empty($validated['expected_move_snapshot_id'])) {
            $snapshot = ExpectedMoveSnapshot::query()->find($validated['expected_move_snapshot_id']);
            abort_if(! $snapshot || $snapshot->user_id !== Auth::id(), 403);
        }

        if ($validated['status'] !== 'closed') {
            $validated['exit_price'] = null;
            $validated['closed_at'] = null;
        } else {
            $validated['closed_at'] = $validated['closed_at'] ?? now();
        }

        $validated['opened_at'] = $validated['opened_at'] ?? now();

        $metrics = $calculator->calculate($validated);

        return [
            ...$validated,
            ...$metrics,
        ];
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters['q'] !== '') {
            $like = '%'.$filters['q'].'%';
            $query->where(function (Builder $sub) use ($like) {
                $sub->where('symbol', 'like', $like)
                    ->orWhere('strategy', 'like', $like)
                    ->orWhere('session', 'like', $like)
                    ->orWhere('entry_reason', 'like', $like)
                    ->orWhere('evaluation_notes', 'like', $like)
                    ->orWhere('confluences', 'like', $like)
                    ->orWhere('mistake_tags', 'like', $like);
            });
        }

        if ($filters['status'] !== 'all' && array_key_exists($filters['status'], TradingJournal::STATUSES)) {
            $query->where('status', $filters['status']);
        }

        if ($filters['outcome'] !== 'all' && array_key_exists($filters['outcome'], TradingJournal::OUTCOMES)) {
            $query->where('outcome', $filters['outcome']);
        }

        if ($filters['side'] !== 'all' && array_key_exists($filters['side'], TradingJournal::SIDES)) {
            $query->where('side', $filters['side']);
        }

        if ($filters['strategy'] !== 'all' && $filters['strategy'] !== '') {
            $query->where('strategy', $filters['strategy']);
        }

        if ($filters['from'] !== '') {
            $query->whereDate('opened_at', '>=', $filters['from']);
        }

        if ($filters['to'] !== '') {
            $query->whereDate('opened_at', '<=', $filters['to']);
        }
    }

    private function hasActiveFilters(array $filters): bool
    {
        return $filters['q'] !== ''
            || $filters['status'] !== 'all'
            || $filters['outcome'] !== 'all'
            || $filters['side'] !== 'all'
            || ($filters['strategy'] !== 'all' && $filters['strategy'] !== '')
            || $filters['from'] !== ''
            || $filters['to'] !== '';
    }

    private function resolvePrefill(Request $request, int $userId): array
    {
        $prefill = [
            'symbol' => $request->query('symbol', 'XAU/USD'),
            'side' => $request->query('side', 'buy'),
            'status' => $request->query('status', 'open'),
            'entry_price' => $request->query('entry_price', ''),
            'strategy' => $request->query('strategy', ''),
            'expected_move_snapshot_id' => '',
            'opened' => $request->boolean('new'),
        ];

        $snapshotId = $request->query('expected_move_snapshot_id');
        if ($snapshotId !== null && $snapshotId !== '') {
            $snapshot = ExpectedMoveSnapshot::query()->find($snapshotId);
            if ($snapshot) {
                abort_if($snapshot->user_id !== $userId, 403);
                $prefill['expected_move_snapshot_id'] = (string) $snapshot->id;
                $prefill['symbol'] = $snapshot->symbol;
                $prefill['strategy'] = $prefill['strategy'] ?: 'Expected Move';
                $prefill['opened'] = true;
            }
        }

        return $prefill;
    }

    private function formOptions(): array
    {
        return [
            'sides' => TradingJournal::SIDES,
            'statuses' => TradingJournal::STATUSES,
            'outcomes' => TradingJournal::OUTCOMES,
            'timeframes' => TradingJournal::TIMEFRAMES,
            'sessions' => TradingJournal::SESSIONS,
            'emotions' => TradingJournal::EMOTIONS,
            'symbolPresets' => TradingJournal::SYMBOL_PRESETS,
            'strategyPresets' => TradingJournal::STRATEGY_PRESETS,
            'confluenceSuggestions' => TradingJournal::CONFLUENCE_SUGGESTIONS,
            'mistakeSuggestions' => TradingJournal::MISTAKE_SUGGESTIONS,
        ];
    }
}
