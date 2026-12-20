<?php

namespace App\Services;

use App\Models\ExpectedMoveLevel;
use App\Models\ExpectedMoveSnapshot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Searches saved Expected Move snapshots and builds a multi-day (up to 5) comparison matrix.
 */
class ExpectedMoveComparisonService
{
    public const MAX_SLOTS = 5;

    public function availableSymbols(int $userId): array
    {
        return ExpectedMoveSnapshot::query()
            ->where('user_id', $userId)
            ->select('symbol')
            ->distinct()
            ->orderBy('symbol')
            ->pluck('symbol')
            ->all();
    }

    public function searchSnapshots(int $userId, string $search = '', string $symbol = 'all', int $limit = 24): array
    {
        $cleanSearch = trim($search);
        $cleanSymbol = strtoupper(trim($symbol));

        $query = ExpectedMoveSnapshot::query()
            ->where('user_id', $userId)
            ->withCount(['levels', 'recordedLevels'])
            ->with('recordedLevels')
            ->orderByDesc('session_date')
            ->orderByDesc('id');

        if ($cleanSymbol !== '' && $cleanSymbol !== 'ALL') {
            $query->where('symbol', $cleanSymbol);
        }

        if ($cleanSearch !== '') {
            $like = '%'.$cleanSearch.'%';
            $query->where(function (Builder $builder) use ($like) {
                $builder->where('title', 'like', $like)
                    ->orWhere('symbol', 'like', $like)
                    ->orWhere('notes', 'like', $like)
                    ->orWhere('spot_price', 'like', $like)
                    ->orWhere('session_date', 'like', $like)
                    ->orWhereHas('levels', function (Builder $levelQuery) use ($like) {
                        $levelQuery->where('behavior_note', 'like', $like)
                            ->orWhere('touched_session', 'like', $like)
                            ->orWhere('label', 'like', $like);
                    });
            });
        }

        return $query->limit(max(1, min($limit, 60)))
            ->get()
            ->map->toSummaryArray()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int|string>  $snapshotIds
     */
    public function compare(int $userId, array $snapshotIds, ?float $tolerance = null): array
    {
        $cleanIds = $this->sanitizeIds($snapshotIds);

        if ($cleanIds === []) {
            return $this->emptyComparison();
        }

        $found = ExpectedMoveSnapshot::query()
            ->where('user_id', $userId)
            ->whereIn('id', $cleanIds)
            ->with(['levels', 'recordedLevels'])
            ->withCount(['levels', 'recordedLevels'])
            ->get()
            ->keyBy('id');

        /** @var Collection<int, ExpectedMoveSnapshot> $snapshots */
        $snapshots = collect($cleanIds)
            ->map(fn (int $id) => $found->get($id))
            ->filter()
            ->values();

        if ($snapshots->isEmpty()) {
            return $this->emptyComparison();
        }

        $symbols = $snapshots->pluck('symbol')->unique()->values()->all();
        $isMixedSymbol = count($symbols) > 1;
        $primarySymbol = $symbols[0] ?? 'XAU/USD';
        $displayDecimals = max(2, (int) $snapshots->max('decimals'));
        $defaultTolerance = $this->defaultTolerance($snapshots, $displayDecimals);
        $effectiveTolerance = ($tolerance !== null && is_finite($tolerance) && $tolerance > 0)
            ? $tolerance
            : $defaultTolerance;

        return [
            'slots' => $snapshots->map(fn (ExpectedMoveSnapshot $snapshot, int $index) => $this->formatSlot($snapshot, $index))->all(),
            'symbols' => $symbols,
            'primary_symbol' => $primarySymbol,
            'is_mixed_symbol' => $isMixedSymbol,
            'decimals' => $displayDecimals,
            'default_tolerance' => $defaultTolerance,
            'effective_tolerance' => round($effectiveTolerance, $displayDecimals),
            'rows' => $this->buildGridRows($snapshots, $isMixedSymbol),
            'confluences' => $isMixedSymbol
                ? []
                : $this->detectConfluences($snapshots, $effectiveTolerance, $primarySymbol, $displayDecimals),
            'non_confluences' => ($isMixedSymbol || $snapshots->count() < 2)
                ? []
                : $this->detectNonConfluences($snapshots, $effectiveTolerance, $primarySymbol, $displayDecimals),
        ];
    }

    /**
     * @param  array<int, int|string>  $snapshotIds
     * @return array<int, int>
     */
    public function sanitizeIds(array $snapshotIds): array
    {
        $ids = [];

        foreach ($snapshotIds as $rawId) {
            if (! is_numeric($rawId)) {
                continue;
            }
            $id = (int) $rawId;
            if ($id > 0 && ! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
            if (count($ids) >= self::MAX_SLOTS) {
                break;
            }
        }

        return $ids;
    }

    private function emptyComparison(): array
    {
        return [
            'slots' => [],
            'symbols' => [],
            'primary_symbol' => 'XAU/USD',
            'is_mixed_symbol' => false,
            'decimals' => 2,
            'default_tolerance' => 2.5,
            'effective_tolerance' => 2.5,
            'rows' => [],
            'confluences' => [],
            'non_confluences' => [],
        ];
    }

    private function formatSlot(ExpectedMoveSnapshot $snapshot, int $index): array
    {
        $summary = $snapshot->toSummaryArray();
        $summary['slot_number'] = $index + 1;
        $summary['slot_label'] = 'H'.($index + 1);

        return $summary;
    }

    /**
     * @param  Collection<int, ExpectedMoveSnapshot>  $snapshots
     */
    private function buildGridRows(Collection $snapshots, bool $isMixedSymbol): array
    {
        $levelsBySnapshot = $snapshots->map(
            fn (ExpectedMoveSnapshot $snapshot) => $snapshot->levels->keyBy(fn (ExpectedMoveLevel $level) => $this->pctKey($level->pct))
        );

        $pctMeta = [];
        foreach ($snapshots as $snapshot) {
            foreach ($snapshot->levels as $level) {
                $key = $this->pctKey($level->pct);
                if (! isset($pctMeta[$key])) {
                    $pctMeta[$key] = [
                        'pct' => (float) $level->pct,
                        'label' => $level->label,
                        'sigma' => $level->sigma,
                        'tier' => $level->tier,
                        'default_description' => $level->default_description,
                    ];
                }
            }
        }

        uasort($pctMeta, fn (array $a, array $b) => $b['pct'] <=> $a['pct']);

        $rows = [];
        foreach ($pctMeta as $key => $meta) {
            $cells = [];
            $previousPrice = null;

            foreach ($snapshots as $slotIndex => $snapshot) {
                /** @var ExpectedMoveLevel|null $level */
                $level = $levelsBySnapshot[$slotIndex]->get($key);

                if (! $level) {
                    $cells[] = null;
                    $previousPrice = null;
                    continue;
                }

                $price = (float) $level->price;
                $delta = (! $isMixedSymbol && $previousPrice !== null) ? ($price - $previousPrice) : null;
                $previousPrice = $price;

                $payload = $level->toPayloadArray($snapshot->decimals);
                $payload['snapshot_id'] = $snapshot->id;
                $payload['delta'] = $delta;
                $payload['delta_formatted'] = $delta !== null ? $this->formatSignedDelta($delta, $snapshot->decimals) : null;

                $cells[] = $payload;
            }

            $rows[] = [
                'pct' => $meta['pct'],
                'label' => $meta['label'],
                'sigma' => $meta['sigma'],
                'tier' => $meta['tier'],
                'default_description' => $meta['default_description'],
                'cells' => $cells,
            ];
        }

        return $rows;
    }

    /**
     * Groups levels from at least two distinct selected snapshots whose prices fall within tolerance.
     *
     * @param  Collection<int, ExpectedMoveSnapshot>  $snapshots
     */
    private function detectConfluences(
        Collection $snapshots,
        float $tolerance,
        string $symbol,
        int $decimals
    ): array {
        $points = $this->collectLevelPoints($snapshots, $decimals);

        $clusters = [];
        $current = [];
        $clusterMinPrice = null;

        foreach ($points as $point) {
            if ($current === []) {
                $current[] = $point;
                $clusterMinPrice = $point['price'];
                continue;
            }

            if (($point['price'] - $clusterMinPrice) <= $tolerance) {
                $current[] = $point;
                continue;
            }

            $clusters[] = $current;
            $current = [$point];
            $clusterMinPrice = $point['price'];
        }

        if ($current !== []) {
            $clusters[] = $current;
        }

        $confluences = [];
        foreach ($clusters as $group) {
            $distinctSnapshots = collect($group)->pluck('snapshot_id')->unique()->count();
            if ($distinctSnapshots < 2) {
                continue;
            }

            $low = min(array_column($group, 'price'));
            $high = max(array_column($group, 'price'));
            $span = $high - $low;

            usort($group, fn (array $a, array $b) => $a['slot_number'] <=> $b['slot_number']);

            $summaryParts = array_map(
                fn (array $item) => $item['slot_label'].' ('.$item['date_label'].') '.$item['label'],
                $group
            );

            $tierScore = (int) array_sum(array_column($group, 'tier_score'));

            $lowFormatted = number_format($low, $decimals, '.', ',');
            $highFormatted = number_format($high, $decimals, '.', ',');

            $confluences[] = [
                'key' => md5(implode('|', array_map(fn ($i) => $i['snapshot_id'].':'.$i['pct'], $group))),
                'symbol' => $symbol,
                'decimals' => $decimals,
                'snapshot_count' => $distinctSnapshots,
                'level_count' => count($group),
                'tier_score' => $tierScore,
                'price_low' => $low,
                'price_high' => $high,
                'price_low_formatted' => $lowFormatted,
                'price_high_formatted' => $highFormatted,
                'price_low_raw' => number_format($low, $decimals, '.', ''),
                'price_high_raw' => number_format($high, $decimals, '.', ''),
                'range_formatted' => abs($span) < 1e-9 ? $lowFormatted : $lowFormatted.' – '.$highFormatted,
                'span_formatted' => number_format($span, $decimals, '.', ','),
                'summary' => Str::limit(implode(' · ', array_slice($summaryParts, 0, 5)), 160, ''),
                'suggested_title' => Str::limit('Konfluensi '.$distinctSnapshots.' Hari · '.$symbol, 120, ''),
                'items' => $group,
            ];
        }

        usort($confluences, function (array $a, array $b) {
            return [$b['snapshot_count'], $b['tier_score'], -$a['price_low']]
                <=> [$a['snapshot_count'], $a['tier_score'], -$b['price_low']];
        });

        return array_slice($confluences, 0, 12);
    }

    /**
     * Detects isolated levels whose nearest counterpart on another selected snapshot exceeds tolerance.
     *
     * @param  Collection<int, ExpectedMoveSnapshot>  $snapshots
     */
    private function detectNonConfluences(
        Collection $snapshots,
        float $tolerance,
        string $symbol,
        int $decimals
    ): array {
        $points = $this->collectLevelPoints($snapshots, $decimals);
        $count = count($points);
        if ($count === 0) {
            return [];
        }

        // Guard against IEEE-754 boundary rounding when comparing exact tolerance gaps.
        $epsilon = 10 ** (-($decimals + 4));
        $keyItems = [];
        $otherItems = [];

        foreach ($points as $index => $point) {
            $nearest = $this->findNearestOtherSnapshotPoint($points, $index, $count);
            if ($nearest === null) {
                continue;
            }

            $nearestDist = abs($point['price'] - $nearest['price']);
            if ($nearestDist <= ($tolerance + $epsilon)) {
                continue;
            }

            $nearestDistFormatted = number_format($nearestDist, $decimals, '.', ',');
            $item = [
                'key' => $point['snapshot_id'].':'.$this->pctKey($point['pct']),
                'symbol' => $symbol,
                'decimals' => $decimals,
                'snapshot_id' => $point['snapshot_id'],
                'snapshot_title' => $point['snapshot_title'],
                'slot_number' => $point['slot_number'],
                'slot_label' => $point['slot_label'],
                'date_label' => $point['date_label'],
                'pct' => $point['pct'],
                'label' => $point['label'],
                'tier' => $point['tier'],
                'tier_label' => $point['tier_label'],
                'tier_score' => $point['tier_score'],
                'is_key_level' => $point['is_key_level'],
                'price' => $point['price'],
                'price_formatted' => $point['price_formatted'],
                'raw_price' => $point['raw_price'],
                'nearest_distance' => $nearestDist,
                'nearest_distance_formatted' => $nearestDistFormatted,
                'nearest_summary' => $nearest['slot_label'].' ('.$nearest['date_label'].') '.$nearest['label'].' · '.$nearest['price_formatted'],
                'summary' => Str::limit($point['slot_label'].' ('.$point['date_label'].') '.$point['label'].' · Jarak '.$nearestDistFormatted.' dari '.$nearest['slot_label'].' '.$nearest['label'], 160, ''),
                'suggested_title' => Str::limit('Non-Konfluensi '.$point['slot_label'].' '.$point['label'].' · '.$symbol, 120, ''),
            ];

            if ($point['is_key_level']) {
                $keyItems[] = $item;
            } else {
                $otherItems[] = $item;
            }
        }

        $sorter = static fn (array $a, array $b) => [$b['tier_score'], $b['nearest_distance'], -$a['price']]
            <=> [$a['tier_score'], $a['nearest_distance'], -$b['price']];

        usort($keyItems, $sorter);
        usort($otherItems, $sorter);

        return array_merge(
            array_slice($keyItems, 0, 24),
            array_slice($otherItems, 0, 12),
        );
    }

    /**
     * Collects normalized level points across all snapshots sorted ascending by price.
     *
     * @param  Collection<int, ExpectedMoveSnapshot>  $snapshots
     * @return array<int, array<string, mixed>>
     */
    private function collectLevelPoints(Collection $snapshots, int $decimals): array
    {
        $points = [];

        foreach ($snapshots as $slotIndex => $snapshot) {
            $slotLabel = 'H'.($slotIndex + 1);
            $dateLabel = $snapshot->session_date?->translatedFormat('d M') ?? $snapshot->created_at?->format('d M') ?? $slotLabel;

            foreach ($snapshot->levels as $level) {
                $tierMeta = $this->tierMeta($level->tier);
                $points[] = [
                    'snapshot_id' => $snapshot->id,
                    'snapshot_title' => $snapshot->title,
                    'slot_number' => $slotIndex + 1,
                    'slot_label' => $slotLabel,
                    'date_label' => $dateLabel,
                    'pct' => (float) $level->pct,
                    'label' => $level->label,
                    'tier' => $level->tier,
                    'tier_label' => $tierMeta['label'],
                    'tier_score' => $tierMeta['score'],
                    'is_key_level' => in_array($level->tier, ['anchor', 'major', 'reaction'], true),
                    'price' => (float) $level->price,
                    'price_formatted' => $snapshot->formatPrice($level->price, $decimals),
                    'raw_price' => $snapshot->rawPrice($level->price, $decimals),
                    'behavior_status' => $level->behavior_status,
                    'behavior_label' => $level->behaviorMeta()['label'],
                    'behavior_badge_class' => $level->behaviorMeta()['badge_class'],
                ];
            }
        }

        usort($points, fn (array $a, array $b) => $a['price'] <=> $b['price']);

        return $points;
    }

    /**
     * Finds the closest price point belonging to a different snapshot around index in price-sorted points.
     *
     * @param  array<int, array<string, mixed>>  $points
     * @return array<string, mixed>|null
     */
    private function findNearestOtherSnapshotPoint(array $points, int $index, int $count): ?array
    {
        $snapshotId = $points[$index]['snapshot_id'];
        $price = $points[$index]['price'];

        $left = $index - 1;
        while ($left >= 0 && $points[$left]['snapshot_id'] === $snapshotId) {
            $left--;
        }

        $right = $index + 1;
        while ($right < $count && $points[$right]['snapshot_id'] === $snapshotId) {
            $right++;
        }

        $leftDist = $left >= 0 ? abs($price - $points[$left]['price']) : null;
        $rightDist = $right < $count ? abs($points[$right]['price'] - $price) : null;

        if ($leftDist === null && $rightDist === null) {
            return null;
        }
        if ($leftDist === null) {
            return $points[$right];
        }
        if ($rightDist === null) {
            return $points[$left];
        }

        return $leftDist <= $rightDist ? $points[$left] : $points[$right];
    }

    /**
     * Maps expected move tier identifiers to Indonesian display labels and priority weights.
     *
     * @return array{label: string, score: int}
     */
    private function tierMeta(string $tier): array
    {
        return match ($tier) {
            'anchor' => ['label' => 'Anchor', 'score' => 3],
            'major' => ['label' => 'Utama', 'score' => 3],
            'reaction' => ['label' => 'Reaksi', 'score' => 2],
            'extreme' => ['label' => 'Ekstrem', 'score' => 1],
            default => ['label' => 'Minor', 'score' => 1],
        };
    }

    /**
     * Scales default confluence tolerance to half an average 12.5% grid interval for the chosen snapshots.
     *
     * @param  Collection<int, ExpectedMoveSnapshot>  $snapshots
     */
    private function defaultTolerance(Collection $snapshots, int $decimals): float
    {
        $avgInterval = (float) $snapshots->avg(fn (ExpectedMoveSnapshot $snapshot) => (float) $snapshot->interval_size);
        $minStep = 10 ** (-max(2, $decimals));

        if ($avgInterval <= 0) {
            return max($minStep, round(2.5, $decimals));
        }

        return max($minStep, round($avgInterval * 0.5, $decimals));
    }

    private function formatSignedDelta(float $delta, int $decimals): string
    {
        $threshold = 0.5 * (10 ** (-$decimals));
        if (abs($delta) < $threshold) {
            return '0';
        }

        $sign = $delta > 0 ? '+' : '−';

        return $sign.number_format(abs($delta), $decimals, '.', ',');
    }

    private function pctKey(float|int|string $pct): string
    {
        return number_format((float) $pct, 1, '.', '');
    }
}
