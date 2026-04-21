<?php

namespace App\Broadcasting;

use App\Models\Booking;
use App\Models\User;

class BookingChannel
{
    /**
     * Авторизация пользователя на канале бронирования.
     *
     * @param User $user
     * @param Booking $booking
     * @return bool
     */
    public function join(User $user, Booking $booking): bool
    {
        // Администраторы и менеджеры имеют доступ ко всем бронированиям
        if ($user->hasRole(['admin', 'manager'])) {
            return true;
        }

        // Сотрудники имеют доступ к бронированиям, связанным с их работой
        if ($user->hasRole('staff')) {
            return $this->isStaffRelatedToBooking($user, $booking);
        }

        // Гости могут видеть только свои бронирования
        if ($user->hasRole('guest')) {
            return $this->isGuestRelatedToBooking($user, $booking);
        }

        return false;
    }

    /**
     * Проверка, связан ли сотрудник с бронированием.
     */
    private function isStaffRelatedToBooking(User $user, Booking $booking): bool
    {
        // Проверяем, закреплен ли сотрудник за тем же номером
        if ($booking->room && $booking->room->staff_id === $user->staff->id ?? null) {
            return true;
        }

        // Проверяем, обслуживал ли сотрудник это бронирование
        return $booking->services()
            ->where('staff_id', $user->staff->id ?? null)
            ->exists();
    }

    /**
     * Проверка, связан ли гость с бронированием.
     */
    private function isGuestRelatedToBooking(User $user, Booking $booking): bool
    {
        return $booking->guest_id === $user->guest->id ?? null;
    }
}