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
        Schema::create('finances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id')->nullable()->comment('ID бронирования (если связано)');
            $table->enum('type', ['income', 'expense'])->comment('Тип: income-доход, expense-расход');
            $table->string('category')->comment('Категория финансовой операции');
            $table->text('description')->nullable()->comment('Описание операции');
            $table->decimal('amount', 12, 2)->comment('Сумма');
            $table->string('currency', 3)->default('USD')->comment('Валюта (ISO код)');
            $table->enum('payment_method', ['cash', 'credit_card', 'debit_card', 'bank_transfer', 'online', 'check', 'voucher'])
                ->nullable()
                ->comment('Метод оплаты');
            $table->enum('payment_status', ['pending', 'completed', 'failed', 'refunded', 'cancelled'])
                ->default('pending')
                ->comment('Статус оплаты');
            $table->string('transaction_id')->nullable()->comment('ID транзакции');
            $table->string('reference_number')->nullable()->comment('Номер ссылки/чека');
            $table->timestamp('invoiced_at')->nullable()->comment('Дата выставления счета');
            $table->timestamp('paid_at')->nullable()->comment('Дата оплаты');
            $table->timestamps();

            // Внешний ключ на bookings
            $table->foreign('booking_id')
                ->references('id')
                ->on('bookings')
                ->onDelete('set null');

            // Индексы
            $table->index('booking_id');
            $table->index('type');
            $table->index('category');
            $table->index('payment_status');
            $table->index('transaction_id');
            $table->index('paid_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('finances');
    }
};