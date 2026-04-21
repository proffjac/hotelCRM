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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Название услуги');
            $table->string('slug')->unique()->comment('URL-слаг услуги');
            $table->text('description')->nullable()->comment('Описание услуги');
            $table->decimal('price', 10, 2)->comment('Цена услуги');
            $table->unsignedSmallInteger('duration')->nullable()->comment('Длительность в минутах');
            $table->unsignedBigInteger('category_id')->nullable()->comment('ID категории услуги');
            $table->boolean('is_active')->default(true)->comment('Активна ли услуга');
            $table->timestamps();

            // Внешний ключ на service_categories
            $table->foreign('category_id')
                ->references('id')
                ->on('service_categories')
                ->onDelete('set null');

            // Индексы
            $table->index('slug');
            $table->index('category_id');
            $table->index('is_active');
            $table->index('price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};