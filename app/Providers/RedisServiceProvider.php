<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Cache;

/**
 * Redis Service Provider для Hotel CRM
 * 
 * Обеспечивает дополнительную Redis логику:
 * - Rate limiting с использованием Redis
 * - Настройка подключений для различных задач
 * - Кэширование конфигурации
 */
class RedisServiceProvider extends ServiceProvider
{
    /**
     * Зарегистрировать сервисы.
     */
    public function register(): void
    {
        $this->mergeConfigFromRedisSettings();
    }

    /**
     * Применить настройки из конфигурации Redis.
     */
    protected function mergeConfigFromRedisSettings(): void
    {
        // Дополнительная логика инициализации при необходимости
    }

    /**
     * Запустить сервисы после загрузки приложения.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();
        $this->registerRedisCommands();
    }

    /**
     * Настройка Rate Limiting с использованием Redis.
     */
    protected function configureRateLimiting(): void
    {
        // Rate limit для API запросов (60 запросов в минуту)
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Rate limit для авторизации (5 попыток в минуту)
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // Rate limit для регистрации (3 попытки в час)
        RateLimiter::for('register', function (Request $request) {
            return Limit::perHour(3)->by($request->ip());
        });

        // Rate limit для сброса пароля (3 попытки в час)
        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perHour(3)->by($request->ip());
        });

        // Rate limit для бронирований (30 запросов в минуту)
        RateLimiter::for('booking', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        // Rate limit для отчётов (10 запросов в минуту)
        RateLimiter::for('reports', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        // Общий rate limit (120 запросов в минуту)
        RateLimiter::for('global', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip())->response(function () {
                return response()->json([
                    'message' => 'Слишком много запросов. Пожалуйста, попробуйте позже.',
                ], 429);
            });
        });

        // Rate limit для отправки email (20 в минуту)
        RateLimiter::for('email', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });

        // Rate limit для поиска (100 запросов в минуту)
        RateLimiter::for('search', function (Request $request) {
            return Limit::perMinute(100)->by($request->user()?->id ?: $request->ip());
        });
    }

    /**
     * Зарегистрировать пользовательские Redis команды.
     */
    protected function registerRedisCommands(): void
    {
        // Здесь можно добавить пользовательские Redis команды при необходимости
    }

    /**
     * Получить Redis подключение по имени.
     */
    public static function getConnection(string $name = 'default'): \Illuminate\Redis\Connections\Connection
    {
        return Redis::connection($name);
    }

    /**
     * Получить статистику Redis.
     */
    public static function getStats(): array
    {
        $connection = self::getConnection();
        
        try {
            $info = $connection->info();
            
            return [
                'used_memory' => $info['used_memory_human'] ?? 'N/A',
                'connected_clients' => $info['connected_clients'] ?? 0,
                'total_commands' => $info['total_commands_processed'] ?? 0,
                'uptime_days' => isset($info['uptime_in_days']) ? (int)$info['uptime_in_days'] : 0,
                'version' => $info['redis_version'] ?? 'N/A',
            ];
        } catch (\Exception $e) {
            return [
                'error' => 'Не удалось подключиться к Redis',
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Очистить весь кэш приложения.
     */
    public static function flushCache(): bool
    {
        try {
            Cache::flush();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Проверить доступность Redis.
     */
    public static function isAvailable(): bool
    {
        try {
            $connection = self::getConnection();
            $connection->ping();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}