<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpectedMoveLevel extends Model
{
    public const BEHAVIOR_STATUSES = [
        'untested' => [
            'label' => 'Belum Tersentuh',
            'description' => 'Harga belum menguji level ini',
            'badge_class' => 'border-slate-200 bg-slate-100 text-slate-700',
        ],
        'rejection' => [
            'label' => 'Mantul / Rejection',
            'description' => 'Harga menyentuh level lalu berbalik arah',
            'badge_class' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        ],
        'breakout' => [
            'label' => 'Tembus / Breakout',
            'description' => 'Harga menembus level dan melanjutkan arah',
            'badge_class' => 'border-teal-200 bg-teal-50 text-teal-800',
        ],
        'sweep' => [
            'label' => 'Liquidity Sweep / Fakeout',
            'description' => 'Harga menembus singkat lalu kembali masuk area',
            'badge_class' => 'border-amber-200 bg-amber-50 text-amber-900',
        ],
        'consolidation' => [
            'label' => 'Konsolidasi / Sideways',
            'description' => 'Harga tertahan dan bergerak sempit di sekitar level',
            'badge_class' => 'border-sky-200 bg-sky-50 text-sky-800',
        ],
        'retest' => [
            'label' => 'Retest / Konfirmasi',
            'description' => 'Harga menguji ulang level setelah breakout',
            'badge_class' => 'border-indigo-200 bg-indigo-50 text-indigo-800',
        ],
        'magnet' => [
            'label' => 'Magnet / Equilibrium',
            'description' => 'Harga kembali tertarik mendekati level ini',
            'badge_class' => 'border-violet-200 bg-violet-50 text-violet-800',
        ],
        'other' => [
            'label' => 'Lainnya',
            'description' => 'Perilaku khusus sesuai catatan',
            'badge_class' => 'border-rose-200 bg-rose-50 text-rose-800',
        ],
    ];

    protected $fillable = [
        'snapshot_id',
        'sort_order',
        'pct',
        'label',
        'sigma',
        'tier',
        'price',
        'default_description',
        'behavior_status',
        'touched_session',
        'behavior_note',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'pct' => 'float',
        'price' => 'decimal:6',
    ];

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(ExpectedMoveSnapshot::class, 'snapshot_id');
    }

    public function scopeRecorded(Builder $query): Builder
    {
        return $query->where(function (Builder $sub) {
            $sub->where('behavior_status', '!=', 'untested')
                ->orWhere(function (Builder $noteQuery) {
                    $noteQuery->whereNotNull('behavior_note')->where('behavior_note', '!=', '');
                })
                ->orWhere(function (Builder $sessionQuery) {
                    $sessionQuery->whereNotNull('touched_session')->where('touched_session', '!=', '');
                });
        });
    }

    public function isRecorded(): bool
    {
        return $this->behavior_status !== 'untested'
            || trim((string) $this->behavior_note) !== ''
            || trim((string) $this->touched_session) !== '';
    }

    public function behaviorMeta(): array
    {
        return self::BEHAVIOR_STATUSES[$this->behavior_status] ?? self::BEHAVIOR_STATUSES['untested'];
    }

    public function toPayloadArray(int $decimals = 2): array
    {
        $price = (float) $this->price;

        return [
            'id' => $this->id,
            'sort_order' => $this->sort_order,
            'pct' => (float) $this->pct,
            'label' => $this->label,
            'sigma' => $this->sigma,
            'tier' => $this->tier,
            'price' => $price,
            'price_formatted' => number_format($price, $decimals, '.', ','),
            'raw_price' => number_format($price, $decimals, '.', ''),
            'default_description' => $this->default_description,
            'behavior_status' => $this->behavior_status,
            'behavior_label' => $this->behaviorMeta()['label'],
            'behavior_badge_class' => $this->behaviorMeta()['badge_class'],
            'touched_session' => $this->touched_session ?? '',
            'behavior_note' => $this->behavior_note ?? '',
            'is_recorded' => $this->isRecorded(),
            'update_url' => route('trading-tool.expected-move.snapshots.levels.update', [
                'snapshot' => $this->snapshot_id,
                'level' => $this->id,
            ]),
        ];
    }
}
