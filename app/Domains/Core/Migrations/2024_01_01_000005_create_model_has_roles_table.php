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
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->comment('ID роли');
            $table->string('model_type')->comment('Тип модели (класс)');
            $table->unsignedBigInteger('model_id')->comment('ID модели');

            // Внешний ключ на roles
            $table->foreign('role_id')
                ->references('id')
                ->on('roles')
                ->onDelete('cascade');

            // Составной первичный ключ
            $table->primary(['role_id', 'model_id', 'model_type']);

            // Индексы для быстрого поиска
            $table->index(['model_type', 'model_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('model_has_roles');
    }
};