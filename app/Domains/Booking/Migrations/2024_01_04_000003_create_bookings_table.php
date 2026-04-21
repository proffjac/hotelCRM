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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guest_id')->comment('ID гостя');
            $table->unsignedBigInteger('room_id')->comment('ID комнаты');
            $table->string('booking_number', 20)->unique()->comment('Номер бронирования');
            $table->dateTime('check_in')->comment('Дата заезда');
            $table->dateTime('check_out')->comment('Дата выезда');
            $table->unsignedTinyInteger('adults')->default(1)->comment('Количество взрослых');
            $table->unsignedTinyInteger('children')->default(0)->comment('Количество детей');
            $table->unsignedTinyInteger('infants')->default(0)->comment('Количество младенцев');
            $table->enum('booking_type', ['hotel', 'event', 'corporate'])->default('hotel')->comment('Тип бронирования');
            $table->enum('source', ['direct', 'booking_com', 'expedia', 'airbnb', 'corporate', 'phone', 'walk_in'])
                ->default('direct')
                ->comment('Источник бронирования');
            $table->enum('status', ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled', 'no_show'])
                ->default('pending')
                ->comment('Статус: pending-ожидает, confirmed-подтверждено, checked_in-заселен, checked_out-выселен, cancelled-отменено, no_show-неявка');
            $table->text('special_requests')->nullable()->comment('Особые пожелания');
            $table->text('internal_notes')->nullable()->comment('Внутренние заметки');
            $table->timestamps();
            $table->softDeletes();

            // Внешние ключи
            $table->foreign('guest_id')
                ->references('id')
                ->on('guests')
                ->onDelete('restrict');

            $table->foreign('room_id')
                ->references('id')
                ->on('rooms')
                ->onDelete('restrict');

            // Индексы
            $table->index('booking_number');
            $table->index('guest_id');
            $table->index('room_id');
            $table->index('status');
            $table->index('check_in');
            $table->index('check_out');
            $table->index('source');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};