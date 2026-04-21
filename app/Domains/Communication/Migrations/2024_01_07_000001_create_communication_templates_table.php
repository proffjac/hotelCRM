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
        Schema::create('communication_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Название шаблона');
            $table->enum('channel', ['email', 'sms', 'whatsapp', 'telegram', 'push'])
                ->comment('Канал коммуникации');
            $table->string('subject')->nullable()->comment('Тема сообщения');
            $table->text('body')->comment('Тело сообщения');
            $table->json('variables')->nullable()->comment('Доступные переменные для подстановки');
            $table->boolean('is_active')->default(true)->comment('Активен ли шаблон');
            $table->timestamps();

            // Индексы
            $table->index('name');
            $table->index('channel');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('communication_templates');
    }
};