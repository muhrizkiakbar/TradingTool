<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gold_market_histories', function (Blueprint $table) {
            $table->id();
            $table->date('market_date')->unique();
            $table->decimal('gvz_value', 10, 4)->nullable();
            $table->date('gvz_as_of')->nullable();
            $table->decimal('daily_open', 18, 6)->nullable();
            $table->timestamp('open_at')->nullable();
            $table->timestamps();

            $table->index(['market_date', 'daily_open']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gold_market_histories');
    }
};
