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
        Schema::create('guest_preferences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guest_id')->comment('ID гостя');
            $table->string('preference_type')->comment('Тип предпочтения (например: room_type, floor, bed_type, smoking)');
            $table->string('preference_value')->comment('Значение предпочтения');
            $table->timestamps();

            // Внешний ключ на guests
            $table->foreign('guest_id')
                ->references('id')
                ->on('guests')
                ->onDelete('cascade');

            // Индексы
            $table->index('guest_id');
            $table->index('preference_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guest_preferences');
    }
};