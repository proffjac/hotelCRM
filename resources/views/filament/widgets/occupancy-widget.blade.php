<div class="grid grid-cols-4 gap-4">
    <!-- Occupancy Rate -->
    <div class="bg-white rounded-lg p-4 shadow">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Загрузка</p>
                <p class="text-2xl font-bold text-gray-900">{{ $this->getOccupancyRate() }}%</p>
            </div>
            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                </svg>
            </div>
        </div>
        <div class="mt-2">
            <div class="w-full bg-gray-200 rounded-full h-2">
                <div class="bg-blue-600 h-2 rounded-full" style="width: {{ $this->getOccupancyRate() }}%"></div>
            </div>
        </div>
    </div>

    <!-- Occupied Rooms -->
    <div class="bg-white rounded-lg p-4 shadow">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Занято</p>
                <p class="text-2xl font-bold text-green-600">{{ $this->getOccupiedRooms() }}</p>
            </div>
            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
        </div>
        <p class="text-xs text-gray-400 mt-2">из {{ $this->getTotalRooms() }} номеров</p>
    </div>

    <!-- Available Rooms -->
    <div class="bg-white rounded-lg p-4 shadow">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Доступно</p>
                <p class="text-2xl font-bold text-blue-600">{{ $this->getAvailableRooms() }}</p>
            </div>
            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
        </div>
        <p class="text-xs text-gray-400 mt-2">готово к заселению</p>
    </div>

    <!-- Maintenance -->
    <div class="bg-white rounded-lg p-4 shadow">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Обслуживание</p>
                <p class="text-2xl font-bold text-orange-600">{{ $this->getMaintenanceRooms() + $this->getCleaningRooms() }}</p>
            </div>
            <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center">
                <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
            </div>
        </div>
        <p class="text-xs text-gray-400 mt-2">{{ $this->getMaintenanceRooms() }} на обсл., {{ $this->getCleaningRooms() }} уборка</p>
    </div>
</div>