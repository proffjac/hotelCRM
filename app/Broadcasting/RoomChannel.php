<?php

namespace App\Broadcasting;

use App\Models\Room;
use App\Models\User;

class RoomChannel
{
    /**
     * Авторизация пользователя на presence-канале комнаты.
     *
     * @param User $user
     * @param Room $room
     * @return array|null
     */
    public function join(User $user, Room $room): ?array
    {
        // Только авторизованные пользователи могут присоединиться
        if (!$user) {
            return null;
        }

        // Администраторы и менеджеры имеют доступ ко всем комнатам
        if ($user->hasRole(['admin', 'manager'])) {
            return $this->getUserPresenceData($user);
        }

        // Сотрудники имеют доступ к комнатам, за которыми они закреплены
        if ($user->hasRole('staff')) {
            if ($room->staff_id === $user->staff->id ?? null) {
                return $this->getUserPresenceData($user);
            }
        }

        // Гости могут видеть только статус своей комнаты
        if ($user->hasRole('guest')) {
            $guestBooking = $room->bookings()
                ->where('guest_id', $user->guest->id ?? null)
                ->whereIn('status', ['confirmed', 'checked_in'])
                ->first();

            if ($guestBooking) {
                return $this->getUserPresenceData($user);
            }
        }

        return null;
    }

    /**
     * Получение данных о присутствии пользователя.
     *
     * @param User $user
     * @return array
     */
    private function getUserPresenceData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $user->avatar_url ?? null,
            'role' => $user->roles->first()->name ?? 'unknown',
        ];
    }
}