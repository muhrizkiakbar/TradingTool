<?php

namespace App\Services;

use App\Models\GoldMarketHistory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Throwable;
use UnexpectedValueException;

class GoldMarketService
{
    public function quotes(): array
    {
        return [
            'gvz' => $this->cached('gvz', fn () => $this->gvzClose()),
            'open' => $this->cached('open', fn () => $this->dailyOpen()),
        ];
    }

    /**
     * Returns latest quotes plus date-filterable historical GVZ and Daily Open records.
     */
    public function history(
        ?string $date = null,
        ?string $from = null,
        ?string $to = null,
        bool $onlyWithOpen = false,
        int $limit = 60
    ): array {
        $quotes = $this->quotes();
        $timezone = (string) config('services.market_intelligence.timezone', 'Asia/Makassar');
        $cleanDate = $this->normalizeDate($date);
        $cleanFrom = $this->normalizeDate($from);
        $cleanTo = $this->normalizeDate($to);

        if (! $this->historyTableExists()) {
            return $this->fallbackHistoryPayload($quotes, $timezone, $cleanDate, $cleanFrom, $cleanTo, $onlyWithOpen);
        }

        $this->syncCachedQuotes($quotes, $timezone);

        $latestDate = GoldMarketHistory::query()
            ->orderByDesc('market_date')
            ->value('market_date');
        $latestDateString = $latestDate ? CarbonImmutable::parse($latestDate)->format('Y-m-d') : now($timezone)->toDateString();
        $selectedDate = $cleanDate ?? $latestDateString;

        $selectedRecord = GoldMarketHistory::query()
            ->whereDate('market_date', $selectedDate)
            ->first();

        $nearestGvz = ($selectedRecord && $selectedRecord->gvz_value !== null)
            ? $selectedRecord
            : GoldMarketHistory::query()
                ->whereDate('market_date', '<=', $selectedDate)
                ->whereNotNull('gvz_value')
                ->orderByDesc('market_date')
                ->first();

        $recordsQuery = GoldMarketHistory::query()->orderByDesc('market_date');
        if ($cleanFrom !== null) {
            $recordsQuery->whereDate('market_date', '>=', $cleanFrom);
        }
        if ($cleanTo !== null) {
            $recordsQuery->whereDate('market_date', '<=', $cleanTo);
        }
        if ($onlyWithOpen) {
            $recordsQuery->whereNotNull('daily_open');
        }

        $totalMatching = (clone $recordsQuery)->count();
        $records = $recordsQuery
            ->limit(max(1, min($limit, 180)))
            ->get()
            ->map(fn (GoldMarketHistory $row) => $row->toArrayPayload($timezone))
            ->values()
            ->all();

        $minDate = GoldMarketHistory::query()->min('market_date');
        $maxDate = GoldMarketHistory::query()->max('market_date');

        return [
            'timezone' => $timezone,
            'selected_date' => $selectedDate,
            'filters' => [
                'date' => $cleanDate ?? '',
                'from' => $cleanFrom ?? '',
                'to' => $cleanTo ?? '',
                'only_open' => $onlyWithOpen,
            ],
            'gvz_stale' => (bool) ($quotes['gvz']['stale'] ?? false),
            'open_stale' => (bool) ($quotes['open']['stale'] ?? false),
            'selected' => $selectedRecord?->toArrayPayload($timezone),
            'nearest_gvz' => $nearestGvz?->toArrayPayload($timezone),
            'latest' => $this->formatLatestSummary($quotes, $timezone),
            'records' => $records,
            'total_records' => $totalMatching,
            'date_bounds' => [
                'min' => $minDate ? CarbonImmutable::parse($minDate)->format('Y-m-d') : null,
                'max' => $maxDate ? CarbonImmutable::parse($maxDate)->format('Y-m-d') : null,
            ],
        ];
    }

