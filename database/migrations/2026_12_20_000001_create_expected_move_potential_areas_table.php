<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expected_move_potential_areas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('symbol', 30)->default('XAU/USD');
            $table->string('title', 120);
            $table->string('zone_type', 30)->default('confluence');
            $table->string('status', 20)->default('active');

            $table->decimal('price_low', 18, 6);
            $table->decimal('price_high', 18, 6);
            $table->unsignedTinyInteger('decimals')->default(2);

            $table->string('source_summary', 160)->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'symbol', 'status']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expected_move_potential_areas');
    }
};
