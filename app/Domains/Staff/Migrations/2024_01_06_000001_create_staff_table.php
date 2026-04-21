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
        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->comment('ID связанного пользователя');
            $table->string('employee_number', 20)->unique()->comment('Табельный номер сотрудника');
            $table->string('department')->comment('Отдел');
            $table->string('position')->comment('Должность');
            $table->date('hire_date')->comment('Дата приема на работу');
            $table->decimal('salary', 12, 2)->nullable()->comment('Заработная плата');
            $table->boolean('is_active')->default(true)->comment('Активен ли сотрудник');
            $table->timestamps();

            // Внешний ключ на users
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('set null');

            // Индексы
            $table->index('employee_number');
            $table->index('user_id');
            $table->index('department');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff');
    }
};