    private function cached(string $source, callable $fetch): array
    {
        $key = 'market-intelligence.gold.'.$source.'.v1';
        if (($cached = Cache::get($key)) !== null) {
            return $cached;
        }

        try {
            $quote = $fetch();
            $result = ['quote' => $quote, 'stale' => false];
            Cache::put($key.'.last-known', $quote, now()->addDays(7));
            Cache::put($key, $result, now()->addMinutes(max(1, (int) config('services.market_intelligence.cache_minutes', 10))));
        } catch (Throwable $exception) {
            report($exception);
            $quote = Cache::get($key.'.last-known');
            $result = ['quote' => $quote, 'stale' => $quote !== null];
            Cache::put($key, $result, now()->addMinute());
        }

        return $result;
    }

    private function gvzClose(): array
    {
        $csv = Http::timeout(config('services.market_intelligence.timeout_seconds', 8))->accept('text/csv')
            ->get(config('services.market_intelligence.gvz_url'))->throw()->body();
        $lines = preg_split('/\r\n|\r|\n/', trim($csv));
        $header = str_getcsv(ltrim(array_shift($lines), "\xEF\xBB\xBF"), escape: '');
        if (! in_array($header, [['DATE', 'GVZ'], ['DATE', 'CLOSE']], true)) {
            throw new UnexpectedValueException('Unexpected Cboe GVZ CSV header.');
        }

        // Cboe publishes this daily history oldest first. Keep recent observations for date filtering.
        $today = now('America/New_York')->toDateString();
        $validRows = [];
        foreach ($lines as $line) {
            [$date, $value] = array_pad(str_getcsv($line, escape: ''), 2, null);
            if (! $this->positive($value) || ! is_string($date)) {
                continue;
            }
            $asOf = \DateTimeImmutable::createFromFormat('!m/d/Y', $date, new \DateTimeZone('America/New_York'));
            if ($asOf && $asOf->format('m/d/Y') === $date && $asOf->format('Y-m-d') <= $today) {
                $validRows[] = [
                    'value' => (float) $value,
                    'as_of' => CarbonImmutable::instance($asOf),
                ];
            }
        }

        if ($validRows === []) {
            throw new UnexpectedValueException('No valid daily GVZ close.');
        }

        $this->persistGvzRows(array_slice($validRows, -365));

        return $validRows[array_key_last($validRows)];
    }

    private function dailyOpen(): array
    {
        // The scanner's unqualified open and time fields describe the same daily bar.
        $bar = Http::timeout(config('services.market_intelligence.timeout_seconds', 8))->acceptJson()
            ->get(config('services.market_intelligence.gold_open_url'), [
                'symbol' => 'OANDA:XAUUSD',
                'fields' => 'name,exchange,currency,open,time',
            ])->throw()->json();
        $time = $bar['time'] ?? null;
        if (($bar['name'] ?? null) !== 'XAUUSD' || ($bar['exchange'] ?? null) !== 'OANDA'
            || ($bar['currency'] ?? null) !== 'USD' || ! $this->positive($bar['open'] ?? null)
            || ! is_int($time) || $time <= 0 || $time > now()->timestamp) {
            throw new UnexpectedValueException('Missing or invalid OANDA:XAUUSD daily bar.');
        }

        $quote = ['value' => (float) $bar['open'], 'as_of' => CarbonImmutable::createFromTimestampUTC($time)];
        $this->persistDailyOpen($quote, (string) config('services.market_intelligence.timezone', 'Asia/Makassar'));

        return $quote;
    }

