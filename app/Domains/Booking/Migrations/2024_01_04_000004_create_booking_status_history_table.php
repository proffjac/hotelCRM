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
        Schema::create('booking_status_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id')->comment('ID бронирования');
            $table->string('old_status')->nullable()->comment('Предыдущий статус');
            $table->string('new_status')->comment('Новый статус');
            $table->unsignedBigInteger('changed_by')->nullable()->comment('ID пользователя, изменившего статус');
            $table->text('notes')->nullable()->comment('Заметки к изменению');
            $table->timestamp('created_at')->useCurrent()->comment('Дата изменения');

            // Внешний ключ на bookings
            $table->foreign('booking_id')
                ->references('id')
                ->on('bookings')
                ->onDelete('cascade');

            // Внешний ключ на users (кто изменил)
            $table->foreign('changed_by')
                ->references('id')
                ->on('users')
                ->onDelete('set null');

            // Индексы
            $table->index('booking_id');
            $table->index('changed_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_status_history');
    }
};