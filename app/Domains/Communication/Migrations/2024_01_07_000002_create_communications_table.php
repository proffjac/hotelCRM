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
        Schema::create('communications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guest_id')->comment('ID гостя');
            $table->unsignedBigInteger('booking_id')->nullable()->comment('ID бронирования (если связано)');
            $table->enum('channel', ['email', 'sms', 'whatsapp', 'telegram', 'push'])
                ->comment('Канал коммуникации');
            $table->enum('direction', ['incoming', 'outgoing'])
                ->comment('Направление: incoming-входящее, outgoing-исходящее');
            $table->string('recipient')->nullable()->comment('Получатель');
            $table->string('subject')->nullable()->comment('Тема сообщения');
            $table->text('body')->comment('Тело сообщения');
            $table->enum('status', ['pending', 'sent', 'delivered', 'read', 'failed', 'cancelled'])
                ->default('pending')
                ->comment('Статус: pending-ожидает, sent-отправлено, delivered-доставлено, read-прочитано, failed-не удалось, cancelled-отменено');
            $table->timestamp('sent_at')->nullable()->comment('Дата отправки');
            $table->timestamp('delivered_at')->nullable()->comment('Дата доставки');
            $table->timestamp('read_at')->nullable()->comment('Дата прочтения');
            $table->timestamps();

            // Внешний ключ на guests
            $table->foreign('guest_id')
                ->references('id')
                ->on('guests')
                ->onDelete('cascade');

            // Внешний ключ на bookings
            $table->foreign('booking_id')
                ->references('id')
                ->on('bookings')
                ->onDelete('set null');

            // Индексы
            $table->index('guest_id');
            $table->index('booking_id');
            $table->index('channel');
            $table->index('direction');
            $table->index('status');
            $table->index('sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('communications');
    }
};