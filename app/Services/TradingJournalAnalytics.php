<?php

namespace App\Services;

use App\Models\TradingJournal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TradingJournalAnalytics
{
    public function summarize(Builder $query): array
    {
        $records = (clone $query)->get([
            'id',
            'status',
            'outcome',
            'strategy',
            'session',
            'pips',
            'realized_r',
            'net_pnl',
            'mistake_tags',
        ]);

        $closed = $records->where('status', 'closed')->values();
        $closedCount = $closed->count();
        $wins = $closed->where('outcome', 'win')->count();
        $losses = $closed->where('outcome', 'loss')->count();
        $breakevens = $closed->where('outcome', 'breakeven')->count();

        $netPnl = round((float) $closed->sum(fn (TradingJournal $j) => (float) ($j->net_pnl ?? 0)), 2);
        $totalPips = round((float) $closed->sum(fn (TradingJournal $j) => (float) ($j->pips ?? 0)), 2);

        $withR = $closed->filter(fn (TradingJournal $j) => $j->realized_r !== null);
        $totalR = round((float) $withR->sum(fn (TradingJournal $j) => (float) $j->realized_r), 2);
        $avgR = $withR->isNotEmpty() ? round($totalR / $withR->count(), 2) : null;

        $grossWins = (float) $closed->filter(fn (TradingJournal $j) => (float) ($j->net_pnl ?? 0) > 0)
            ->sum(fn (TradingJournal $j) => (float) $j->net_pnl);
        $grossLossesAbs = abs((float) $closed->filter(fn (TradingJournal $j) => (float) ($j->net_pnl ?? 0) < 0)
            ->sum(fn (TradingJournal $j) => (float) $j->net_pnl));

        $profitFactor = $grossLossesAbs > 0
            ? round($grossWins / $grossLossesAbs, 2)
            : null;

        return [
            'total_count' => $records->count(),
            'plan_count' => $records->where('status', 'plan')->count(),
            'open_count' => $records->where('status', 'open')->count(),
            'closed_count' => $closedCount,
            'cancelled_count' => $records->where('status', 'cancelled')->count(),
            'wins' => $wins,
            'losses' => $losses,
            'breakevens' => $breakevens,
            'win_rate' => $closedCount > 0 ? round(($wins / $closedCount) * 100, 1) : null,
            'net_pnl' => $netPnl,
            'total_pips' => $totalPips,
            'total_r' => $totalR,
            'avg_r' => $avgR,
            'profit_factor' => $profitFactor,
            'by_strategy' => $this->groupClosedPerformance(
                $closed,
                fn (TradingJournal $j) => trim((string) $j->strategy) !== '' ? trim((string) $j->strategy) : 'Tanpa Label Strategi'
            ),
            'by_session' => $this->groupClosedPerformance(
                $closed,
                fn (TradingJournal $j) => $j->sessionLabel() ?? 'Tidak Dicatat'
            ),
            'top_mistakes' => $this->aggregateMistakes($records),
        ];
    }

    private function groupClosedPerformance(Collection $closed, callable $groupKeyResolver): array
    {
        return $closed
            ->groupBy($groupKeyResolver)
            ->map(function (Collection $items, string $label) {
                $count = $items->count();
                $wins = $items->where('outcome', 'win')->count();
                $netPnl = round((float) $items->sum(fn (TradingJournal $j) => (float) ($j->net_pnl ?? 0)), 2);
                $totalR = round((float) $items->filter(fn (TradingJournal $j) => $j->realized_r !== null)
                    ->sum(fn (TradingJournal $j) => (float) $j->realized_r), 2);

                return [
                    'label' => $label,
                    'count' => $count,
                    'wins' => $wins,
                    'win_rate' => $count > 0 ? round(($wins / $count) * 100, 1) : 0.0,
                    'net_pnl' => $netPnl,
                    'total_r' => $totalR,
                ];
            })
            ->sortByDesc('count')
            ->values()
            ->all();
    }

    private function aggregateMistakes(Collection $records): array
    {
        $counts = [];

        foreach ($records as $record) {
            foreach ($record->mistake_tags ?? [] as $tag) {
                $clean = trim((string) $tag);
                if ($clean === '') {
                    continue;
                }
                $counts[$clean] = ($counts[$clean] ?? 0) + 1;
            }
        }

        arsort($counts);

        $result = [];
        foreach (array_slice($counts, 0, 8, true) as $tag => $count) {
            $result[] = [
                'tag' => $tag,
                'count' => $count,
            ];
        }

        return $result;
    }
}