    private function persistGvzRows(array $rows): void
    {
        if (! $this->historyTableExists()) {
            return;
        }

        try {
            $now = now()->utc()->format('Y-m-d H:i:s');
            $payload = array_map(function (array $row) use ($now) {
                $date = $row['as_of']->format('Y-m-d');

                return [
                    'market_date' => $date,
                    'gvz_value' => $row['value'],
                    'gvz_as_of' => $date,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }, $rows);

            foreach (array_chunk($payload, 100) as $chunk) {
                GoldMarketHistory::query()->upsert(
                    $chunk,
                    ['market_date'],
                    ['gvz_value', 'gvz_as_of', 'updated_at']
                );
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function persistDailyOpen(array $quote, string $timezone): void
    {
        if (! $this->historyTableExists()) {
            return;
        }

        try {
            $now = now()->utc()->format('Y-m-d H:i:s');
            $marketDate = $quote['as_of']->setTimezone($timezone)->format('Y-m-d');

            GoldMarketHistory::query()->upsert(
                [[
                    'market_date' => $marketDate,
                    'daily_open' => $quote['value'],
                    'open_at' => $quote['as_of']->utc()->format('Y-m-d H:i:s'),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['market_date'],
                ['daily_open', 'open_at', 'updated_at']
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function syncCachedQuotes(array $quotes, string $timezone): void
    {
        $gvz = $quotes['gvz']['quote'] ?? null;
        if ($gvz && isset($gvz['value'], $gvz['as_of'])) {
            $exists = GoldMarketHistory::query()
                ->whereDate('market_date', $gvz['as_of']->format('Y-m-d'))
                ->whereNotNull('gvz_value')
                ->exists();
            if (! $exists) {
                $this->persistGvzRows([$gvz]);
            }
        }

        $open = $quotes['open']['quote'] ?? null;
        if ($open && isset($open['value'], $open['as_of'])) {
            $openDate = $open['as_of']->setTimezone($timezone)->format('Y-m-d');
            $exists = GoldMarketHistory::query()
                ->whereDate('market_date', $openDate)
                ->whereNotNull('daily_open')
                ->exists();
            if (! $exists) {
                $this->persistDailyOpen($open, $timezone);
            }
        }
    }

    private function formatLatestSummary(array $quotes, string $timezone): array
    {
        $gvz = $quotes['gvz']['quote'] ?? null;
        $open = $quotes['open']['quote'] ?? null;
        $openedAt = $open ? $open['as_of']->setTimezone($timezone)->locale('id') : null;

        return [
            'gvz_value' => $gvz['value'] ?? null,
            'gvz_formatted' => $gvz ? number_format((float) $gvz['value'], 2, ',', '.') : null,
            'gvz_raw' => $gvz ? $this->trimZeros(number_format((float) $gvz['value'], 4, '.', '')) : null,
            'gvz_as_of_display' => $gvz ? $gvz['as_of']->locale('id')->translatedFormat('j M Y') : null,
            'daily_open' => $open['value'] ?? null,
            'daily_open_formatted' => $open ? number_format((float) $open['value'], 3, ',', '.') : null,
            'daily_open_raw' => $open ? $this->trimZeros(number_format((float) $open['value'], 6, '.', '')) : null,
            'open_at_display' => $openedAt?->translatedFormat('j M Y · H:i T'),
        ];
    }

    private function fallbackHistoryPayload(
        array $quotes,
        string $timezone,
        ?string $date,
        ?string $from,
        ?string $to,
        bool $onlyWithOpen
    ): array {
        $latest = $this->formatLatestSummary($quotes, $timezone);
        $fallbackDate = $date ?? now($timezone)->toDateString();

        return [
            'timezone' => $timezone,
            'selected_date' => $fallbackDate,
            'filters' => [
                'date' => $date ?? '',
                'from' => $from ?? '',
                'to' => $to ?? '',
                'only_open' => $onlyWithOpen,
            ],
            'gvz_stale' => (bool) ($quotes['gvz']['stale'] ?? false),
            'open_stale' => (bool) ($quotes['open']['stale'] ?? false),
            'selected' => null,
            'nearest_gvz' => null,
            'latest' => $latest,
            'records' => [],
            'total_records' => 0,
            'date_bounds' => ['min' => null, 'max' => null],
        ];
    }

    private function historyTableExists(): bool
    {
        try {
            return Schema::hasTable('gold_market_histories');
        } catch (Throwable) {
            return false;
        }
    }

    private function normalizeDate(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
        if (! $parsed || $parsed->format('Y-m-d') !== $trimmed) {
            return null;
        }

        return $trimmed;
    }

    private function trimZeros(string $value): string
    {
        if (! str_contains($value, '.')) {
            return $value;
        }

        return rtrim(rtrim($value, '0'), '.');
    }

    private function positive(mixed $value): bool
    {
        return is_numeric($value) && is_finite((float) $value) && (float) $value > 0;
    }
}
