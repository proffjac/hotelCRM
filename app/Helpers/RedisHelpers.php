<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

/**
 * Вспомогательные функции для работы с Redis
 * 
 * Использование:
 * use App\Helpers\RedisHelpers;
 * 
 * RedisHelpers::cache('key', fn() => $data, 3600);
 * RedisHelpers::increment('counter');
 * RedisHelpers::rateLimit('api', $userId, 60, 10);
 */
class RedisHelpers
{
    /**
     * Кэшировать данные с заданным ключом и TTL.
     * 
     * @param string $key Ключ кэша
     * @param callable|mixed $data Данные или callback для получения данных
     * @param int $ttl Время жизни в секундах
     * @param string $store Хранилище кэша
     * @return mixed
     */
    public static function cache(string $key, mixed $data, int $ttl = 3600, string $store = 'redis'): mixed
    {
        if (is_callable($data)) {
            return Cache::store($store)->remember($key, $ttl, $data);
        }
        
        return Cache::store($store)->put($key, $data, $ttl);
    }

    /**
     * Получить данные из кэша или выполнить callback.
     * 
     * @param string $key Ключ кэша
     * @param callable $callback Функция для получения данных
     * @param int $ttl Время жизни в секундах
     * @param string $store Хранилище кэша
     * @return mixed
     */
    public static function remember(string $key, callable $callback, int $ttl = 3600, string $store = 'redis'): mixed
    {
        return Cache::store($store)->remember($key, $ttl, $callback);
    }

    /**
     * Удалить ключ из кэша.
     * 
     * @param string $key Ключ кэша
     * @param string $store Хранилище кэша
     * @return bool
     */
    public static function forget(string $key, string $store = 'redis'): bool
    {
        return Cache::store($store)->forget($key);
    }

    /**
     * Проверить существование ключа в кэше.
     * 
     * @param string $key Ключ кэша
     * @param string $store Хранилище кэша
     * @return bool
     */
    public static function has(string $key, string $store = 'redis'): bool
    {
        return Cache::store($store)->has($key);
    }

    /**
     * Инкремент значения.
     * 
     * @param string $key Ключ
     * @param int $value Значение для добавления
     * @return int Новое значение
     */
    public static function increment(string $key, int $value = 1): int
    {
        $redis = Redis::connection('default');
        return (int) $redis->incrby($key, $value);
    }

    /**
     * Декремент значения.
     * 
     * @param string $key Ключ
     * @param int $value Значение для вычитания
     * @return int Новое значение
     */
    public static function decrement(string $key, int $value = 1): int
    {
        $redis = Redis::connection('default');
        return (int) $redis->decrby($key, $value);
    }

    /**
     * Установить время жизни ключа (TTL).
     * 
     * @param string $key Ключ
     * @param int $seconds Время в секундах
     * @return bool
     */
    public static function expire(string $key, int $seconds): bool
    {
        $redis = Redis::connection('default');
        return (bool) $redis->expire($key, $seconds);
    }

    /**
     * Получить TTL ключа.
     * 
     * @param string $key Ключ
     * @return int TTL в секундах или -2 если ключ не существует
     */
    public static function ttl(string $key): int
    {
        $redis = Redis::connection('default');
        return (int) $redis->ttl($key);
    }

    /**
     * Rate limiting с использованием Redis.
     * 
     * @param string $name Имя ограничения
     * @param mixed $identifier Идентификатор пользователя/IP
     * @param int $maxAttempts Максимум попыток
     * @param int $decayMinutes Период в минутах
     * @return array ['allowed' => bool, 'remaining' => int, 'retryAfter' => int|null]
     */
    public static function rateLimit(
        string $name,
        mixed $identifier,
        int $maxAttempts = 60,
        int $decayMinutes = 1
    ): array {
        $key = "rate_limit:{$name}:{$identifier}";
        $redis = Redis::connection('default');
        
        $current = (int) $redis->get($key);
        
        if ($current >= $maxAttempts) {
            $retryAfter = $redis->ttl($key);
            return [
                'allowed' => false,
                'remaining' => 0,
                'retry_after' => $retryAfter > 0 ? $retryAfter : $decayMinutes * 60,
            ];
        }
        
        if ($current === 0) {
            $redis->setex($key, $decayMinutes * 60, 1);
            return [
                'allowed' => true,
                'remaining' => $maxAttempts - 1,
                'retry_after' => null,
            ];
        }
        
        $redis->incr($key);
        return [
            'allowed' => true,
            'remaining' => $maxAttempts - $current - 1,
            'retry_after' => null,
        ];
    }

    /**
     * Установить блокировку (lock) на ресурс.
     * 
     * @param string $key Ключ блокировки
     * @param int $ttl Время жизни блокировки в секундах
     * @param int $waitTimeout Максимальное время ожидания в секундах
     * @return bool
     */
    public static function lock(string $key, int $ttl = 10, int $waitTimeout = 5): bool
    {
        $lockKey = "lock:{$key}";
        $redis = Redis::connection('default');
        $start = time();
        
        while (time() - $start < $waitTimeout) {
            if ($redis->setnx($lockKey, time())) {
                $redis->expire($lockKey, $ttl);
                return true;
            }
            usleep(100000); // 100ms
        }
        
        return false;
    }

