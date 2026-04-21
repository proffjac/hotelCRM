<?php

namespace App\Traits;

/**
 * Trait Cacheable
 * 
 * Позволяет кэшировать результаты тяжелых запросов к моделям.
 * 
 * Использование:
 * class BookingRepository
 * {
 *     use Cacheable;
 *     
 *     protected function cacheConfig(): array
 *     {
 *         return [
 *             'store' => 'redis',
 *             'prefix' => 'bookings',
 *             'ttl' => 3600, // 1 час
 *         ];
 *     }
 * }
 */
trait Cacheable
{
    /**
     * Получить TTL кэша в секундах.
     */
    protected function cacheTtl(): int
    {
        return 3600; // 1 час по умолчанию
    }

    /**
     * Получить имя хранилища кэша.
     */
    protected function cacheStore(): string
    {
        return 'redis';
    }

    /**
     * Получить префикс для кэша.
     */
    protected function cachePrefix(): string
    {
        return 'cache';
    }

    /**
     * Получить ключ кэша.
     */
    protected function cacheKey(string $suffix = ''): string
    {
        $model = class_basename($this);
        return "{$this->cachePrefix()}:{$model}:{$suffix}";
    }

    /**
     * Проверить, доступен ли кэш.
     */
    protected function cacheAvailable(): bool
    {
        return app('cache')->getStore() instanceof \Illuminate\Cache\RedisStore
            || app('cache')->getStore() instanceof \Illuminate\Cache\ArrayStore;
    }

    /**
     * Запомнить результат в кэше.
     * 
     * @param string $key Ключ кэша
     * @param callable $callback Функция для получения данных
     * @param int|null $ttl Время жизни кэша в секундах
     * @return mixed
     */
    protected function remember(string $key, callable $callback, ?int $ttl = null)
    {
        $ttl = $ttl ?? $this->cacheTtl();
        $store = $this->cacheStore();
        
        return cache()->store($store)->remember(
            $key,
            $ttl,
            $callback
        );
    }

    /**
     * Запомнить результат по ID.
     */
    protected function rememberById(int $id, callable $callback, ?int $ttl = null)
    {
        return $this->remember($this->cacheKey("id:{$id}"), $callback, $ttl);
    }

    /**
     * Запомнить результат коллекции.
     */
    protected function rememberAll(callable $callback, ?int $ttl = null)
    {
        return $this->remember($this->cacheKey('all'), $callback, $ttl);
    }

    /**
     * Забыть (удалить) кэш по ключу.
     */
    protected function forget(string $key): bool
    {
        return cache()->store($this->cacheStore())->forget($key);
    }

    /**
     * Забыть кэш по ID.
     */
    protected function forgetById(int $id): bool
    {
        return $this->forget($this->cacheKey("id:{$id}"));
    }

    /**
     * Забыть весь кэш для модели.
     */
    protected function forgetAll(): bool
    {
        return $this->forget($this->cacheKey('all'));
    }

    /**
     * Забыть весь кэш с похожим паттерном.
     */
    protected function forgetByPattern(string $pattern): bool
    {
        $store = cache()->store($this->cacheStore());
        $prefix = config('cache.prefix') . ':' . $this->cacheKey($pattern);
        
        try {
            $redis = $store->getRedis();
            $keys = $redis->keys($prefix . '*');
            
            if (!empty($keys)) {
                $redis->del($keys);
            }
            
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Кэшировать тяжелый запрос.
     * 
     * @param string $method Имя метода
     * @param array $args Аргументы
     * @param callable $callback Функция для выполнения
     * @param int|null $ttl Время жизни кэша
     * @return mixed
     */
    protected function cacheQuery(string $method, array $args, callable $callback, ?int $ttl = null)
    {
        $key = $this->cacheKey("{$method}:" . md5(serialize($args)));
        return $this->remember($key, $callback, $ttl);
    }
}