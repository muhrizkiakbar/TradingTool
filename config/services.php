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
        'calendar_url' => env('MARKET_CALENDAR_URL', 'https://nfs.faireconomy.media/ff_calendar_thisweek.json'),
        'news_feeds' => [
            [
                'name' => 'MarketWatch',
                'url' => env('MARKET_NEWS_MARKETWATCH_URL', 'https://feeds.content.dowjones.io/public/rss/mw_topstories'),
            ],
            [
                'name' => 'CNBC',
                'url' => env('MARKET_NEWS_CNBC_URL', 'https://www.cnbc.com/id/100003114/device/rss/rss.html'),
            ],
        ],
        'timezone' => env('MARKET_TIMEZONE', 'Asia/Makassar'),
        'cache_minutes' => (int) env('MARKET_CACHE_MINUTES', 10),
        'timeout_seconds' => (int) env('MARKET_HTTP_TIMEOUT', 8),
        'news_limit' => (int) env('MARKET_NEWS_LIMIT', 12),
    ],

];