    /**
     * Снять блокировку.
     * 
     * @param string $key Ключ блокировки
     * @return bool
     */
    public static function unlock(string $key): bool
    {
        $lockKey = "lock:{$key}";
        $redis = Redis::connection('default');
        return (bool) $redis->del($lockKey);
    }

    /**
     * Добавить элемент в список (queue).
     * 
     * @param string $queueName Имя очереди
     * @param mixed $data Данные
     * @return int Длина списка
     */
    public static function pushToQueue(string $queueName, mixed $data): int
    {
        $redis = Redis::connection('default');
        return $redis->rpush("queue:{$queueName}", json_encode($data));
    }

    /**
     * Получить элемент из списка (queue).
     * 
     * @param string $queueName Имя очереди
     * @return mixed|null
     */
    public static function popFromQueue(string $queueName): mixed
    {
        $redis = Redis::connection('default');
        $data = $redis->lpop("queue:{$queueName}");
        
        return $data ? json_decode($data, true) : null;
    }

    /**
     * Добавить элемент в начало списка.
     * 
     * @param string $key Ключ списка
     * @param mixed $data Данные
     * @return int Длина списка
     */
    public static function prepend(string $key, mixed $data): int
    {
        $redis = Redis::connection('default');
        return $redis->lpush($key, json_encode($data));
    }

    /**
     * Получить длину списка.
     * 
     * @param string $key Ключ
     * @return int
     */
    public static function listLength(string $key): int
    {
        $redis = Redis::connection('default');
        return (int) $redis->llen($key);
    }

    /**
     * Добавить в Sorted Set (упорядоченное множество).
     * 
     * @param string $key Ключ
     * @param float $score Оценка (для сортировки)
     * @param mixed $member Элемент
     * @return int Количество добавленных элементов
     */
    public static function sortedSetAdd(string $key, float $score, mixed $member): int
    {
        $redis = Redis::connection('default');
        return $redis->zadd($key, [$member => $score]);
    }

    /**
     * Получить элементы из Sorted Set по диапазону оценок.
     * 
     * @param string $key Ключ
     * @param float $min Минимальная оценка
     * @param float $max Максимальная оценка
     * @return array
     */
    public static function sortedSetRange(string $key, float $min, float $max): array
    {
        $redis = Redis::connection('default');
        return $redis->zrangebyscore($key, $min, $max);
    }

    /**
     * Получить элемент из хэша.
     * 
     * @param string $key Ключ хэша
     * @param string $field Поле
     * @return string|null
     */
    public static function hashGet(string $key, string $field): ?string
    {
        $redis = Redis::connection('default');
        return $redis->hget($key, $field);
    }

    /**
     * Установить поле в хэше.
     * 
     * @param string $key Ключ хэша
     * @param string $field Поле
     * @param mixed $value Значение
     * @return int
     */
    public static function hashSet(string $key, string $field, mixed $value): int
    {
        $redis = Redis::connection('default');
        return $redis->hset($key, $field, is_array($value) ? json_encode($value) : $value);
    }

    /**
     * Получить все поля хэша.
     * 
     * @param string $key Ключ хэша
     * @return array
     */
    public static function hashGetAll(string $key): array
    {
        $redis = Redis::connection('default');
        return $redis->hgetall($key) ?: [];
    }

    /**
     * Проверить, существует ли ключ.
     * 
     * @param string $key Ключ
     * @return bool
     */
    public static function exists(string $key): bool
    {
        $redis = Redis::connection('default');
        return (bool) $redis->exists($key);
    }

    /**
     * Удалить ключ.
     * 
     * @param string $key Ключ
     * @return int Количество удаленных ключей
     */
    public static function delete(string $key): int
    {
        $redis = Redis::connection('default');
        return (int) $redis->del($key);
    }

    /**
     * Проверить доступность Redis.
     * 
     * @return bool
     */
    public static function isAvailable(): bool
    {
        try {
            $redis = Redis::connection('default');
            $redis->ping();
            return true;
        } catch (\Exception $e) {
            Log::warning('Redis не доступен: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Получить информацию о Redis.
     * 
     * @return array
     */
    public static function info(): array
    {
        try {
            $redis = Redis::connection('default');
            return $redis->info() ?: [];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Получить количество ключей по паттерну.
     * 
     * @param string $pattern Паттерн (например: "user:*")
     * @return int
     */
    public static function countByPattern(string $pattern): int
    {
        try {
            $redis = Redis::connection('default');
            $keys = $redis->keys($pattern);
            return count($keys);
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Удалить ключи по паттерну.
     * 
     * @param string $pattern Паттерн
     * @return int Количество удаленных ключей
     */
    public static function deleteByPattern(string $pattern): int
    {
        try {
            $redis = Redis::connection('default');
            $keys = $redis->keys($pattern);
            
            if (empty($keys)) {
                return 0;
            }
            
            return $redis->del($keys);
        } catch (\Exception $e) {
            return 0;
        }
    }
}