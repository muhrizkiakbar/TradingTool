<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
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

        // Cboe publishes this daily history oldest first. Read the last usable observation.
        $today = now('America/New_York')->toDateString();
        foreach (array_reverse($lines) as $line) {
            [$date, $value] = array_pad(str_getcsv($line, escape: ''), 2, null);
            if (! $this->positive($value) || ! is_string($date)) {
                continue;
            }
            $asOf = \DateTimeImmutable::createFromFormat('!m/d/Y', $date, new \DateTimeZone('America/New_York'));
            if ($asOf && $asOf->format('m/d/Y') === $date && $asOf->format('Y-m-d') <= $today) {
                return ['value' => (float) $value, 'as_of' => CarbonImmutable::instance($asOf)];
            }
        }

        throw new UnexpectedValueException('No valid daily GVZ close.');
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

        return ['value' => (float) $bar['open'], 'as_of' => CarbonImmutable::createFromTimestampUTC($time)];
    }

    private function positive(mixed $value): bool
    {
        return is_numeric($value) && is_finite((float) $value) && (float) $value > 0;
    }
}
