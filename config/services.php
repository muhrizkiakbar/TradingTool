<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'market_intelligence' => [
        'gvz_url' => env('MARKET_GVZ_URL', 'https://cdn-api.cboe.com/api/global/us_indices/daily_prices/GVZ_History.csv'),
        'gvz_fallback_url' => env('MARKET_GVZ_FALLBACK_URL', 'https://query1.finance.yahoo.com/v8/finance/chart/%5EGVZ?interval=1d&range=2y'),
        'gold_open_url' => env('MARKET_GOLD_OPEN_URL', 'https://scanner.tradingview.com/symbol'),
        'gold_open_history_url' => env('MARKET_GOLD_OPEN_HISTORY_URL', 'https://fapi.binance.com/fapi/v1/klines?symbol=XAUUSDT&interval=1d&limit=365'),
        'gold_open_history_fallback_url' => env('MARKET_GOLD_OPEN_HISTORY_FALLBACK_URL', 'https://query1.finance.yahoo.com/v8/finance/chart/GC=F?interval=1d&range=1y'),
        'calendar_url' => env('MARKET_CALENDAR_URL', 'https://nfs.faireconomy.media/ff_calendar_thisweek.json'),
        'news_feeds' => [
            [
                'name' => 'MarketWatch',
                'site' => 'https://www.marketwatch.com/',
                'focus' => 'Saham dan ekonomi AS',
                'url' => env('MARKET_NEWS_MARKETWATCH_URL', 'https://feeds.content.dowjones.io/public/rss/mw_topstories'),
            ],
            [
                'name' => 'CNBC',
                'site' => 'https://www.cnbc.com/markets/',
                'focus' => 'Bursa global dan perusahaan',
                'url' => env('MARKET_NEWS_CNBC_URL', 'https://www.cnbc.com/id/100003114/device/rss/rss.html'),
            ],
            [
                'name' => 'Bloomberg Markets',
                'site' => 'https://www.bloomberg.com/markets',
                'focus' => 'Pasar global dan ekonomi makro',
                'url' => env('MARKET_NEWS_BLOOMBERG_URL', 'https://feeds.bloomberg.com/markets/news.rss'),
            ],
            [
                'name' => 'FXStreet',
                'site' => 'https://www.fxstreet.com/news',
                'focus' => 'Forex dan komoditas',
                'url' => env('MARKET_NEWS_FXSTREET_URL', 'https://www.fxstreet.com/rss/news'),
            ],
            [
                'name' => 'Investing.com',
                'site' => 'https://www.investing.com/news/forex-news',
                'focus' => 'Berita mata uang',
                'url' => env('MARKET_NEWS_INVESTING_URL', 'https://www.investing.com/rss/news_1.rss'),
            ],
            [
                'name' => 'CNBC Indonesia',
                'site' => 'https://www.cnbcindonesia.com/market',
                'focus' => 'IHSG, emiten, dan rupiah',
                'url' => env('MARKET_NEWS_CNBC_INDONESIA_URL', 'https://www.cnbcindonesia.com/market/rss'),
            ],
        ],
        'timezone' => env('MARKET_TIMEZONE', 'Asia/Makassar'),
        'cache_minutes' => (int) env('MARKET_CACHE_MINUTES', 10),
        'timeout_seconds' => (int) env('MARKET_HTTP_TIMEOUT', 8),
        'news_limit' => (int) env('MARKET_NEWS_LIMIT', 12),
    ],

];
