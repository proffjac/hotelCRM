<?php

namespace App\Console\Commands;

use App\Services\Elasticsearch\ElasticsearchIndexManager;
use App\Services\Elasticsearch\ElasticsearchService;
use Illuminate\Console\Command;

/**
 * Команда для удаления Elasticsearch индексов
 *
 * Использование:
 * php artisan elasticsearch:delete-index            # Удалить все индексы
 * php artisan elasticsearch:delete-index rooms       # Удалить индекс rooms
 * php artisan elasticsearch:delete-index --info      # Показать информацию об индексах
 */
class ElasticsearchDeleteIndexCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'elasticsearch:delete-index
                            {model? : Индекс для удаления (rooms, guests, bookings, services)}
                            {--force : Принудительное удаление без подтверждения}
                            {--info : Показать информацию об индексах}';

    /**
     * @var string
     */
    protected $description = 'Удалить Elasticsearch индексы';

    /**
     * @var ElasticsearchIndexManager
     */
    protected ElasticsearchIndexManager $indexManager;

    /**
     * @var ElasticsearchService
     */
    protected ElasticsearchService $elasticsearch;

    /**
     * Доступные индексы.
     *
     * @var array
     */
    protected array $availableIndices = ['rooms', 'guests', 'bookings', 'services'];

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

        // Если указан флаг --info
        if ($this->option('info')) {
            return $this->showIndexInfo();
        }

        $model = $this->argument('model');

        // Если указана конкретная модель
        if ($model) {
            if (!in_array($model, $this->availableIndices)) {
                $this->error("Неизвестный индекс: {$model}");
                $this->info('Доступные индексы: ' . implode(', ', $this->availableIndices));
                return Command::FAILURE;
            }

            return $this->deleteIndex($model);
        }

        // Удаляем все индексы
        return $this->deleteAllIndices();
    }

    /**
     * Удалить конкретный индекс.
     */
    protected function deleteIndex(string $index): int
    {
        $fullName = $this->indexManager->getIndexName($index);

        // Проверяем существование индекса
        if (!$this->indexManager->indexExists($index)) {
            $this->warn("Индекс {$fullName} не существует.");
            return Command::SUCCESS;
        }

        // Получаем количество документов
        $docCount = $this->indexManager->getDocumentCount($index);
        $this->info("Индекс: {$fullName}");
        $this->info("Документов: {$docCount}");

        // Запрашиваем подтверждение, если не указан флаг --force
        if (!$this->option('force')) {
            if (!$this->confirm("Вы уверены, что хотите удалить индекс {$fullName}?")) {
                $this->info('Операция отменена.');
                return Command::SUCCESS;
            }
        }

        $this->info("Удаление индекса {$fullName}...");

        $result = $this->indexManager->deleteIndex($index);

        if ($result['success']) {
            $this->info("<fg=green>Индекс {$fullName} успешно удален.</>");
            return Command::SUCCESS;
        } else {
            $this->error("Ошибка при удалении индекса: {$result['message']}");
            return Command::FAILURE;
        }
    }

    /**
     * Удалить все индексы.
     */
    protected function deleteAllIndices(): int
    {
        $existingIndices = [];

        foreach ($this->availableIndices as $index) {
            if ($this->indexManager->indexExists($index)) {
                $existingIndices[$index] = $this->indexManager->getDocumentCount($index);
            }
        }

        if (empty($existingIndices)) {
            $this->warn('Нет существующих индексов для удаления.');
            return Command::SUCCESS;
        }

        $this->info('Существующие индексы:');
        foreach ($existingIndices as $index => $count) {
            $fullName = $this->indexManager->getIndexName($index);
            $this->line("  - {$fullName}: {$count} документов");
        }

        // Запрашиваем подтверждение, если не указан флаг --force
        if (!$this->option('force')) {
            if (!$this->confirm('Вы уверены, что хотите удалить все эти индексы?')) {
                $this->info('Операция отменена.');
                return Command::SUCCESS;
            }
        }

        $this->newLine();
        $this->info('Удаление индексов...');

        $bar = $this->output->createProgressBar(count($existingIndices));
        $bar->start();

        $deleted = [];
        $failed = [];

        foreach ($existingIndices as $index => $count) {
            $result = $this->indexManager->deleteIndex($index);

            if ($result['success']) {
                $deleted[] = $index;
                $this->line('');
                $this->line("  <fg=green>{$index}</>: удален");
            } else {
                $failed[$index] = $result['message'];
                $this->line('');
                $this->line("  <fg=red>{$index}</>: ошибка - {$result['message']}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        // Выводим итоги
        $this->newLine();
        $this->info('=== Итоги ===');
        $this->info('Удалено: ' . count($deleted));

        if (!empty($deleted)) {
            foreach ($deleted as $index) {
                $this->line("  - {$index}");
            }
        }

        if (!empty($failed)) {
            $this->newLine();
            $this->error('Ошибки при удалении:');
            foreach ($failed as $index => $message) {
                $this->line("  - {$index}: {$message}");
            }
        }

        return empty($failed) ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * Показать информацию об индексах.
     */
    protected function showIndexInfo(): int
    {
        $this->info('Информация об индексах:');
        $this->newLine();

        $tableData = [];

        foreach ($this->availableIndices as $index) {
            $fullName = $this->indexManager->getIndexName($index);
            $exists = $this->indexManager->indexExists($index);
            $docCount = $exists ? $this->indexManager->getDocumentCount($index) : 0;

            // Получаем настройки, если индекс существует
            $settings = null;
            if ($exists) {
                $settingsInfo = $this->indexManager->getSettings($index);
                if ($settingsInfo['success'] && isset($settingsInfo['settings'][$fullName]['settings'])) {
                    $indexSettings = $settingsInfo['settings'][$fullName]['settings'];
                    $shards = $indexSettings['index']['number_of_shards'] ?? 'N/A';
                    $replicas = $indexSettings['index']['number_of_replicas'] ?? 'N/A';
                    $settings = "shards: {$shards}, replicas: {$replicas}";
                }
            }

            $tableData[] = [
                $index,
                $fullName,
                $exists ? '<fg=green>Да</>' : '<fg=red>Нет</>',
                $docCount,
                $settings ?? '-',
            ];
        }

        $this->table(
            ['Индекс', 'Полное имя', 'Существует', 'Документов', 'Настройки'],
            $tableData
        );

        return Command::SUCCESS;
    }
}