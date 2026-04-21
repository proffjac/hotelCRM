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
        Schema::create('room_maintenance', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('room_id')->comment('ID комнаты');
            $table->enum('type', ['preventive', 'corrective', 'inspection', 'cleaning', 'renovation'])
                ->comment('Тип технического обслуживания');
            $table->text('description')->nullable()->comment('Описание работ');
            $table->date('scheduled_date')->comment('Запланированная дата');
            $table->date('completed_date')->nullable()->comment('Дата завершения');
            $table->enum('status', ['scheduled', 'in_progress', 'completed', 'cancelled'])
                ->default('scheduled')
                ->comment('Статус: scheduled-запланирован, in_progress-выполняется, completed-завершен, cancelled-отменен');
            $table->timestamps();

            // Внешний ключ на rooms
            $table->foreign('room_id')
                ->references('id')
                ->on('rooms')
                ->onDelete('cascade');

            // Индексы
            $table->index('room_id');
            $table->index('type');
            $table->index('status');
            $table->index('scheduled_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('room_maintenance');
    }
};