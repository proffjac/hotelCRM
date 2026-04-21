<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

/**
 * Job для отправки email через очередь Redis
 * 
 * Использование:
 * SendEmailJob::dispatch($recipient, $subject, $view, $data)
 *     ->onQueue('emails');
 * 
 * Или с задержкой:
 * SendEmailJob::dispatch($recipient, $subject, $view, $data)
 *     ->delay(now()->addMinutes(5))
 *     ->onQueue('emails');
 */
class SendEmailJob implements ShouldQueue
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
     * Создать новый экземпляр job.
     */
    public function __construct(
        public string $recipient,
        public string $subject,
        public string $view,
        public array $data = [],
        public ?string $fromAddress = null,
        public ?string $fromName = null
    ) {}

    /**
     * Выполнить job.
     */
    public function handle(): void
    {
        try {
            Mail::send(
                $this->view,
                $this->data,
                function ($message) {
                    $message->to($this->recipient)
                        ->subject($this->subject);
                    
                    if ($this->fromAddress) {
                        $message->from($this->fromAddress, $this->fromName ?? config('app.name'));
                    }
                }
            );

            Log::info("Email sent successfully", [
                'recipient' => $this->recipient,
                'subject' => $this->subject,
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send email", [
                'recipient' => $this->recipient,
                'subject' => $this->subject,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Обработать неудачную попытку.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Email job failed permanently", [
            'recipient' => $this->recipient,
            'subject' => $this->subject,
            'error' => $exception->getMessage(),
        ]);
    }

    /**
     * Определить очередь по умолчанию.
     */
    public function via(): string
    {
        return 'redis-emails';
    }
}