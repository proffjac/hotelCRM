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
        Schema::create('guest_allergies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guest_id')->comment('ID гостя');
            $table->string('allergy_name')->comment('Название аллергии');
            $table->enum('severity', ['mild', 'moderate', 'severe'])->default('moderate')->comment('Серьезность: mild-легкая, moderate-умеренная, severe-тяжелая');
            $table->timestamps();

            // Внешний ключ на guests
            $table->foreign('guest_id')
                ->references('id')
                ->on('guests')
                ->onDelete('cascade');

            // Индексы
            $table->index('guest_id');
            $table->index('allergy_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guest_allergies');
    }
};