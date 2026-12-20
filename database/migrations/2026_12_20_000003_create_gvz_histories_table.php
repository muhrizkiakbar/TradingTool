<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gvz_histories', function (Blueprint $table) {
            $table->id();
            $table->date('market_date')->unique();
            $table->decimal('gvz_value', 10, 4);
            $table->string('source', 30)->default('csv');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gvz_histories');
    }
};
