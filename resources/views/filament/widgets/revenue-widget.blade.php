<div class="grid grid-cols-2 gap-4">
    <!-- Income -->
    <div class="bg-green-50 rounded-lg p-4">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-green-600">Доход</p>
                <p class="text-xl font-bold text-green-900">{{ number_format($this->getTodayIncome(), 0, ',', ' ') }} ₽</p>
            </div>
            <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
        </div>
        <p class="text-xs text-green-500 mt-2">{{ $this->getTransactionCount() }} транзакций</p>
    </div>

    <!-- Expenses -->
    <div class="bg-red-50 rounded-lg p-4">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-red-600">Расходы</p>
                <p class="text-xl font-bold text-red-900">{{ number_format($this->getTodayExpenses(), 0, ',', ' ') }} ₽</p>
            </div>
            <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
            </svg>
        </div>
    </div>

    <!-- Net Revenue -->
    <div class="col-span-2 bg-blue-50 rounded-lg p-4">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-blue-600">Чистая выручка</p>
                <p class="text-2xl font-bold text-blue-900">{{ number_format($this->getNetRevenue(), 0, ',', ' ') }} ₽</p>
            </div>
            @if($this->getPendingPayments() > 0)
                <div class="text-right">
                    <p class="text-xs text-blue-500">Ожидает</p>
                    <p class="text-sm font-medium text-blue-700">{{ number_format($this->getPendingPayments(), 0, ',', ' ') }} ₽</p>
                </div>
            @endif
        </div>
    </div>
</div>