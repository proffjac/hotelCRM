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
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Название отчета');
            $table->string('type')->comment('Тип отчета (occupancy, financial, guest, etc.)');
            $table->json('parameters')->nullable()->comment('Параметры генерации отчета');
            $table->json('result')->nullable()->comment('Результат выполнения отчета');
            $table->unsignedBigInteger('generated_by')->nullable()->comment('ID пользователя, сгенерировавшего отчет');
            $table->timestamp('generated_at')->nullable()->comment('Дата генерации');
            $table->timestamps();

            // Внешний ключ на users
            $table->foreign('generated_by')
                ->references('id')
                ->on('users')
                ->onDelete('set null');

            // Индексы
            $table->index('name');
            $table->index('type');
            $table->index('generated_by');
            $table->index('generated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};