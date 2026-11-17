<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('spa_service_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spa_service_id')->constrained()->cascadeOnDelete();
            $table->decimal('min_weight_kg', 5, 2);
            $table->decimal('max_weight_kg', 5, 2);
            $table->decimal('price', 12, 0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spa_service_prices');
    }
};
