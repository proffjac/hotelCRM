<div class="bg-white rounded-lg shadow p-4">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-lg font-semibold text-gray-900">{{ $this->getCheckInsCount() }}</h3>
            <p class="text-sm text-gray-500">заездов сегодня</p>
        </div>
        <div class="flex space-x-2">
            <span class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">
                {{ $this->getConfirmedCount() }} подтверждено
            </span>
            <span class="px-2 py-1 bg-yellow-100 text-yellow-800 text-xs rounded-full">
                {{ $this->getPendingCount() }} ожидает
            </span>
        </div>
    </div>

    <div class="space-y-2">
        @forelse($this->getCheckIns()->limit(5)->get() as $booking)
            <div class="flex items-center justify-between p-2 bg-gray-50 rounded">
                <div>
                    <p class="font-medium text-gray-900">{{ $booking->guest->full_name ?? 'N/A' }}</p>
                    <p class="text-xs text-gray-500">{{ $booking->room->room_number ?? 'N/A' }}</p>
                </div>
                <span class="px-2 py-1 text-xs rounded {{ $booking->status === 'confirmed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                    {{ $booking->status === 'confirmed' ? 'Подтверждено' : 'Ожидает' }}
                </span>
            </div>
        @empty
            <p class="text-sm text-gray-500 text-center py-4">Нет заездов на сегодня</p>
        @endforelse
    </div>

    @if($this->getCheckInsCount() > 5)
        <div class="mt-3 text-center">
            <a href="{{ route('filament.resources.booking-resource.index', ['tableFilters[today_checkin][value]' => true]) }}" class="text-sm text-blue-600 hover:text-blue-800">
                Показать все ({{ $this->getCheckInsCount() }})
            </a>
        </div>
    @endif
</div>