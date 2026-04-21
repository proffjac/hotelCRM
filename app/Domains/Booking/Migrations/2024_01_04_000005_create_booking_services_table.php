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
        Schema::create('booking_services', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id')->comment('ID бронирования');
            $table->unsignedBigInteger('service_id')->comment('ID услуги');
            $table->unsignedInteger('quantity')->default(1)->comment('Количество');
            $table->decimal('price', 10, 2)->comment('Цена за единицу на момент добавления');
            $table->timestamps();

            // Внешний ключ на bookings
            $table->foreign('booking_id')
                ->references('id')
                ->on('bookings')
                ->onDelete('cascade');

            // Внешний ключ на services
            $table->foreign('service_id')
                ->references('id')
                ->on('services')
                ->onDelete('restrict');

            // Индексы
            $table->index('booking_id');
            $table->index('service_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_services');
    }
};