<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
        <div>
            <h3 class="text-lg font-semibold text-gray-900">Последние бронирования</h3>
            <p class="text-sm text-gray-500">Недавно созданные бронирования</p>
        </div>
        <div class="flex space-x-3">
            <span class="px-2 py-1 bg-yellow-100 text-yellow-800 text-xs rounded-full">
                {{ $this->getPendingCount() }} ожидает
            </span>
            <span class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">
                {{ $this->getConfirmedCount() }} подтверждено
            </span>
        </div>
    </div>

    <div class="divide-y divide-gray-200">
        @forelse($this->getRecentBookings()->limit(10)->get() as $booking)
            <div class="px-4 py-3 flex items-center justify-between hover:bg-gray-50">
                <div class="flex items-center space-x-3">
                    <div class="flex-shrink-0">
                        <div class="w-10 h-10 bg-gray-100 rounded-full flex items-center justify-center">
                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        </div>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-900">{{ $booking->guest->full_name ?? 'N/A' }}</p>
                        <p class="text-xs text-gray-500">{{ $booking->booking_number }}</p>
                    </div>
                </div>
                <div class="flex items-center space-x-3">
                    <div class="text-right">
                        <p class="text-sm text-gray-900">{{ $booking->room->room_number ?? 'N/A' }}</p>
                        <p class="text-xs text-gray-500">{{ $booking->check_in?->format('d.m.Y') }} - {{ $booking->check_out?->format('d.m.Y') }}</p>
                    </div>
                    <span class="px-2 py-1 text-xs rounded {{ match($booking->status) {
                        'confirmed' => 'bg-green-100 text-green-800',
                        'pending' => 'bg-yellow-100 text-yellow-800',
                        'checked_in' => 'bg-blue-100 text-blue-800',
                        'checked_out' => 'bg-gray-100 text-gray-800',
                        'cancelled' => 'bg-red-100 text-red-800',
                        default => 'bg-gray-100 text-gray-800'
                    } }}">
                        {{ match($booking->status) {
                            'pending' => 'Ожидает',
                            'confirmed' => 'Подтв.',
                            'checked_in' => 'Заселён',
                            'checked_out' => 'Выселен',
                            'cancelled' => 'Отменено',
                            default => $booking->status
                        } }}
                    </span>
                </div>
            </div>
        @empty
            <div class="px-4 py-8 text-center">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <p class="mt-2 text-sm text-gray-500">Нет бронирований</p>
            </div>
        @endforelse
    </div>

    <div class="px-4 py-3 bg-gray-50 border-t border-gray-200">
        <a href="{{ route('filament.resources.booking-resource.index') }}" class="text-sm text-blue-600 hover:text-blue-800 flex items-center justify-center">
            Все бронирования
            <svg class="ml-1 w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
            </svg>
        </a>
    </div>
</div>