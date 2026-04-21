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
        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->comment('ID связанного пользователя (если есть)');
            $table->string('first_name')->comment('Имя гостя');
            $table->string('last_name')->comment('Фамилия гостя');
            $table->string('email')->comment('Email гостя');
            $table->string('phone')->nullable()->comment('Телефон гостя');
            $table->date('date_of_birth')->nullable()->comment('Дата рождения');
            $table->enum('gender', ['male', 'female', 'other', 'prefer_not_to_say'])->nullable()->comment('Пол');
            $table->string('passport_number')->nullable()->comment('Номер паспорта');
            $table->string('passport_issued_by')->nullable()->comment('Кем выдан паспорт');
            $table->date('passport_issue_date')->nullable()->comment('Дата выдачи паспорта');
            $table->date('passport_expiry_date')->nullable()->comment('Срок действия паспорта');
            $table->text('address')->nullable()->comment('Адрес');
            $table->string('city')->nullable()->comment('Город');
            $table->string('country')->nullable()->comment('Страна');
            $table->enum('loyalty_level', ['none', 'bronze', 'silver', 'gold', 'platinum'])
                ->default('none')
                ->comment('Уровень лояльности');
            $table->unsignedInteger('loyalty_points')->default(0)->comment('Баллы лояльности');
            $table->unsignedInteger('total_stays')->default(0)->comment('Всего проживаний');
            $table->decimal('total_spent', 12, 2)->default(0)->comment('Всего потрачено');
            $table->text('notes')->nullable()->comment('Заметки о госте');
            $table->timestamps();
            $table->softDeletes();

            // Внешний ключ на users
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('set null');

            // Индексы
            $table->index('email');
            $table->index('phone');
            $table->index('last_name');
            $table->index('loyalty_level');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guests');
    }
};