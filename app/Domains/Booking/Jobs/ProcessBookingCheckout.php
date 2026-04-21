<?php

namespace App\Domains\Booking\Jobs;

use App\Domains\Booking\Events\BookingCheckedOut;
use App\Domains\Booking\Models\Booking;
use App\Domains\Finance\Models\Invoice;
use App\Domains\Room\Models\Room;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessBookingCheckout implements ShouldQueue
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
    public int $timeout = 180;

    /**
     * Очередь для выполнения.
     */
    public string $queue = 'bookings';

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Booking $booking,
        public ?string $staffId = null
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        DB::beginTransaction();

        try {
            $booking = $this->booking->fresh(['guest', 'room', 'services']);
            
            // Update booking status
            $previousStatus = $booking->status;
            $booking->status = Booking::STATUS_CHECKED_OUT;
            $booking->checked_out_at = now();
            $booking->save();

            // Update room status to available
            if ($booking->room) {
                $booking->room->status = Room::STATUS_AVAILABLE;
                $booking->room->save();
            }

            // Generate final invoice if needed
            $this->generateFinalInvoice($booking);

            // Update guest stats
            $this->updateGuestStats($booking);

            DB::commit();

            // Dispatch event
            BookingCheckedOut::dispatch($booking, now()->toIso8601String(), $this->staffId);

            Log::info('Booking checkout processed successfully', [
                'booking_id' => $booking->id,
                'booking_number' => $booking->booking_number,
                'previous_status' => $previousStatus,
                'checked_out_at' => now()->toIso8601String(),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to process booking checkout', [
                'booking_id' => $this->booking->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Generate final invoice for the booking.
     */
    protected function generateFinalInvoice(Booking $booking): void
    {
        // Check if there's outstanding balance
        $remainingAmount = $booking->remaining_amount;
        
        if ($remainingAmount > 0) {
            Log::warning('Booking has outstanding balance during checkout', [
                'booking_id' => $booking->id,
                'remaining_amount' => $remainingAmount,
            ]);
        }

        // Create or update final invoice
        $existingInvoice = $booking->invoices()->where('status', '!=', 'paid')->first();
        
        if ($existingInvoice) {
            $existingInvoice->status = 'finalized';
            $existingInvoice->save();
        }
    }

    /**
     * Update guest statistics after checkout.
     */
    protected function updateGuestStats(Booking $booking): void
    {
        $guest = $booking->guest;
        
        if ($guest) {
            $guest->total_stays += 1;
            $guest->total_spent += $booking->total_amount;
            $guest->loyalty_points += (int) ($booking->total_amount / 10); // 1 point per 10 currency spent
            $guest->save();
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Failed to process booking checkout job', [
            'booking_id' => $this->booking->id,
            'error' => $exception->getMessage(),
        ]);
    }
}