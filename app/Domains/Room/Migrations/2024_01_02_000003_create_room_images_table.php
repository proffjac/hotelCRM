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
        Schema::create('room_images', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('room_id')->comment('ID комнаты');
            $table->string('url')->comment('URL изображения');
            $table->boolean('is_primary')->default(false)->comment('Является ли главным изображением');
            $table->unsignedTinyInteger('order')->default(0)->comment('Порядок отображения');
            $table->timestamps();

            // Внешний ключ на rooms
            $table->foreign('room_id')
                ->references('id')
                ->on('rooms')
                ->onDelete('cascade');

            // Индексы
            $table->index('room_id');
            $table->index('is_primary');
            $table->index('order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('room_images');
    }
};