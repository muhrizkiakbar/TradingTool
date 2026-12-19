<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('trading_journals');

        Schema::create('trading_journals', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('expected_move_snapshot_id')
                ->nullable()
                ->constrained('expected_move_snapshots')
                ->nullOnDelete();

            $table->string('symbol', 30)->default('XAU/USD');
            $table->string('side', 10);
            $table->string('status', 20)->default('open');
            $table->string('timeframe', 10)->default('15m');
            $table->string('session', 40)->nullable();
            $table->string('strategy', 80)->nullable();
            $table->json('confluences')->nullable();

            $table->decimal('entry_price', 18, 6);
            $table->decimal('stop_loss', 18, 6)->nullable();
            $table->decimal('take_profit', 18, 6)->nullable();
            $table->decimal('exit_price', 18, 6)->nullable();
            $table->decimal('lot', 8, 2)->default(0.01);
            $table->decimal('commission', 12, 2)->default(0);

            $table->string('outcome', 20)->nullable();
            $table->decimal('pips', 12, 2)->nullable();
            $table->decimal('planned_rr', 8, 2)->nullable();
            $table->decimal('realized_r', 8, 2)->nullable();
            $table->decimal('gross_pnl', 14, 2)->nullable();
            $table->decimal('net_pnl', 14, 2)->nullable();

            $table->dateTime('opened_at')->nullable();
            $table->dateTime('closed_at')->nullable();

            $table->string('emotion', 30)->nullable();
            $table->json('mistake_tags')->nullable();
            $table->text('entry_reason')->nullable();
            $table->text('evaluation_notes')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'opened_at']);
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'outcome']);
            $table->index(['user_id', 'strategy']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trading_journals');
    }
};
