<?php

namespace App\Domains\Booking\Jobs;

use App\Domains\Booking\Models\Booking;
use App\Domains\Guest\Models\Guest;
use App\Jobs\SendEmailJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendBookingReminderEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Количество попыток выполнения.
     */
    public int $tries = 3;

    /**
     * Время до повторной попытки (секунды).
     */
    public int $backoff = 60;

    /**
     * Максимальное время выполнения.
     */
    public int $timeout = 120;

    /**
     * Очередь для выполнения.
     */
    public string $queue = 'emails';

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Booking $booking,
        public ?Guest $guest = null
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $guest = $this->guest ?? $this->booking->guest;
        
        if (!$guest || !$guest->email) {
            Log::warning('Cannot send booking reminder email: guest email not found', [
                'booking_id' => $this->booking->id,
                'guest_id' => $guest?->id,
            ]);
            return;
        }

        $daysUntilCheckIn = now()->diffInDays($this->booking->check_in, false);

        $subject = sprintf(
            'Напоминание о заезде #%s через %d дней',
            $this->booking->booking_number,
            $daysUntilCheckIn
        );

        $data = [
            'booking' => $this->booking,
            'guest' => $guest,
            'room' => $this->booking->room,
            'check_in' => $this->booking->check_in,
            'check_out' => $this->booking->check_out,
            'nights' => $this->booking->nights,
            'days_until_check_in' => $daysUntilCheckIn,
            'total_amount' => $this->booking->total_amount,
            'remaining_amount' => $this->booking->remaining_amount,
        ];

        SendEmailJob::dispatch(
            $guest->email,
            $subject,
            'emails.booking.reminder',
            $data
        )->onQueue('emails');

        Log::info('Booking reminder email job dispatched', [
            'booking_id' => $this->booking->id,
            'guest_email' => $guest->email,
            'days_until_check_in' => $daysUntilCheckIn,
        ]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Failed to send booking reminder email', [
            'booking_id' => $this->booking->id,
            'error' => $exception->getMessage(),
        ]);
    }
}