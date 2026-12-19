<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TradingJournal extends Model
{
    public const SIDES = [
        'buy' => [
            'label' => 'BUY (Long)',
            'short' => 'BUY',
            'badge_class' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        ],
        'sell' => [
            'label' => 'SELL (Short)',
            'short' => 'SELL',
            'badge_class' => 'border-rose-200 bg-rose-50 text-rose-800',
        ],
    ];

    public const STATUSES = [
        'plan' => [
            'label' => 'Rencana (Plan)',
            'short' => 'Plan',
            'badge_class' => 'border-sky-200 bg-sky-50 text-sky-800',
        ],
        'open' => [
            'label' => 'Berjalan (Open)',
            'short' => 'Open',
            'badge_class' => 'border-amber-200 bg-amber-50 text-amber-900',
        ],
        'closed' => [
            'label' => 'Selesai (Closed)',
            'short' => 'Closed',
            'badge_class' => 'border-slate-200 bg-slate-100 text-slate-800',
        ],
        'cancelled' => [
            'label' => 'Dibatalkan',
            'short' => 'Batal',
            'badge_class' => 'border-slate-200 bg-slate-50 text-slate-600',
        ],
    ];

    public const OUTCOMES = [
        'win' => [
            'label' => 'Win',
            'badge_class' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        ],
        'loss' => [
            'label' => 'Loss',
            'badge_class' => 'border-rose-200 bg-rose-50 text-rose-800',
        ],
        'breakeven' => [
            'label' => 'Breakeven',
            'badge_class' => 'border-slate-200 bg-slate-100 text-slate-700',
        ],
    ];

    public const TIMEFRAMES = ['1m', '5m', '15m', '30m', '1h', '4h', '1d'];

    public const SESSIONS = [
        'asia' => 'Asia',
        'london' => 'London',
        'new_york' => 'New York',
        'overlap' => 'London–NY Overlap',
    ];

    public const EMOTIONS = [
        'disciplined' => 'Disiplin sesuai rencana',
        'calm' => 'Tenang & objektif',
        'fomo' => 'FOMO / takut ketinggalan',
        'fearful' => 'Ragu / takut rugi',
        'revenge' => 'Revenge trading',
        'greedy' => 'Serakah / tahan terlalu lama',
    ];

    public const SYMBOL_PRESETS = [
        'XAU/USD',
        'XAG/USD',
        'EUR/USD',
        'GBP/USD',
        'USD/JPY',
        'BTC/USD',
        'NAS100',
    ];

    public const STRATEGY_PRESETS = [
        'Expected Move',
        'Price Action',
        'StdDev + Stochastic',
        'Algerian',
        'Volatility',
        'Breakout & Retest',
        'Liquidity Sweep',
    ];

    public const CONFLUENCE_SUGGESTIONS = [
        'Reject Level Kunci',
        'Liquidity Sweep',
        'Breakout & Retest',
        'Support / Resistance',
        'Supply / Demand',
        'Struktur BOS / CHoCH',
        'Konfluensi MA',
        'Divergence / Oscillator',
        'Sentimen News',
    ];

    public const MISTAKE_SUGGESTIONS = [
        'Entry terburu-buru',
        'Overlot',
        'Tanpa konfirmasi',
        'Geser Stop Loss',
        'Melawan tren utama',
        'Cut profit terlalu cepat',
        'FOMO',
        'Revenge trade',
    ];

    protected $fillable = [
        'user_id',
        'expected_move_snapshot_id',
        'symbol',
        'side',
        'status',
        'timeframe',
        'session',
        'strategy',
        'confluences',
        'entry_price',
        'stop_loss',
        'take_profit',
        'exit_price',
        'lot',
        'commission',
        'outcome',
        'pips',
        'planned_rr',
        'realized_r',
        'gross_pnl',
        'net_pnl',
        'opened_at',
        'closed_at',
        'emotion',
        'mistake_tags',
        'entry_reason',
        'evaluation_notes',
    ];

    protected $casts = [
        'expected_move_snapshot_id' => 'integer',
        'confluences' => 'array',
        'mistake_tags' => 'array',
        'entry_price' => 'decimal:6',
        'stop_loss' => 'decimal:6',
        'take_profit' => 'decimal:6',
        'exit_price' => 'decimal:6',
        'lot' => 'decimal:2',
        'commission' => 'decimal:2',
        'pips' => 'decimal:2',
        'planned_rr' => 'decimal:2',
        'realized_r' => 'decimal:2',
        'gross_pnl' => 'decimal:2',
        'net_pnl' => 'decimal:2',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expectedMoveSnapshot(): BelongsTo
    {
        return $this->belongsTo(ExpectedMoveSnapshot::class, 'expected_move_snapshot_id');
    }

    public function sideMeta(): array
    {
        return self::SIDES[$this->side] ?? self::SIDES['buy'];
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? self::STATUSES['open'];
    }

    public function outcomeMeta(): ?array
    {
        return $this->outcome ? (self::OUTCOMES[$this->outcome] ?? null) : null;
    }

    public function sessionLabel(): ?string
    {
        if (! $this->session) {
            return null;
        }

        return self::SESSIONS[$this->session] ?? $this->session;
    }

    public function emotionLabel(): ?string
    {
        if (! $this->emotion) {
            return null;
        }

        return self::EMOTIONS[$this->emotion] ?? $this->emotion;
    }

    public function formatPrice(float|string|null $value, int $maxDecimals = 5): string
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return '—';
        }

        $formatted = number_format((float) $value, $maxDecimals, '.', ',');
        if (str_contains($formatted, '.')) {
            $formatted = rtrim(rtrim($formatted, '0'), '.');
        }

        return $formatted;
    }

    public function rawPrice(float|string|null $value): string
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return '';
        }

        $text = (string) $value;
        if (! str_contains($text, '.')) {
            return $text;
        }

        return rtrim(rtrim($text, '0'), '.');
    }

    public function formatSigned(float|string|null $value, int $decimals = 2, string $prefix = '', string $suffix = ''): string
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return '—';
        }

        $num = (float) $value;
        $sign = $num > 0 ? '+' : ($num < 0 ? '−' : '');
        $absFormatted = number_format(abs($num), $decimals, '.', ',');

        if ($decimals > 0 && str_contains($absFormatted, '.') && $suffix === ' pips') {
            $absFormatted = rtrim(rtrim($absFormatted, '0'), '.');
        }

        return $sign.$prefix.$absFormatted.$suffix;
    }

    public function toQuickClosePayload(): array
    {
        return [
            'id' => $this->id,
            'symbol' => $this->symbol,
            'side' => $this->side,
            'side_label' => $this->sideMeta()['short'],
            'entry_price' => $this->rawPrice($this->entry_price),
            'stop_loss' => $this->rawPrice($this->stop_loss),
            'take_profit' => $this->rawPrice($this->take_profit),
            'lot' => $this->rawPrice($this->lot),
            'commission' => $this->rawPrice($this->commission) ?: '0',
            'emotion' => $this->emotion ?? '',
            'mistake_tags' => $this->mistake_tags ?? [],
            'evaluation_notes' => $this->evaluation_notes ?? '',
            'close_url' => route('trading-journals.close', $this),
        ];
    }
}
