<?php

namespace App\Broadcasting;

use App\Models\User;

class StaffChannel
{
    /**
     * Авторизация пользователя на presence-канале персонала.
     *
     * @param User $user
     * @return array|null
     */
    public function join(User $user): ?array
    {
        // Только авторизованные пользователи могут присоединиться
        if (!$user) {
            return null;
        }

        // Только персонал и администраторы могут видеть активность персонала
        if (!$user->hasRole(['admin', 'manager', 'staff'])) {
            return null;
        }

        return $this->getUserPresenceData($user);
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
            'staff_id' => $user->staff->id ?? null,
            'department' => $user->staff->department ?? null,
            'status' => 'online',
            'last_activity' => now()->toIso8601String(),
        ];
    }
}