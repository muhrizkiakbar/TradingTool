<?php

namespace App\Services;

use App\Models\GvzHistory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Throwable;
use UnexpectedValueException;

class GoldMarketService
{
    private const MAX_HISTORY_DAYS = 730;

    private const GVZ_SERIES_CACHE_KEY = 'market-intelligence.gold.gvz-series.v2';

    private const OANDA_OPEN_SERIES_CACHE_KEY = 'market-intelligence.gold.oanda-open-series.v1';

    public function quotes(): array
    {
        return [
            'gvz' => $this->cached('gvz', fn () => $this->gvzClose()),
            'open' => $this->cached('open', fn () => $this->dailyOpen()),
        ];
    }

    /**
     * Combines imported/external GVZ history with OANDA:XAUUSD daily opens from TradingView.
     */
    public function history(
        ?string $date = null,
        ?string $from = null,
        ?string $to = null,
        bool $onlyWithOpen = false,
        int $limit = 90
    ): array {
        $quotes = $this->quotes();
        $timezone = (string) config('services.market_intelligence.timezone', 'Asia/Makassar');
        $cleanDate = $this->normalizeDate($date);
        $cleanFrom = $this->normalizeDate($from);
        $cleanTo = $this->normalizeDate($to);

        $gvzSeriesResult = $this->gvzSeries($timezone);
        $openSeriesResult = $this->oandaOpenSeries($timezone);
        $importedGvz = $this->importedGvzSeries($cleanFrom, $cleanTo, $cleanDate);

        $gvzSeries = $gvzSeriesResult['quote'] ?? [];
        $gvzSources = [];
        foreach (array_keys($gvzSeries) as $d) {
            $gvzSources[$d] = 'Eksternal';
        }
        $openSeries = $openSeriesResult['quote'] ?? [];

        // Ensure the latest quotes from quotes() are always represented in the merged timeline.
        if (isset($quotes['gvz']['quote']['value'], $quotes['gvz']['quote']['as_of'])) {
            $gvzDate = $quotes['gvz']['quote']['as_of']->format('Y-m-d');
            $gvzSeries[$gvzDate] = (float) $quotes['gvz']['quote']['value'];
            $gvzSources[$gvzDate] = 'Eksternal';
        }

        // Imported CSV rows take precedence for dates stored in gvz_histories.
        foreach ($importedGvz['rows'] as $d => $val) {
            $gvzSeries[$d] = $val;
            $gvzSources[$d] = 'CSV';
        }

        if (isset($quotes['open']['quote']['value'], $quotes['open']['quote']['as_of'])) {
            $openAt = $quotes['open']['quote']['as_of'];
            $openDate = $openAt->setTimezone($timezone)->format('Y-m-d');
            $openSeries[$openDate] = [
                'open' => (float) $quotes['open']['quote']['value'],
                'open_at' => $openAt,
                'source' => 'OANDA',
            ];
        }

        $allDates = array_values(array_unique(array_merge(array_keys($gvzSeries), array_keys($openSeries))));
        rsort($allDates, SORT_STRING);

        $selectedDate = $cleanDate ?? ($allDates[0] ?? now($timezone)->toDateString());

        $mergedByDate = [];
        foreach ($allDates as $d) {
            $mergedByDate[$d] = $this->formatHistoryRow(
                $d,
                $gvzSeries[$d] ?? null,
                $gvzSources[$d] ?? null,
                $openSeries[$d] ?? null,
                $timezone
            );
        }

        $selectedRecord = $mergedByDate[$selectedDate] ?? null;

        $nearestGvz = ($selectedRecord && $selectedRecord['gvz_raw'] !== null)
            ? $selectedRecord
            : $this->findNearestGvz($allDates, $mergedByDate, $selectedDate);

        $filtered = [];
        foreach ($allDates as $d) {
            if ($cleanFrom !== null && $d < $cleanFrom) {
                continue;
            }
            if ($cleanTo !== null && $d > $cleanTo) {
                continue;
            }
            $row = $mergedByDate[$d];
            if ($onlyWithOpen && $row['daily_open_raw'] === null) {
                continue;
            }
            $filtered[] = $row;
        }

        $totalMatching = count($filtered);
        $records = array_slice($filtered, 0, max(1, min($limit, 365)));

        return [
            'timezone' => $timezone,
            'selected_date' => $selectedDate,
            'filters' => [
                'date' => $cleanDate ?? '',
                'from' => $cleanFrom ?? '',
                'to' => $cleanTo ?? '',
                'only_open' => $onlyWithOpen,
            ],
            'gvz_stale' => (bool) ($quotes['gvz']['stale'] ?? false) || (bool) ($gvzSeriesResult['stale'] ?? false),
            'open_stale' => (bool) ($quotes['open']['stale'] ?? false),
            'open_history_stale' => (bool) ($openSeriesResult['stale'] ?? false),
            'gvz_imported_count' => $importedGvz['count'],
            'selected' => $selectedRecord,
            'nearest_gvz' => $nearestGvz,
            'latest' => $this->formatLatestSummary($quotes, $timezone),
            'records' => $records,
            'total_records' => $totalMatching,
            'date_bounds' => [
                'min' => $allDates !== [] ? $allDates[array_key_last($allDates)] : null,
                'max' => $allDates[0] ?? null,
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

    private function gvzSeries(string $timezone): array
    {
        if (($cached = Cache::get(self::GVZ_SERIES_CACHE_KEY)) !== null) {
            return $cached;
        }

        // Fetch directly so a pre-existing single-quote cache in gvz.v1 cannot starve history.
        try {
            $latest = $this->gvzClose();
            $ttl = now()->addMinutes(max(1, (int) config('services.market_intelligence.cache_minutes', 10)));
            Cache::put('market-intelligence.gold.gvz.v1.last-known', $latest, now()->addDays(7));
            Cache::put('market-intelligence.gold.gvz.v1', ['quote' => $latest, 'stale' => false], $ttl);

            if (($populated = Cache::get(self::GVZ_SERIES_CACHE_KEY)) !== null) {
                return $populated;
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        $fallbackUrl = trim((string) config('services.market_intelligence.gvz_fallback_url', ''));
        if ($fallbackUrl !== '') {
            try {
                $series = $this->fetchYahooSeries($fallbackUrl, 'America/New_York', 'close');
                $ttl = now()->addMinutes(max(1, (int) config('services.market_intelligence.cache_minutes', 10)));
                $result = ['quote' => $series, 'stale' => false];
                Cache::put(self::GVZ_SERIES_CACHE_KEY.'.last-known', $series, now()->addDays(7));
                Cache::put(self::GVZ_SERIES_CACHE_KEY, $result, $ttl);

                return $result;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $lastKnown = Cache::get(self::GVZ_SERIES_CACHE_KEY.'.last-known');

        return ['quote' => is_array($lastKnown) ? $lastKnown : [], 'stale' => is_array($lastKnown)];
    }

    private function oandaOpenSeries(string $timezone): array
    {
        if (($cached = Cache::get(self::OANDA_OPEN_SERIES_CACHE_KEY)) !== null) {
            return $cached;
        }

        // Fetch directly so a pre-existing single-quote cache in open.v1 still populates OANDA[1..2] bars.
        try {
            $latest = $this->dailyOpen($timezone);
            $ttl = now()->addMinutes(max(1, (int) config('services.market_intelligence.cache_minutes', 10)));
            Cache::put('market-intelligence.gold.open.v1.last-known', $latest, now()->addDays(7));
            Cache::put('market-intelligence.gold.open.v1', ['quote' => $latest, 'stale' => false], $ttl);

            if (($populated = Cache::get(self::OANDA_OPEN_SERIES_CACHE_KEY)) !== null) {
                return $populated;
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        $lastKnown = Cache::get(self::OANDA_OPEN_SERIES_CACHE_KEY.'.last-known');

        return ['quote' => is_array($lastKnown) ? $lastKnown : [], 'stale' => is_array($lastKnown)];
    }

    private function gvzClose(): array
    {
        $csv = Http::timeout(config('services.market_intelligence.timeout_seconds', 8))
            ->accept('text/csv')
            ->withUserAgent('Mozilla/5.0 (compatible; TradingTool/1.0)')
            ->get(config('services.market_intelligence.gvz_url'))
            ->throw()
            ->body();

        $lines = preg_split('/\r\n|\r|\n/', trim($csv));
        $header = str_getcsv(ltrim((string) array_shift($lines), "\xEF\xBB\xBF"), escape: '');
        if (! in_array($header, [['DATE', 'GVZ'], ['DATE', 'CLOSE']], true)) {
            throw new UnexpectedValueException('Unexpected Cboe GVZ CSV header.');
        }

        // Cboe publishes this daily history oldest first. Keep recent observations for date filtering.
        $today = now('America/New_York')->toDateString();
        $series = [];
        $latest = null;

        foreach ($lines as $line) {
            [$date, $value] = array_pad(str_getcsv($line, escape: ''), 2, null);
            if (! $this->positive($value) || ! is_string($date)) {
                continue;
            }
            $asOf = \DateTimeImmutable::createFromFormat('!m/d/Y', $date, new \DateTimeZone('America/New_York'));
            if ($asOf && $asOf->format('m/d/Y') === $date && $asOf->format('Y-m-d') <= $today) {
                $isoDate = $asOf->format('Y-m-d');
                $floatVal = (float) $value;
                $series[$isoDate] = $floatVal;
                $latest = ['value' => $floatVal, 'as_of' => CarbonImmutable::instance($asOf)];
            }
        }

        if ($latest === null) {
            throw new UnexpectedValueException('No valid daily GVZ close.');
        }

        ksort($series, SORT_STRING);
        if (count($series) > self::MAX_HISTORY_DAYS) {
            $series = array_slice($series, -self::MAX_HISTORY_DAYS, null, true);
        }

        $ttl = now()->addMinutes(max(1, (int) config('services.market_intelligence.cache_minutes', 10)));
        Cache::put(self::GVZ_SERIES_CACHE_KEY.'.last-known', $series, now()->addDays(7));
        Cache::put(self::GVZ_SERIES_CACHE_KEY, ['quote' => $series, 'stale' => false], $ttl);

        return $latest;
    }

    private function dailyOpen(?string $timezone = null): array
    {
        $tz = $timezone ?? (string) config('services.market_intelligence.timezone', 'Asia/Makassar');

        // TradingView's /symbol scanner returns today's bar plus up to two previous daily bars (open[1], open[2]).
        $bar = Http::timeout(config('services.market_intelligence.timeout_seconds', 8))->acceptJson()
            ->get(config('services.market_intelligence.gold_open_url'), [
                'symbol' => 'OANDA:XAUUSD',
                'fields' => 'name,exchange,currency,open,time,open[1],time[1],open[2],time[2]',
            ])->throw()->json();
        $time = $bar['time'] ?? null;
        if (($bar['name'] ?? null) !== 'XAUUSD' || ($bar['exchange'] ?? null) !== 'OANDA'
            || ($bar['currency'] ?? null) !== 'USD' || ! $this->positive($bar['open'] ?? null)
            || ! is_int($time) || $time <= 0 || $time > now()->timestamp) {
            throw new UnexpectedValueException('Missing or invalid OANDA:XAUUSD daily bar.');
        }

        $latest = ['value' => (float) $bar['open'], 'as_of' => CarbonImmutable::createFromTimestampUTC($time)];
        $series = [];

        foreach ([['open', 'time'], ['open[1]', 'time[1]'], ['open[2]', 'time[2]']] as [$openField, $timeField]) {
            $barOpen = $bar[$openField] ?? null;
            $barTime = $bar[$timeField] ?? null;
            if (! $this->positive($barOpen) || ! is_int($barTime) || $barTime <= 0 || $barTime > now()->timestamp) {
                continue;
            }

            $dt = CarbonImmutable::createFromTimestampUTC($barTime);
            $dateStr = $dt->setTimezone($tz)->format('Y-m-d');
            $series[$dateStr] = [
                'open' => (float) $barOpen,
                'open_at' => $dt,
                'source' => 'OANDA',
            ];
        }

        if ($series !== []) {
            ksort($series, SORT_STRING);
            $ttl = now()->addMinutes(max(1, (int) config('services.market_intelligence.cache_minutes', 10)));
            Cache::put(self::OANDA_OPEN_SERIES_CACHE_KEY.'.last-known', $series, now()->addDays(7));
            Cache::put(self::OANDA_OPEN_SERIES_CACHE_KEY, ['quote' => $series, 'stale' => false], $ttl);
        }

        return $latest;
    }

    /**
     * @return array<string, float>
     */
    private function fetchYahooSeries(string $url, string $timezone, string $field = 'close'): array
    {
        $payload = Http::timeout(config('services.market_intelligence.timeout_seconds', 8))
            ->acceptJson()
            ->withUserAgent('Mozilla/5.0 (compatible; TradingTool/1.0)')
            ->get($url)
            ->throw()
            ->json();

        $result = $payload['chart']['result'][0] ?? null;
        $timestamps = $result['timestamp'] ?? null;
        $values = $result['indicators']['quote'][0][$field] ?? null;

        if (! is_array($timestamps) || ! is_array($values)) {
            throw new UnexpectedValueException('Unexpected Yahoo Finance chart JSON.');
        }

        $series = [];
        foreach ($timestamps as $idx => $ts) {
            $val = $values[$idx] ?? null;
            if (! is_int($ts) || $ts <= 0 || ! $this->positive($val)) {
                continue;
            }

            $dt = CarbonImmutable::createFromTimestampUTC($ts);
            $dateStr = $dt->setTimezone($timezone)->format('Y-m-d');
            $series[$dateStr] = (float) $val;
        }

        if ($series === []) {
            throw new UnexpectedValueException('No valid Yahoo Finance historical bars.');
        }

        ksort($series, SORT_STRING);
        if (count($series) > self::MAX_HISTORY_DAYS) {
            $series = array_slice($series, -self::MAX_HISTORY_DAYS, null, true);
        }

        return $series;
    }

    /**
     * @return array{rows: array<string, float>, count: int}
     */
    private function importedGvzSeries(?string $from, ?string $to, ?string $selectedDate): array
    {
        try {
            if (! Schema::hasTable('gvz_histories')) {
                return ['rows' => [], 'count' => 0];
            }

            $totalCount = GvzHistory::query()->count();
            if ($totalCount === 0) {
                return ['rows' => [], 'count' => 0];
            }

            $query = GvzHistory::query()->orderByDesc('market_date');
            if ($from !== null) {
                $query->whereDate('market_date', '>=', $from);
            }
            if ($to !== null) {
                $query->whereDate('market_date', '<=', $to);
            }

            $rows = [];
            foreach ($query->limit(self::MAX_HISTORY_DAYS)->get() as $item) {
                $rows[$item->market_date->format('Y-m-d')] = (float) $item->gvz_value;
            }

            if ($selectedDate !== null && ! isset($rows[$selectedDate])) {
                $extra = GvzHistory::query()
                    ->whereDate('market_date', '<=', $selectedDate)
                    ->orderByDesc('market_date')
                    ->limit(2)
                    ->get();

                foreach ($extra as $item) {
                    $rows[$item->market_date->format('Y-m-d')] = (float) $item->gvz_value;
                }
            }

            return ['rows' => $rows, 'count' => $totalCount];
        } catch (Throwable $exception) {
            report($exception);

            return ['rows' => [], 'count' => 0];
        }
    }

    private function formatHistoryRow(string $date, ?float $gvz, ?string $gvzSource, ?array $openEntry, string $timezone): array
    {
        $dateObj = CarbonImmutable::createFromFormat('!Y-m-d', $date, $timezone);
        $open = $openEntry['open'] ?? null;
        $openAt = isset($openEntry['open_at']) && $openEntry['open_at'] instanceof CarbonImmutable
            ? $openEntry['open_at']->setTimezone($timezone)->locale('id')
            : null;
        $dateDisplay = $dateObj ? $dateObj->locale('id')->translatedFormat('j M Y') : $date;

        return [
            'date' => $date,
            'date_display' => $dateDisplay,
            'gvz_value' => $gvz,
            'gvz_formatted' => $gvz !== null ? number_format($gvz, 2, ',', '.') : null,
            'gvz_raw' => $gvz !== null ? $this->trimZeros(number_format($gvz, 4, '.', '')) : null,
            'gvz_source' => $gvz !== null ? $gvzSource : null,
            'gvz_as_of' => $gvz !== null ? $date : null,
            'gvz_as_of_display' => $gvz !== null ? $dateDisplay : null,
            'daily_open' => $open,
            'daily_open_formatted' => $open !== null ? number_format((float) $open, 3, ',', '.') : null,
            'daily_open_raw' => $open !== null ? $this->trimZeros(number_format((float) $open, 6, '.', '')) : null,
            'open_source' => $openEntry['source'] ?? null,
            'open_at_iso' => $openAt?->toIso8601String(),
            'open_at_display' => $openAt?->translatedFormat('j M Y · H:i T')
                ?? ($open !== null && isset($openEntry['source']) ? $dateDisplay.' · '.$openEntry['source'] : null),
        ];
    }

    private function findNearestGvz(array $allDatesDesc, array $mergedByDate, string $selectedDate): ?array
    {
        foreach ($allDatesDesc as $d) {
            if ($d <= $selectedDate && ($mergedByDate[$d]['gvz_raw'] ?? null) !== null) {
                return $mergedByDate[$d];
            }
        }

        return null;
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
