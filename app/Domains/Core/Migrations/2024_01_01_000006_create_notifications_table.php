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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('type')->comment('Тип уведомления (класс)');
            $table->string('notifiable_type')->comment('Тип получателя (класс модели)');
            $table->unsignedBigInteger('notifiable_id')->comment('ID получателя');
            $table->json('data')->comment('Данные уведомления');
            $table->timestamp('read_at')->nullable()->comment('Дата прочтения');
            $table->timestamps();

            // Индексы
            $table->index(['notifiable_type', 'notifiable_id']);
            $table->index('read_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};