<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpectedMoveSnapshot extends Model
{
    public const MARKET_BIASES = [
        'neutral' => [
            'label' => 'Belum Ditentukan',
            'badge_class' => 'border-slate-200 bg-slate-100 text-slate-700',
        ],
        'bullish' => [
            'label' => 'Bullish',
            'badge_class' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        ],
        'bearish' => [
            'label' => 'Bearish',
            'badge_class' => 'border-rose-200 bg-rose-50 text-rose-800',
        ],
        'sideways' => [
            'label' => 'Sideways / Range',
            'badge_class' => 'border-amber-200 bg-amber-50 text-amber-900',
        ],
    ];

    public const REGIMES = [
        'low' => [
            'label' => 'Volatilitas rendah',
            'badge_class' => 'border-sky-200 bg-sky-50 text-sky-800',
        ],
        'normal' => [
            'label' => 'Volatilitas normal',
            'badge_class' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        ],
        'high' => [
            'label' => 'Volatilitas tinggi',
            'badge_class' => 'border-rose-200 bg-rose-50 text-rose-800',
        ],
    ];

    protected $fillable = [
        'user_id',
        'title',
        'symbol',
        'spot_price',
        'iv_percent',
        'days',
        'decimals',
        'show_extremes',
        'expected_move',
        'interval_size',
        'regime_key',
        'session_date',
        'market_bias',
        'notes',
    ];

    protected $casts = [
        'spot_price' => 'decimal:6',
        'iv_percent' => 'decimal:4',
        'days' => 'integer',
        'decimals' => 'integer',
        'show_extremes' => 'boolean',
        'expected_move' => 'decimal:6',
        'interval_size' => 'decimal:6',
        'session_date' => 'date:Y-m-d',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function levels(): HasMany
    {
        return $this->hasMany(ExpectedMoveLevel::class, 'snapshot_id')
            ->orderBy('sort_order');
    }

    public function recordedLevels(): HasMany
    {
        return $this->hasMany(ExpectedMoveLevel::class, 'snapshot_id')
            ->recorded()
            ->orderBy('sort_order');
    }

    public function formatPrice(float|string|null $value, ?int $decimals = null): string
    {
        if ($value === null || ! is_numeric($value)) {
            return '—';
        }

        $precision = $decimals ?? ($this->decimals ?: 2);

        return number_format((float) $value, $precision, '.', ',');
    }

    public function rawPrice(float|string $value, ?int $decimals = null): string
    {
        $precision = $decimals ?? ($this->decimals ?: 2);

        return number_format((float) $value, $precision, '.', '');
    }

    public function biasMeta(): array
    {
        return self::MARKET_BIASES[$this->market_bias] ?? self::MARKET_BIASES['neutral'];
    }

    public function regimeMeta(): array
    {
        return self::REGIMES[$this->regime_key] ?? self::REGIMES['normal'];
    }

    private function trimDecimalZeros(string|float $value): string
    {
        $text = (string) $value;

        if (! str_contains($text, '.')) {
            return $text;
        }

        return rtrim(rtrim($text, '0'), '.');
    }

    public function toCalculatorParameters(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'symbol' => $this->symbol,
            'spot' => $this->trimDecimalZeros($this->spot_price),
            'ivPercent' => $this->trimDecimalZeros($this->iv_percent),
            'days' => (string) $this->days,
            'decimals' => (int) $this->decimals,
            'showExtremes' => (bool) $this->show_extremes,
        ];
    }

    public function toSummaryArray(): array
    {
        $recorded = $this->relationLoaded('recordedLevels')
            ? $this->recordedLevels
            : ($this->relationLoaded('levels')
                ? $this->levels->filter->isRecorded()->values()
                : $this->recordedLevels()->get());

        $levelsCount = $this->levels_count ?? ($this->relationLoaded('levels') ? $this->levels->count() : $this->levels()->count());
        $recordedCount = $this->recorded_levels_count ?? $recorded->count();

        $spot = (float) $this->spot_price;
        $move = (float) $this->expected_move;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'symbol' => $this->symbol,
            'spot_price' => (float) $this->spot_price,
            'spot_formatted' => $this->formatPrice($this->spot_price),
            'spot_raw' => $this->trimDecimalZeros($this->spot_price),
            'iv_percent' => (float) $this->iv_percent,
            'iv_formatted' => $this->trimDecimalZeros($this->iv_percent),
            'days' => (int) $this->days,
            'decimals' => (int) $this->decimals,
            'show_extremes' => (bool) $this->show_extremes,
            'expected_move' => $move,
            'expected_move_formatted' => $this->formatPrice($move),
            'interval_formatted' => $this->formatPrice($this->interval_size),
            'upper1_formatted' => $this->formatPrice($spot + $move),
            'lower1_formatted' => $this->formatPrice($spot - $move),
            'regime_key' => $this->regime_key,
            'regime_label' => $this->regimeMeta()['label'],
            'regime_badge_class' => $this->regimeMeta()['badge_class'],
            'market_bias' => $this->market_bias,
            'market_bias_label' => $this->biasMeta()['label'],
            'market_bias_badge_class' => $this->biasMeta()['badge_class'],
            'session_date' => $this->session_date?->format('Y-m-d'),
            'session_date_display' => $this->session_date?->translatedFormat('d M Y'),
            'created_at_display' => $this->created_at?->timezone(config('app.timezone'))->format('d M Y H:i'),
            'notes' => $this->notes,
            'levels_count' => (int) $levelsCount,
            'recorded_count' => (int) $recordedCount,
            'recorded_highlights' => $recorded->take(4)->map(fn (ExpectedMoveLevel $level) => [
                'id' => $level->id,
                'label' => $level->label,
                'price_formatted' => $this->formatPrice($level->price),
                'behavior_status' => $level->behavior_status,
                'behavior_label' => $level->behaviorMeta()['label'],
                'behavior_badge_class' => $level->behaviorMeta()['badge_class'],
                'touched_session' => $level->touched_session,
                'behavior_note' => $level->behavior_note,
            ])->values()->all(),
            'show_url' => route('trading-tool.expected-move.snapshots.show', $this),
            'delete_url' => route('trading-tool.expected-move.snapshots.destroy', $this),
        ];
    }
}
