<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expected_move_snapshots', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('title', 120);
            $table->string('symbol', 30)->default('XAU/USD');

            $table->decimal('spot_price', 18, 6);
            $table->decimal('iv_percent', 10, 4);
            $table->unsignedSmallInteger('days');
            $table->unsignedTinyInteger('decimals')->default(2);
            $table->boolean('show_extremes')->default(true);

            $table->decimal('expected_move', 18, 6);
            $table->decimal('interval_size', 18, 6);
            $table->string('regime_key', 20);

            $table->date('session_date')->nullable();
            $table->string('market_bias', 30)->default('neutral');
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'session_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expected_move_snapshots');
    }
};
