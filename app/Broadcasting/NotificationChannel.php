<?php

namespace App\Broadcasting;

use App\Models\User;

class NotificationChannel
{
    /**
     * Авторизация пользователя на private-канале уведомлений.
     *
     * @param User $user
     * @param int $userId
     * @return bool
     */
    public function join(User $user, int $userId): bool
    {
        // Пользователь может видеть только свои уведомления
        return $user->id === $userId;
    }
}