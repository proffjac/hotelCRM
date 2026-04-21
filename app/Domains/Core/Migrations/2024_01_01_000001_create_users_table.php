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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique()->comment('Уникальный email пользователя');
            $table->string('password')->comment('Хэшированный пароль');
            $table->string('name')->comment('Полное имя пользователя');
            $table->string('phone')->nullable()->comment('Номер телефона');
            $table->string('avatar')->nullable()->comment('URL аватара');
            $table->boolean('is_active')->default(true)->comment('Активен ли пользователь');
            $table->timestamp('email_verified_at')->nullable()->comment('Дата верификации email');
            $table->string('remember_token')->nullable()->comment('Токен запоминания');
            $table->timestamps();
            $table->softDeletes()->comment('Дата удаления');

            // Индексы
            $table->index('email');
            $table->index('is_active');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};