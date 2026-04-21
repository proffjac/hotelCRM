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
        Schema::create('room_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Название категории номера');
            $table->string('slug')->unique()->comment('URL-слаг категории');
            $table->text('description')->nullable()->comment('Описание категории');
            $table->decimal('base_price', 10, 2)->comment('Базовая цена за ночь');
            $table->timestamps();

            // Индексы
            $table->index('slug');
            $table->index('base_price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('room_categories');
    }
};