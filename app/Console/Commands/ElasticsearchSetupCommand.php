<?php

namespace App\Console\Commands;

use App\Services\Elasticsearch\ElasticsearchIndexManager;
use App\Services\Elasticsearch\ElasticsearchService;
use Illuminate\Console\Command;

/**
 * Команда для создания всех Elasticsearch индексов
 *
 * Использование:
 * php artisan elasticsearch:setup
 */
class ElasticsearchSetupCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'elasticsearch:setup
                            {--force : Принудительно пересоздать индексы, если они существуют}
                            {--info : Показать информацию о существующих индексах}';

    /**
     * @var string
     */
    protected $description = 'Создать все Elasticsearch индексы для Hotel CRM';

    /**
     * @var ElasticsearchIndexManager
     */
    protected ElasticsearchIndexManager $indexManager;

    /**
     * @var ElasticsearchService
     */
    protected ElasticsearchService $elasticsearch;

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

        $this->info('Подключение к Elasticsearch установлено.');

        // Показываем информацию о кластере
        $health = $this->elasticsearch->clusterHealth();
        if ($health['success']) {
            $this->info("Кластер: {$health['response']['cluster_name']}");
            $this->info("Статус: {$health['response']['status']}");
        }

        // Если указан флаг --info
        if ($this->option('info')) {
            return $this->showIndexInfo();
        }

        // Если указан флаг --force, сначала удаляем все индексы
        if ($this->option('force')) {
            if ($this->confirm('Все существующие индексы будут удалены. Продолжить?')) {
                $this->warn('Удаление существующих индексов...');
                $results = $this->indexManager->deleteAllIndices();

                foreach ($results as $index => $result) {
                    if ($result['success']) {
                        $this->line("  <fg=yellow>{$index}</>: удален");
                    } else {
                        $this->line("  <fg=red>{$index}</>: {$result['message']}");
                    }
                }
            } else {
                $this->info('Операция отменена.');
                return Command::SUCCESS;
            }
        }

        $this->info('Создание индексов...');

        $indices = $this->indexManager->getAvailableIndices();
        $bar = $this->output->createProgressBar(count($indices));
        $bar->start();

        $created = [];
        $failed = [];

        foreach ($indices as $index) {
            $result = $this->indexManager->createIndex($index);

            if ($result['success']) {
                $created[] = $index;
                $this->line('');
                $this->line("  <fg=green>{$index}</>: создан");
            } else {
                $failed[$index] = $result['message'];
                $this->line('');
                $this->line("  <fg=red>{$index}</>: ошибка - {$result['message']}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        // Выводим результаты
        $this->newLine();
        $this->info('=== Результаты ===');

        if (count($created) > 0) {
            $this->info('Создано индексов: ' . count($created));
            foreach ($created as $index) {
                $this->line("  - {$index}");
            }
        }

        if (count($failed) > 0) {
            $this->error('Ошибки при создании индексов: ' . count($failed));
            foreach ($failed as $index => $message) {
                $this->line("  - {$index}: {$message}");
            }
        }

        if (count($created) > 0 && count($failed) === 0) {
            $this->newLine();
            $this->info('Все индексы успешно созданы!');
        }

        return count($failed) > 0 ? Command::FAILURE : Command::SUCCESS;
    }

    /**
     * Показать информацию о существующих индексах.
     */
    protected function showIndexInfo(): int
    {
        $this->info('Информация о индексах:');
        $this->newLine();

        $indices = $this->indexManager->getAvailableIndices();
        $tableData = [];

        foreach ($indices as $index) {
            $fullName = $this->indexManager->getIndexName($index);
            $exists = $this->indexManager->indexExists($index);
            $docCount = $exists ? $this->indexManager->getDocumentCount($index) : 0;

            $tableData[] = [
                $index,
                $fullName,
                $exists ? '<fg=green>Да</>' : '<fg=red>Нет</>',
                $docCount,
            ];
        }

        $this->table(
            ['Индекс', 'Полное имя', 'Существует', 'Документов'],
            $tableData
        );

        return Command::SUCCESS;
    }
}