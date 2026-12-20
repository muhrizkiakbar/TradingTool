<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Stores daily Cboe GVZ closes and OANDA XAU/USD daily opens for date-filtered history lookup.
 */
class GoldMarketHistory extends Model
{
    protected $fillable = [
        'market_date',
        'gvz_value',
        'gvz_as_of',
        'daily_open',
        'open_at',
    ];

    protected $casts = [
        'market_date' => 'date:Y-m-d',
        'gvz_value' => 'float',
        'gvz_as_of' => 'date:Y-m-d',
        'daily_open' => 'float',
        'open_at' => 'datetime',
    ];

    public function toArrayPayload(string $timezone = 'Asia/Makassar'): array
    {
        $date = $this->market_date;
        $gvz = $this->gvz_value;
        $open = $this->daily_open;
        $openAt = $this->open_at?->setTimezone($timezone)->locale('id');

        return [
            'date' => $date?->format('Y-m-d'),
            'date_display' => $date?->locale('id')->translatedFormat('j M Y'),
            'gvz_value' => $gvz,
            'gvz_formatted' => $gvz !== null ? number_format($gvz, 2, ',', '.') : null,
            'gvz_raw' => $gvz !== null ? $this->trimZeros(number_format($gvz, 4, '.', '')) : null,
            'gvz_as_of' => $this->gvz_as_of?->format('Y-m-d'),
            'gvz_as_of_display' => $this->gvz_as_of?->locale('id')->translatedFormat('j M Y'),
            'daily_open' => $open,
            'daily_open_formatted' => $open !== null ? number_format($open, 3, ',', '.') : null,
            'daily_open_raw' => $open !== null ? $this->trimZeros(number_format($open, 6, '.', '')) : null,
            'open_at_iso' => $openAt?->toIso8601String(),
            'open_at_display' => $openAt?->translatedFormat('j M Y · H:i T'),
        ];
    }

    private function trimZeros(string $value): string
    {
        if (! str_contains($value, '.')) {
            return $value;
        }

        return rtrim(rtrim($value, '0'), '.');
    }
}
