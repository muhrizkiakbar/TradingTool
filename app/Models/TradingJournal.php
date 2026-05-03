<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Services\MovingAveragePhaseAnalyzer;

class TradingJournal extends Model
{
    protected $fillable = [
        'user_id',
        'ma200_price',
        'ma200_position',
        'ma20_price',
        'ma20_position',
        'rsi_value',
        'rsi_break',
        'stochastic_value',
        'stochastic_break',
        'trend',
        'entry_timeframe',
        'entry_price',
        'stoch_join_deviation',
        'lot',
        'tp1',
        'tp2',
        'tp3',
        'tp4',
        'tp5',
        'tp6',
        'take_profit',
        'stop_loss',
    ];

    protected $casts = [
        'ma200_price' => 'decimal:2',
        'ma20_price' => 'decimal:2',
        'rsi_value' => 'integer',
        'rsi_break' => 'boolean',
        'stochastic_value' => 'integer',
        'stochastic_break' => 'boolean',
        'stoch_join_deviation' => 'decimal:2',
        'lot' => 'decimal:2',
        'tp1' => 'decimal:2',
        'tp2' => 'decimal:2',
        'tp3' => 'decimal:2',
        'tp4' => 'decimal:2',
        'tp5' => 'decimal:2',
        'tp6' => 'decimal:2',
        'take_profit' => 'decimal:2',
        'stop_loss' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getMovingAveragePhaseAttribute(): array
    {
        return app(MovingAveragePhaseAnalyzer::class)->analyze(
            $this->trend,
            $this->ma200_position,
            $this->ma20_position
        );
    }
}
