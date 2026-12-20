<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

class MarketIntelligenceService
{
    private const CALENDAR_CACHE_KEY = 'market-intelligence.calendar.v1';

    private const NEWS_CACHE_KEY = 'market-intelligence.news.v1';

    public function __construct(private readonly GoldMarketService $gold) {}

    public function dashboard(): array
    {
        $calendar = $this->calendar();
        $news = $this->news();

        return [
            'gold' => $this->gold->quotes(),
            'events' => $calendar['items'],
            'calendarAvailable' => $calendar['available'],
            'newsItems' => $news['items'],
            'newsSources' => config('services.market_intelligence.news_feeds', []),
            'newsAvailable' => $news['available'],
            'timezone' => config('services.market_intelligence.timezone', 'Asia/Makassar'),
            'updatedAt' => now(config('services.market_intelligence.timezone', 'Asia/Makassar')),
        ];
    }

    private function calendar(): array
    {
        try {
            $items = Cache::remember(
                self::CALENDAR_CACHE_KEY,
                now()->addMinutes((int) config('services.market_intelligence.cache_minutes', 10)),
                fn (): array => $this->fetchCalendar(),
            );

            Cache::put(self::CALENDAR_CACHE_KEY.'.last-known', $items, now()->addDays(2));

            return ['items' => $items, 'available' => true];
        } catch (Throwable $exception) {
            report($exception);
            $fallback = Cache::get(self::CALENDAR_CACHE_KEY.'.last-known', []);

            return ['items' => $fallback, 'available' => $fallback !== []];
        }
    }

    private function news(): array
    {
        try {
            $items = Cache::remember(
                self::NEWS_CACHE_KEY,
                now()->addMinutes((int) config('services.market_intelligence.cache_minutes', 10)),
                fn (): array => $this->fetchNews(),
            );

            Cache::put(self::NEWS_CACHE_KEY.'.last-known', $items, now()->addDays(2));

            return ['items' => $items, 'available' => true];
        } catch (Throwable $exception) {
            report($exception);
            $fallback = Cache::get(self::NEWS_CACHE_KEY.'.last-known', []);

            return ['items' => $fallback, 'available' => $fallback !== []];
        }
    }

    private function fetchCalendar(): array
    {
        $url = (string) config('services.market_intelligence.calendar_url');
        $this->assertHttpUrl($url);

        $payload = $this->request()->acceptJson()->get($url)->throw()->json();

        if (! is_array($payload)) {
            throw new \UnexpectedValueException('The economic calendar response is not a JSON array.');
        }

        $timezone = (string) config('services.market_intelligence.timezone', 'Asia/Makassar');
        $events = [];

        foreach ($payload as $item) {
            if (! is_array($item) || ! isset($item['title'], $item['date'])) {
                continue;
            }

            try {
                $startsAt = CarbonImmutable::parse((string) $item['date'])->setTimezone($timezone);
            } catch (Throwable) {
                continue;
            }

            $impact = Str::lower((string) ($item['impact'] ?? 'low'));
            $impact = in_array($impact, ['high', 'medium', 'low'], true) ? $impact : 'low';

            $events[] = [
                'title' => trim((string) $item['title']),
                'currency' => Str::upper(trim((string) ($item['country'] ?? '—'))),
                'impact' => $impact,
                'starts_at' => $startsAt,
                'forecast' => $this->cleanValue($item['forecast'] ?? null),
                'previous' => $this->cleanValue($item['previous'] ?? null),
            ];
        }

        usort($events, fn (array $left, array $right): int => $left['starts_at']->getTimestamp() <=> $right['starts_at']->getTimestamp());

        return $events;
    }

    private function fetchNews(): array
    {
        $feeds = config('services.market_intelligence.news_feeds', []);
        $items = [];
        $successfulFeeds = 0;
        $lastException = null;

        foreach ($feeds as $feed) {
            try {
                $url = (string) Arr::get($feed, 'url');
                $this->assertHttpUrl($url);
                $xml = $this->request()->accept('application/rss+xml, application/atom+xml, text/xml')->get($url)->throw()->body();
                $items = [...$items, ...$this->parseFeed($xml, (string) Arr::get($feed, 'name', 'Market News'))];
                $successfulFeeds++;
            } catch (Throwable $exception) {
                $lastException = $exception;
                report($exception);
            }
        }

        if ($successfulFeeds === 0 && $lastException !== null) {
            throw $lastException;
        }

        $items = collect($items)
            ->unique(fn (array $item): string => $item['url'] ?: $item['title'])
            ->sortByDesc(fn (array $item): int => $item['published_at']?->getTimestamp() ?? 0)
            ->take((int) config('services.market_intelligence.news_limit', 12))
            ->values()
            ->all();

        return $items;
    }

    private function parseFeed(string $xml, string $source): array
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $feed = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);

            if ($feed === false) {
                throw new \UnexpectedValueException("Unable to parse the {$source} news feed.");
            }

            $nodes = isset($feed->channel->item) ? $feed->channel->item : $feed->entry;
            $items = [];

            foreach ($nodes as $node) {
                $title = trim((string) $node->title);
                $url = $this->feedLink($node);

                if ($title === '' || $url === '') {
                    continue;
                }

                $publishedAt = null;
                $date = trim((string) ($node->pubDate ?: $node->published ?: $node->updated));

                if ($date !== '') {
                    try {
                        $publishedAt = CarbonImmutable::parse($date)
                            ->setTimezone((string) config('services.market_intelligence.timezone', 'Asia/Makassar'));
                    } catch (Throwable) {
                        $publishedAt = null;
                    }
                }

                $description = trim(strip_tags((string) ($node->description ?: $node->summary ?: $node->content)));

                $items[] = [
                    'title' => $title,
                    'url' => $url,
                    'summary' => Str::limit(preg_replace('/\s+/', ' ', $description) ?: '', 180),
                    'source' => $source,
                    'published_at' => $publishedAt,
                ];
            }

            return $items;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function feedLink(SimpleXMLElement $node): string
    {
        $url = trim((string) $node->link);

        if ($url === '' && isset($node->link['href'])) {
            $url = trim((string) $node->link['href']);
        }

        return filter_var($url, FILTER_VALIDATE_URL) && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
            ? $url
            : '';
    }

    private function request(): PendingRequest
    {
        return Http::timeout((int) config('services.market_intelligence.timeout_seconds', 8))
            ->retry(2, 250)
            ->withUserAgent('TradingTool/1.0');
    }

    private function assertHttpUrl(string $url): void
    {
        if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            throw new \InvalidArgumentException('Market intelligence source URL must use HTTP or HTTPS.');
        }
    }

    private function cleanValue(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : Str::limit($value, 40, '');
    }
}
