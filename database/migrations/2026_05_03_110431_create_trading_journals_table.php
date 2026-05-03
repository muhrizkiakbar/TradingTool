<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trading_journals', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->decimal('ma200_price', 18, 2);
            $table->enum('ma200_position', ['atas', 'bawah']);

            $table->decimal('ma20_price', 18, 2);
            $table->enum('ma20_position', ['atas', 'bawah']);

            $table->unsignedTinyInteger('rsi_value');
            $table->boolean('rsi_break')->default(false);

            $table->unsignedTinyInteger('stochastic_value');
            $table->boolean('stochastic_break')->default(false);

            $table->enum('trend', ['bullish', 'bearish']);

            $table->enum('entry_timeframe', ['1m', '5m', '15m', '1h']);

            $table->decimal('stoch_join_deviation', 5, 2);

            $table->decimal('lot', 4, 2);

            $table->decimal('tp1', 18, 2)->nullable();
            $table->decimal('tp2', 18, 2)->nullable();
            $table->decimal('tp3', 18, 2)->nullable();
            $table->decimal('tp4', 18, 2)->nullable();
            $table->decimal('tp5', 18, 2)->nullable();
            $table->decimal('tp6', 18, 2)->nullable();

            $table->decimal('take_profit', 18, 2)->nullable();
            $table->decimal('stop_loss', 18, 2)->nullable();

            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['trend', 'entry_timeframe']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trading_journals');
    }
};
