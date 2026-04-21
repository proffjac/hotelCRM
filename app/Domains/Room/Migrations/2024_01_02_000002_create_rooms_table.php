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
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_number', 10)->unique()->comment('Номер комнаты');
            $table->unsignedTinyInteger('floor')->comment('Этаж');
            $table->unsignedBigInteger('category_id')->comment('ID категории номера');
            $table->enum('status', ['available', 'occupied', 'maintenance', 'cleaning', 'out_of_service'])
                ->default('available')
                ->comment('Статус номера: available-свободен, occupied-занят, maintenance-на обслуживании, cleaning-уборка, out_of_service-не в сервисе');
            $table->unsignedTinyInteger('capacity')->default(2)->comment('Вместимость (количество гостей)');
            $table->unsignedSmallInteger('size')->nullable()->comment('Площадь номера (кв.м)');
            $table->text('description')->nullable()->comment('Описание номера');
            $table->json('amenities')->nullable()->comment('Удобства в номере (список)');
            $table->timestamps();

            // Внешний ключ на room_categories
            $table->foreign('category_id')
                ->references('id')
                ->on('room_categories')
                ->onDelete('restrict');

            // Индексы
            $table->index('room_number');
            $table->index('floor');
            $table->index('status');
            $table->index('category_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};