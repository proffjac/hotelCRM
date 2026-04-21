<?php

namespace App\Console\Commands;

use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Models\Service;
use App\Domains\Guest\Models\Guest;
use App\Domains\Room\Models\Room;
use App\Services\Elasticsearch\ElasticsearchIndexManager;
use App\Services\Elasticsearch\ElasticsearchService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Команда для переиндексации данных в Elasticsearch
 *
 * Использование:
 * php artisan elasticsearch:reindex           # Переиндексировать всё
 * php artisan elasticsearch:reindex rooms     # Переиндексировать только комнаты
 * php artisan elasticsearch:reindex guests    # Переиндексировать только гостей
 * php artisan elasticsearch:reindex bookings # Переиндексировать только бронирования
 * php artisan elasticsearch:reindex services # Переиндексировать только услуги
 */
class ElasticsearchReindexCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'elasticsearch:reindex
                            {model? : Модель для переиндексации (rooms, guests, bookings, services)}
                            {--batch=100 : Размер батча для индексации}
                            {--recreate : Пересоздать индекс перед индексацией}';

    /**
     * @var string
     */
    protected $description = 'Переиндексировать данные в Elasticsearch';

    /**
     * @var ElasticsearchIndexManager
     */
    protected ElasticsearchIndexManager $indexManager;

    /**
     * @var ElasticsearchService
     */
    protected ElasticsearchService $elasticsearch;

    /**
     * @var array Модель -> (Индекс, Модельный класс)
     */
    protected array $modelMap = [
        'rooms' => ['index' => 'rooms', 'model' => Room::class],
        'guests' => ['index' => 'guests', 'model' => Guest::class],
        'bookings' => ['index' => 'bookings', 'model' => Booking::class],
        'services' => ['index' => 'services', 'model' => Service::class],
    ];

    /**
     * @param ElasticsearchIndexManager $indexManager
     * @param ElasticsearchService $elasticsearch
     */
    public function __construct(
        ElasticsearchIndexManager $indexManager,
        ElasticsearchService $elasticsearch
    ) {
        parent::__construct();
        $this->indexManager = $indexManager;
        $this->elasticsearch = $elasticsearch;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Проверяем подключение к Elasticsearch
        if (!$this->elasticsearch->ping()) {
            $this->error('Не удалось подключиться к Elasticsearch. Проверьте настройки.');
            return Command::FAILURE;
        }

        $model = $this->argument('model');
        $batchSize = (int) $this->option('batch');
        $recreate = $this->option('recreate');

        // Если указана конкретная модель
        if ($model) {
            if (!isset($this->modelMap[$model])) {
                $this->error("Неизвестная модель: {$model}");
                $this->info('Доступные модели: ' . implode(', ', array_keys($this->modelMap)));
                return Command::FAILURE;
            }

            return $this->reindexSingle($model, $batchSize, $recreate);
        }

        // Переиндексируем все модели
        return $this->reindexAll($batchSize, $recreate);
    }

    /**
     * Переиндексировать одну модель.
     */
    protected function reindexSingle(string $model, int $batchSize, bool $recreate): int
    {
        $config = $this->modelMap[$model];
        $index = $config['index'];
        $modelClass = $config['model'];

        $this->info("Переиндексация {$model}...");

        // Проверяем существование индекса
        if (!$this->indexManager->indexExists($index)) {
            $this->warn("Индекс {$index} не существует. Сначала создайте его: php artisan elasticsearch:setup");
            return Command::FAILURE;
        }

        // Пересоздаём индекс, если указан флаг
        if ($recreate) {
            $this->warn("Удаление индекса {$index}...");
            $deleteResult = $this->indexManager->deleteIndex($index);

            if (!$deleteResult['success']) {
                $this->error("Не удалось удалить индекс: {$deleteResult['message']}");
                return Command::FAILURE;
            }

            $this->info("Создание индекса {$index}...");
            $createResult = $this->indexManager->createIndex($index);

            if (!$createResult['success']) {
                $this->error("Не удалось создать индекс: {$createResult['message']}");
                return Command::FAILURE;
            }
        }

        return $this->indexModel($model, $index, $modelClass, $batchSize);
    }

    /**
     * Переиндексировать все модели.
     */
    protected function reindexAll(int $batchSize, bool $recreate): int
    {
        $this->info('Полная переиндексация...');
        $this->newLine();

        $results = [];
        $failed = false;

        foreach ($this->modelMap as $model => $config) {
            $this->info("--- {$model} ---");

            $result = $this->reindexSingle($model, $batchSize, $recreate);

            if ($result !== Command::SUCCESS) {
                $failed = true;
            }

            $results[$model] = $result;
            $this->newLine();
        }

        // Выводим итоги
        $this->info('=== Итоги ===');
        foreach ($results as $model => $result) {
            $status = $result === Command::SUCCESS ? '<fg=green>OK</>' : '<fg=red>FAILED</>';
            $this->line("{$model}: {$status}");
        }

        return $failed ? Command::FAILURE : Command::SUCCESS;
    }

    /**
     * Индексировать модель.
     */
    protected function indexModel(string $modelName, string $index, string $modelClass, int $batchSize): int
    {
        $total = $modelClass::count();

        if ($total === 0) {
            $this->warn('Нет данных для индексации.');
            return Command::SUCCESS;
        }

        $this->info("Всего записей: {$total}");

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $indexed = 0;
        $errors = 0;
        $documents = [];

        $modelClass::with([])->chunk($batchSize, function ($records) use (
            $index,
            $modelName,
            $modelClass,
            &$indexed,
            &$errors,
            &$documents,
            $bar
        ) {
            foreach ($records as $record) {
                $document = $this->transformToDocument($modelName, $record);

                if ($document !== null) {
                    $documents[] = [
                        'id' => $record->id,
                        'body' => $document,
                    ];
                }

                // Индексируем батчами
                if (count($documents) >= $batchSize) {
                    $result = $this->elasticsearch->bulk($index, $documents);

                    if ($result['success']) {
                        $indexed += count($documents) - count($result['failed_items']);
                        $errors += count($result['failed_items']);
                    } else {
                        $errors += count($documents);
                    }

                    $documents = [];
                }

                $bar->advance();
            }
        });

        // Индексируем оставшиеся документы
        if (count($documents) > 0) {
            $result = $this->elasticsearch->bulk($index, $documents);

            if ($result['success']) {
                $indexed += count($documents) - count($result['failed_items']);
                $errors += count($result['failed_items']);
            } else {
                $errors += count($documents);
            }

            $bar->advance(count($documents));
        }

        $bar->finish();
        $this->newLine();

        // Принудительный refresh
        $this->elasticsearch->refresh($index);

        $this->info("Проиндексировано: {$indexed}");

        if ($errors > 0) {
            $this->warn("Ошибок: {$errors}");
        }

        return $errors > 0 ? Command::FAILURE : Command::SUCCESS;
    }

    /**
     * Преобразовать модель в документ Elasticsearch.
     */
    protected function transformToDocument(string $modelName, $model): ?array
    {
        try {
            switch ($modelName) {
                case 'rooms':
                    return $this->transformRoom($model);
                case 'guests':
                    return $this->transformGuest($model);
                case 'bookings':
                    return $this->transformBooking($model);
                case 'services':
                    return $this->transformService($model);
                default:
                    return null;
            }
        } catch (\Exception $e) {
            Log::error("Error transforming {$modelName} {$model->id}: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * Преобразовать комнату в документ.
     */
    protected function transformRoom(Room $room): array
    {
        $document = [
            'id' => $room->id,
            'room_number' => $room->room_number,
            'floor' => $room->floor,
            'category_id' => $room->category_id,
            'status' => $room->status,
            'capacity' => $room->capacity,
            'size' => $room->size,
            'description' => $room->description,
            'amenities' => $room->amenities ?? [],
            'created_at' => $room->created_at?->toIso8601String(),
            'updated_at' => $room->updated_at?->toIso8601String(),
        ];

        if ($room->relationLoaded('category') && $room->category) {
            $document['category_name'] = $room->category->name;
            $document['category_description'] = $room->category->description;
        }

        return $document;
    }

    /**
     * Преобразовать гостя в документ.
     */
    protected function transformGuest(Guest $guest): array
    {
        return [
            'id' => $guest->id,
            'user_id' => $guest->user_id,
            'first_name' => $guest->first_name,
            'last_name' => $guest->last_name,
            'full_name' => trim("{$guest->first_name} {$guest->last_name}"),
            'email' => $guest->email,
            'phone' => $guest->phone,
            'date_of_birth' => $guest->date_of_birth?->format('Y-m-d'),
            'gender' => $guest->gender,
            'passport_number' => $guest->passport_number,
            'address' => $guest->address,
            'city' => $guest->city,
            'country' => $guest->country,
            'loyalty_level' => $guest->loyalty_level,
            'loyalty_points' => $guest->loyalty_points ?? 0,
            'total_stays' => $guest->total_stays ?? 0,
            'total_spent' => $guest->total_spent ?? 0,
            'created_at' => $guest->created_at?->toIso8601String(),
            'updated_at' => $guest->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Преобразовать бронирование в документ.
     */
    protected function transformBooking(Booking $booking): array
    {
        $document = [
            'id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'guest_id' => $booking->guest_id,
            'room_id' => $booking->room_id,
            'check_in' => $booking->check_in?->toIso8601String(),
            'check_out' => $booking->check_out?->toIso8601String(),
            'adults' => $booking->adults,
            'children' => $booking->children ?? 0,
            'infants' => $booking->infants ?? 0,
            'booking_type' => $booking->booking_type,
            'source' => $booking->source,
            'status' => $booking->status,
            'special_requests' => $booking->special_requests,
            'created_at' => $booking->created_at?->toIso8601String(),
            'updated_at' => $booking->updated_at?->toIso8601String(),
        ];

        if ($booking->relationLoaded('guest') && $booking->guest) {
            $document['guest_name'] = trim("{$booking->guest->first_name} {$booking->guest->last_name}");
            $document['guest_email'] = $booking->guest->email;
        }

        if ($booking->relationLoaded('room') && $booking->room) {
            $document['room_number'] = $booking->room->room_number;
        }

        return $document;
    }

    /**
     * Преобразовать услугу в документ.
     */
    protected function transformService(Service $service): array
    {
        $document = [
            'id' => $service->id,
            'name' => $service->name,
            'slug' => $service->slug,
            'description' => $service->description,
            'price' => $service->price,
            'duration' => $service->duration,
            'category_id' => $service->category_id,
            'is_active' => $service->is_active ?? true,
            'created_at' => $service->created_at?->toIso8601String(),
            'updated_at' => $service->updated_at?->toIso8601String(),
        ];

        if ($service->relationLoaded('category') && $service->category) {
            $document['category_name'] = $service->category->name;
        }

        return $document;
    }
}