<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Persistent price range marked on the dashboard as a potential reaction or setup area.
 */
class ExpectedMovePotentialArea extends Model
{
    public const ZONE_TYPES = [
        'confluence' => [
            'label' => 'Konfluensi Level',
            'badge_class' => 'border-teal-200 bg-teal-50 text-teal-800',
        ],
        'demand' => [
            'label' => 'Area Demand / Support',
            'badge_class' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        ],
        'supply' => [
            'label' => 'Area Supply / Resistance',
            'badge_class' => 'border-rose-200 bg-rose-50 text-rose-800',
        ],
        'liquidity' => [
            'label' => 'Area Liquidity / Sweep',
            'badge_class' => 'border-amber-200 bg-amber-50 text-amber-900',
        ],
        'watchlist' => [
            'label' => 'Area Pantauan',
            'badge_class' => 'border-sky-200 bg-sky-50 text-sky-800',
        ],
    ];

    public const STATUSES = [
        'active' => [
            'label' => 'Aktif',
            'badge_class' => 'border-teal-200 bg-teal-50 text-teal-800',
        ],
        'triggered' => [
            'label' => 'Tersentuh',
            'badge_class' => 'border-amber-200 bg-amber-50 text-amber-900',
        ],
        'invalidated' => [
            'label' => 'Batal',
            'badge_class' => 'border-slate-200 bg-slate-100 text-slate-600',
        ],
    ];

    protected $fillable = [
        'user_id',
        'symbol',
        'title',
        'zone_type',
        'status',
        'price_low',
        'price_high',
        'decimals',
        'source_summary',
        'notes',
    ];

    protected $casts = [
        'price_low' => 'decimal:6',
        'price_high' => 'decimal:6',
        'decimals' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function zoneTypeMeta(): array
    {
        return self::ZONE_TYPES[$this->zone_type] ?? self::ZONE_TYPES['confluence'];
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? self::STATUSES['active'];
    }

    public function formatPrice(float|string $value): string
    {
        $precision = $this->decimals ?: 2;

        return number_format((float) $value, $precision, '.', ',');
    }

    public function rawPrice(float|string $value): string
    {
        $precision = $this->decimals ?: 2;

        return number_format((float) $value, $precision, '.', '');
    }

    public function formatRange(): string
    {
        $low = (float) $this->price_low;
        $high = (float) $this->price_high;

        if (abs($high - $low) < 1e-9) {
            return $this->formatPrice($low);
        }

        return $this->formatPrice($low).' – '.$this->formatPrice($high);
    }

    public function rawRange(): string
    {
        $low = (float) $this->price_low;
        $high = (float) $this->price_high;

        if (abs($high - $low) < 1e-9) {
            return $this->rawPrice($low);
        }

        return $this->rawPrice($low).' - '.$this->rawPrice($high);
    }

    public function midpointRaw(): string
    {
        $mid = (((float) $this->price_low) + ((float) $this->price_high)) / 2;

        return $this->rawPrice($mid);
    }

    public function toArrayPayload(): array
    {
        $zoneMeta = $this->zoneTypeMeta();
        $statusMeta = $this->statusMeta();

        return [
            'id' => $this->id,
            'symbol' => $this->symbol,
            'title' => $this->title,
            'zone_type' => $this->zone_type,
            'zone_type_label' => $zoneMeta['label'],
            'zone_type_badge_class' => $zoneMeta['badge_class'],
            'status' => $this->status,
            'status_label' => $statusMeta['label'],
            'status_badge_class' => $statusMeta['badge_class'],
            'price_low' => (float) $this->price_low,
            'price_high' => (float) $this->price_high,
            'price_low_raw' => $this->rawPrice($this->price_low),
            'price_high_raw' => $this->rawPrice($this->price_high),
            'range_formatted' => $this->formatRange(),
            'range_raw' => $this->rawRange(),
            'decimals' => (int) $this->decimals,
            'source_summary' => $this->source_summary ?? '',
            'notes' => $this->notes ?? '',
            'created_at_display' => $this->created_at?->timezone(config('app.timezone'))->format('d M Y H:i'),
            'update_url' => route('dashboard.potential-areas.update', $this),
            'delete_url' => route('dashboard.potential-areas.destroy', $this),
            'journal_url' => route('trading-journals.index', [
                'new' => 1,
                'symbol' => $this->symbol,
                'entry_price' => $this->midpointRaw(),
                'strategy' => 'Expected Move',
            ]),
        ];
    }
}
