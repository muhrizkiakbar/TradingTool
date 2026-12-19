<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expected_move_levels', function (Blueprint $table) {
            $table->id();

            $table->foreignId('snapshot_id')
                ->constrained('expected_move_snapshots')
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('sort_order');
            $table->decimal('pct', 7, 2);
            $table->string('label', 20);
            $table->string('sigma', 20);
            $table->string('tier', 20);
            $table->decimal('price', 18, 6);
            $table->string('default_description', 255);

            $table->string('behavior_status', 30)->default('untested');
            $table->string('touched_session', 40)->nullable();
            $table->text('behavior_note')->nullable();

            $table->timestamps();

            $table->index(['snapshot_id', 'sort_order']);
            $table->index(['snapshot_id', 'behavior_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expected_move_levels');
    }
};
