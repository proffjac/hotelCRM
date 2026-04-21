<?php

namespace App\Providers;

use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Models\Service;
use App\Domains\Guest\Models\Guest;
use App\Domains\Room\Models\Room;
use App\Observers\BookingObserver;
use App\Observers\Elasticsearch\BookingObserver as ElasticsearchBookingObserver;
use App\Observers\Elasticsearch\GuestObserver as ElasticsearchGuestObserver;
use App\Observers\Elasticsearch\RoomObserver as ElasticsearchRoomObserver;
use App\Observers\Elasticsearch\ServiceObserver as ElasticsearchServiceObserver;
use App\Observers\GuestObserver;
use App\Observers\RoomObserver;
use App\Observers\ServiceObserver;
use App\Services\Elasticsearch\ElasticsearchIndexManager;
use App\Services\Elasticsearch\ElasticsearchService;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;
use Illuminate\Support\ServiceProvider;

/**
 * Service Provider для Elasticsearch
 *
 * Регистрирует Elasticsearch клиент и настраивает observer'ы для автоматической индексации.
 */
class ElasticsearchServiceProvider extends ServiceProvider
{
    /**
     * Регистрация сервисов.
     */
    public function register(): void
    {
        $this->registerElasticsearchClient();
        $this->registerElasticsearchService();
        $this->registerElasticsearchIndexManager();
        $this->mergeConfig();
    }

    /**
     * Загрузка сервисов после регистрации всех провайдеров.
     */
    public function boot(): void
    {
        $this->registerObservers();
    }

    /**
     * Регистрация Elasticsearch клиента.
     */
    protected function registerElasticsearchClient(): void
    {
        $this->app->singleton(Client::class, function ($app) {
            $config = config('elasticsearch');

            $builder = ClientBuilder::create()
                ->setHosts($this->buildHosts($config['hosts']));

            // SSL настройки
            if (!empty($config['ssl'])) {
                if ($config['ssl']['enabled'] ?? false) {
                    $builder->setSSLClient($config['ssl']);
                }

                if (!($config['ssl']['verify_peer'] ?? true)) {
                    $builder->setSSLVerification(false);
                }
            }

            // Connection pool настройки
            if (!empty($config['connection_pool'])) {
                $builder->setConnectionPool([
                    'max_retries' => $config['connection_pool']['max_retries'] ?? 3,
                    'retry_on_timeout' => $config['connection_pool']['retry_on_timeout'] ?? true,
                    'pool_size' => $config['connection_pool']['pool_size'] ?? 10,
                    'pool_timeout' => $config['connection_pool']['pool_timeout'] ?? 10,
                ]);
            }

            // Логирование
            if ($config['logging']['enabled'] ?? false) {
                $builder->setLogger(
                    $app->make('log')->channel($config['logging']['channel'] ?? 'single')
                );
            }

            return $builder->build();
        });

        // Псевдоним для удобного доступа
        $this->app->alias(Client::class, 'elasticsearch');
    }

    /**
     * Построение массива хостов для Elasticsearch.
     */
    protected function buildHosts(array $hostsConfig): array
    {
        return array_map(function ($host) {
            $scheme = $host['scheme'] ?? 'http';
            $hostAddr = $host['host'] ?? 'localhost';
            $port = $host['port'] ?? 9200;
            $user = $host['user'] ?? null;
            $pass = $host['pass'] ?? null;

            $url = "{$scheme}://";

            if ($user && $pass) {
                $url .= "{$user}:{$pass}@";
            }

            $url .= "{$hostAddr}:{$port}";

            if (!empty($host['path'])) {
                $url .= $host['path'];
            }

            return $url;
        }, $hostsConfig);
    }

    /**
     * Регистрация основного Elasticsearch сервиса.
     */
    protected function registerElasticsearchService(): void
    {
        $this->app->singleton(ElasticsearchService::class, function ($app) {
            return new ElasticsearchService(
                $app->make(Client::class),
                config('elasticsearch.prefix', 'hotel_crm_')
            );
        });

        $this->app->alias(ElasticsearchService::class, 'elasticsearch.service');
    }

    /**
     * Регистрация менеджера индексов.
     */
    protected function registerElasticsearchIndexManager(): void
    {
        $this->app->singleton(ElasticsearchIndexManager::class, function ($app) {
            return new ElasticsearchIndexManager(
                $app->make(Client::class),
                config('elasticsearch.prefix', 'hotel_crm_'),
                config('elasticsearch.indices', [])
            );
        });

        $this->app->alias(ElasticsearchIndexManager::class, 'elasticsearch.index_manager');
    }

    /**
     * Регистрация Observer'ов для автоматической индексации.
     */
    protected function registerObservers(): void
    {
        // Проверяем включена ли автоиндексация
        if (!config('elasticsearch.auto_index', true)) {
            return;
        }

        // Room observers
        Room::observe(RoomObserver::class);
        if (class_exists(ElasticsearchRoomObserver::class)) {
            Room::observe(ElasticsearchRoomObserver::class);
        }

        // Guest observers
        Guest::observe(GuestObserver::class);
        if (class_exists(ElasticsearchGuestObserver::class)) {
            Guest::observe(ElasticsearchGuestObserver::class);
        }

        // Booking observers
        Booking::observe(BookingObserver::class);
        if (class_exists(ElasticsearchBookingObserver::class)) {
            Booking::observe(ElasticsearchBookingObserver::class);
        }

        // Service observers
        Service::observe(ServiceObserver::class);
        if (class_exists(ElasticsearchServiceObserver::class)) {
            Service::observe(ElasticsearchServiceObserver::class);
        }
    }

    /**
     * Объединение конфигурации с приложением.
     */
    protected function mergeConfig(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/elasticsearch.php',
            'elasticsearch'
        );
    }

    /**
     * Получить сервисы, предоставляемые провайдером.
     *
     * @return array<string>
     */
    public function provides(): array
    {
        return [
            Client::class,
            'elasticsearch',
            ElasticsearchService::class,
            'elasticsearch.service',
            ElasticsearchIndexManager::class,
            'elasticsearch.index_manager',
        ];
    }
}