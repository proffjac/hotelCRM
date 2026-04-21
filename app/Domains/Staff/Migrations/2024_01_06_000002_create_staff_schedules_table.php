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
        Schema::create('staff_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('staff_id')->comment('ID сотрудника');
            $table->date('shift_date')->comment('Дата смены');
            $table->enum('shift_type', ['morning', 'day', 'evening', 'night', 'off'])
                ->comment('Тип смены: morning-утренняя, day-дневная, evening-вечерняя, night-ночная, off-выходной');
            $table->time('start_time')->nullable()->comment('Время начала смены');
            $table->time('end_time')->nullable()->comment('Время окончания смены');
            $table->text('notes')->nullable()->comment('Заметки к смене');
            $table->timestamps();

            // Внешний ключ на staff
            $table->foreign('staff_id')
                ->references('id')
                ->on('staff')
                ->onDelete('cascade');

            // Индексы
            $table->index('staff_id');
            $table->index('shift_date');
            $table->index('shift_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_schedules');
    }
};