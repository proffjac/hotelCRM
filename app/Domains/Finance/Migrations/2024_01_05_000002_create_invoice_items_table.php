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
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_id')->comment('ID счета');
            $table->string('description')->comment('Описание позиции');
            $table->decimal('quantity', 10, 2)->default(1)->comment('Количество');
            $table->decimal('unit_price', 10, 2)->comment('Цена за единицу');
            $table->decimal('total', 12, 2)->comment('Итого по позиции');
            $table->timestamps();

            // Внешний ключ на invoices
            $table->foreign('invoice_id')
                ->references('id')
                ->on('invoices')
                ->onDelete('cascade');

            // Индексы
            $table->index('invoice_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};