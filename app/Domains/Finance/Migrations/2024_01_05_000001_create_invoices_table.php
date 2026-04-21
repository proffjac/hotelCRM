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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id')->comment('ID бронирования');
            $table->string('invoice_number', 20)->unique()->comment('Номер счета');
            $table->string('guest_name')->comment('Имя гостя для счета');
            $table->string('guest_email')->comment('Email гостя для счета');
            $table->text('guest_address')->nullable()->comment('Адрес гостя для счета');
            $table->decimal('subtotal', 12, 2)->default(0)->comment('Подытог');
            $table->decimal('tax', 12, 2)->default(0)->comment('Налог');
            $table->decimal('discount', 12, 2)->default(0)->comment('Скидка');
            $table->decimal('total', 12, 2)->default(0)->comment('Итого');
            $table->string('currency', 3)->default('USD')->comment('Валюта (ISO код)');
            $table->enum('status', ['draft', 'issued', 'sent', 'paid', 'partial', 'overdue', 'cancelled', 'refunded'])
                ->default('draft')
                ->comment('Статус счета');
            $table->date('due_date')->nullable()->comment('Срок оплаты');
            $table->timestamp('issued_at')->nullable()->comment('Дата выставления');
            $table->timestamp('paid_at')->nullable()->comment('Дата оплаты');
            $table->timestamps();

            // Внешний ключ на bookings
            $table->foreign('booking_id')
                ->references('id')
                ->on('bookings')
                ->onDelete('restrict');

            // Индексы
            $table->index('invoice_number');
            $table->index('booking_id');
            $table->index('guest_email');
            $table->index('status');
            $table->index('due_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};