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
        Schema::create('pets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('species', ['dog', 'cat', 'other'])->default('dog');
            $table->string('breed')->nullable();
            $table->integer('age_months')->nullable();
            $table->decimal('weight_kg', 5, 2);
            $table->text('health_note')->nullable();
            $table->string('virtual_pet_type')->default('default_dog'); // Sprite animation pet ảo
            $table->boolean('is_active_pet')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};
