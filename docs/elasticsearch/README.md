# Elasticsearch Integration для Hotel CRM

Документация по интеграции Elasticsearch в Hotel CRM систему.

## Содержание

1. [Установка и настройка](#установка-и-настройка)
2. [Artisan команды](#artisan-команды)
3. [Примеры использования](#примеры-использования)
4. [API Reference](#api-reference)

---

## Установка и настройка

### 1. Установка пакета

```bash
composer require elastic/elasticsearch
```

### 2. Настройка переменных окружения (.env)

```env
# Elasticsearch
ELASTICSEARCH_HOST=localhost
ELASTICSEARCH_PORT=9200
ELASTICSEARCH_SCHEME=http
ELASTICSEARCH_PREFIX=hotel_crm_
ELASTICSEARCH_USER=
ELASTICSEARCH_PASS=
ELASTICSEARCH_TIMEOUT=30
ELASTICSEARCH_PING_TIMEOUT=5
ELASTICSEARCH_SSL_ENABLED=false
ELASTICSEARCH_LOGGING=false
```

### 3. Регистрация Service Provider

Добавьте в `config/app.php`:

```php
'providers' => [
    // ...
    App\Providers\ElasticsearchServiceProvider::class,
],
```

---

## Artisan команды

### Создание индексов

```bash
# Создать все индексы
php artisan elasticsearch:setup

# Создать все индексы (с пересозданием)
php artisan elasticsearch:setup --force

# Показать информацию об индексах
php artisan elasticsearch:setup --info
```

### Переиндексация данных

```bash
# Переиндексировать все модели
php artisan elasticsearch:reindex

# Переиндексировать конкретную модель
php artisan elasticsearch:reindex rooms
php artisan elasticsearch:reindex guests
php artisan elasticsearch:reindex bookings
php artisan elasticsearch:reindex services

# Переиндексировать с пересозданием индекса
php artisan elasticsearch:reindex rooms --recreate

# Изменить размер батча
php artisan elasticsearch:reindex rooms --batch=500
```

### Удаление индексов

```bash
# Удалить все индексы
php artisan elasticsearch:delete-index

# Удалить конкретный индекс
php artisan elasticsearch:delete-index rooms

# Принудительное удаление без подтверждения
php artisan elasticsearch:delete-index rooms --force

# Показать информацию об индексах
php artisan elasticsearch:delete-index --info
```

---

## Примеры использования

### Поиск доступных номеров по датам

```php
use App\Services\Elasticsearch\ElasticsearchService;

// Получаем сервис через DI или фасад
$elasticsearch = app(ElasticsearchService::class);

// Поиск свободных номеров на определённые даты
$checkIn = '2024-06-01';
$checkOut = '2024-06-10';
$guests = 2;

$result = $elasticsearch->boolSearch(
    'rooms',
    must: [
        ['term' => ['status' => 'available']],
        ['range' => ['capacity' => ['gte' => $guests]]]
    ],
    filter: [
        // Исключаем комнаты с бронированиями в заданный период
    ],
    params: [
        'size' => 20,
        'sort' => [
            ['room_number' => 'asc']
        ]
    ]
);

// Также можно использовать multi_match для поиска по описанию
$descriptionSearch = $elasticsearch->multiMatch(
    'rooms',
    query: 'люкс с видом на море',
    fields: ['description', 'category_name', 'amenities'],
    type: 'best_fields',
    params: ['size' => 10]
);
```

### Поиск гостя по email или телефону

```php
use App\Services\Elasticsearch\ElasticsearchService;

$elasticsearch = app(ElasticsearchService::class);

// Поиск по email (точное совпадение)
$guest = $elasticsearch->term('guests', 'email', 'john@example.com');

// Поиск по телефону (с нормализацией)
$guest = $elasticsearch->match('guests', 'phone.normalized', '+79001234567');

// Поиск по ФИО (нечёткий поиск)
$guests = $elasticsearch->fuzzy('guests', 'full_name', 'Иван Петров');

// Multi-match поиск (имя, email, телефон)
$guests = $elasticsearch->multiMatch(
    'guests',
    query: 'Петров',
    fields: ['first_name', 'last_name', 'full_name', 'email', 'phone'],
    type: 'best_fields',
    params: ['size' => 10]
);

// Комбинированный поиск
$guests = $elasticsearch->boolSearch(
    'guests',
    must: [
        [
            'multi_match' => [
                'query' => 'Петров',
                'fields' => ['first_name', 'last_name', 'full_name'],
                'type' => 'best_fields'
            ]
        ]
    ],
    filter: [
        ['term' => ['loyalty_level' => 'gold']]
    ],
    params: ['size' => 20]
);
```

### Поиск бронирований

```php
use App\Services\Elasticsearch\ElasticsearchService;

$elasticsearch = app(ElasticsearchService::class);

// Поиск по номеру бронирования
$booking = $elasticsearch->match('bookings', 'booking_number', 'BK-2024-001');

// Поиск по статусу
$pendingBookings = $elasticsearch->term('bookings', 'status', 'pending');

// Поиск по источнику бронирования
$bookingComBookings = $elasticsearch->term('bookings', 'source', 'booking_com');

// Поиск по дате заезда
$arrivals = $elasticsearch->range('bookings', 'check_in', [
    'gte' => '2024-06-01',
    'lte' => '2024-06-01'
]);

// Комплексный поиск бронирований
$bookings = $elasticsearch->boolSearch(
    'bookings',
    must: [
        ['term' => ['status' => 'confirmed']]
    ],
    filter: [
        [
            'range' => [
                'check_in' => ['gte' => '2024-06-01'],
                'check_out' => ['lte' => '2024-06-30']
            ]
        ]
    ],
    params: [
        'size' => 50,
        'sort' => [['check_in' => 'asc']]
    ]
);

// Поиск с агрегациями (группировка по статусам)
$bookingsWithStats = $elasticsearch->boolSearch(
    'bookings',
    must: [
        ['range' => ['check_in' => ['gte' => '2024-01-01']]]
    ],
    params: [
        'aggs' => [
            'by_status' => ['terms' => ['field' => 'status', 'size' => 10]],
            'by_source' => ['terms' => ['field' => 'source', 'size' => 10]],
            'total_revenue' => ['sum' => ['field' => 'total_price']]
        ]
    ]
);
```

### Поиск услуг

```php
use App\Services\Elasticsearch\ElasticsearchService;

$elasticsearch = app(ElasticsearchService::class);

// Поиск услуги по названию
$services = $elasticsearch->match('services', 'name', 'массаж');

// Поиск по описанию
$services = $elasticsearch->multiMatch(
    'services',
    query: 'спа процедуры',
    fields: ['name', 'description', 'category_name'],
    type: 'phrase'
);

// Фильтрация по цене
$affordableServices = $elasticsearch->boolSearch(
    'services',
    must: [
        ['match' => ['name' => 'ужин']]
    ],
    filter: [
        ['range' => ['price' => ['lte' => 50]]],
        ['term' => ['is_active' => true]]
    ],
    params: ['size' => 20]
);

// Агрегация по категориям
$servicesByCategory = $elasticsearch->aggregate('services', [
    'categories' => [
        'terms' => ['field' => 'category_name', 'size' => 20]
    ],
    'avg_price' => [
        'avg' => ['field' => 'price']
    ],
    'price_stats' => [
        'stats' => ['field' => 'price']
    ]
]);
```

### Прямое использование Observer

Если нужно вручную индексировать модель:

```php
use App\Domains\Room\Models\Room;

$room = Room::find(1);

// Привязанный observer автоматически индексирует
$room->update(['status' => 'occupied']);

// Для принудительной индексации
$observer = app(\App\Observers\Elasticsearch\RoomObserver::class);
$observer->updated($room);
```

### Работа с агрегациями

```php
use App\Services\Elasticsearch\ElasticsearchService;

$elasticsearch = app(ElasticsearchService::class);

// Простая агрегация
$stats = $elasticsearch->statsAggregation('rooms', 'floor');

// Terms агрегация
$roomDistribution = $elasticsearch->termsAggregation('rooms', 'status', 'by_status', 10);

// Комплексные агрегации
$result = $elasticsearch->aggregate('bookings', [
    'revenue_by_month' => [
        'date_histogram' => [
            'field' => 'check_in',
            'calendar_interval' => 'month'
        ],
        'aggs' => [
            'revenue' => ['sum' => ['field' => 'total_price']],
            'avg_nights' => ['avg' => ['field' => 'nights']]
        ]
    ],
    'top_rooms' => [
        'terms' => ['field' => 'room_number', 'size' => 5]
    ]
]);
```

---

## API Reference

### ElasticsearchService

#### Основные методы

| Метод | Описание |
|-------|----------|
| `indexExists(string $index)` | Проверить существование индекса |
| `createIndex(string $index, array $settings, array $mappings)` | Создать индекс |
| `deleteIndex(string $index)` | Удалить индекс |
| `index(string $index, int|string $id, array $body, bool $refresh)` | Индексировать документ |
| `get(string $index, int|string $id)` | Получить документ по ID |
| `update(string $index, int|string $id, array $body)` | Обновить документ |
| `delete(string $index, int|string $id)` | Удалить документ |
| `bulk(string $index, array $documents)` | Bulk операция |
| `search(string\|array $index, array $query, array $params)` | Поиск |
| `count(string $index)` | Подсчёт документов |
| `refresh(string $index)` | Refresh индекса |
| `clusterHealth()` | Информация о кластере |
| `ping()` | Проверка соединения |

#### Методы поиска

| Метод | Описание |
|-------|----------|
| `match(string $index, string $field, string $value)` | Match query |
| `multiMatch(string $index, string $query, array $fields)` | Multi-match query |
| `fuzzy(string $index, string $field, string $value)` | Fuzzy query |
| `range(string $index, string $field, array $range)` | Range query |
| `term(string $index, string $field, mixed $value)` | Term query |
| `terms(string $index, string $field, array $values)` | Terms query |
| `boolSearch(array $must, array $should, array $mustNot, array $filter)` | Boolean query |

#### Методы агрегации

| Метод | Описание |
|-------|----------|
| `aggregate(string $index, array $aggs)` | Выполнить агрегацию |
| `termsAggregation(string $index, string $field, string $name, int $size)` | Terms агрегация |
| `statsAggregation(string $index, string $field, string $name)` | Stats агрегация |

---

## Структура индексов

### rooms

```json
{
    "id": 1,
    "room_number": "101",
    "floor": 1,
    "category_id": 1,
    "category_name": "Стандарт",
    "status": "available",
    "capacity": 2,
    "size": 25,
    "description": "Уютный номер с видом на сад",
    "amenities": ["wifi", "tv", "minibar"],
    "price": 3500.00,
    "created_at": "2024-01-01T00:00:00+03:00",
    "updated_at": "2024-01-01T00:00:00+03:00"
}
```

### guests

```json
{
    "id": 1,
    "first_name": "Иван",
    "last_name": "Петров",
    "full_name": "Иван Петров",
    "email": "ivan@example.com",
    "phone": "+79001234567",
    "date_of_birth": "1990-05-15",
    "gender": "male",
    "passport_number": "1234567890",
    "city": "Москва",
    "country": "Россия",
    "loyalty_level": "gold",
    "loyalty_points": 1500,
    "total_stays": 10,
    "total_spent": 150000.00,
    "created_at": "2024-01-01T00:00:00+03:00",
    "updated_at": "2024-01-01T00:00:00+03:00"
}
```

### bookings

```json
{
    "id": 1,
    "booking_number": "BK-2024-00001",
    "guest_id": 1,
    "guest_name": "Иван Петров",
    "guest_email": "ivan@example.com",
    "room_id": 1,
    "room_number": "101",
    "check_in": "2024-06-01T14:00:00+03:00",
    "check_out": "2024-06-05T12:00:00+03:00",
    "adults": 2,
    "children": 0,
    "booking_type": "hotel",
    "source": "direct",
    "status": "confirmed",
    "special_requests": "Номер для некурящих",
    "total_price": 14000.00,
    "created_at": "2024-01-01T00:00:00+03:00",
    "updated_at": "2024-01-01T00:00:00+03:00"
}
```

### services

```json
{
    "id": 1,
    "name": "Массаж",
    "slug": "massage",
    "description": "Расслабляющий массаж спины и шеи",
    "price": 2500.00,
    "duration": 60,
    "category_id": 1,
    "category_name": "Спа",
    "is_active": true,
    "created_at": "2024-01-01T00:00:00+03:00",
    "updated_at": "2024-01-01T00:00:00+03:00"
}
```

---

## Troubleshooting

### Проверка соединения

```bash
php artisan tinker
>>> app(ElasticsearchService::class)->ping();
```

### Просмотр логов

```bash
tail -f storage/logs/laravel.log | grep elasticsearch
```

### Пересоздание индекса при проблемах

```bash
php artisan elasticsearch:delete-index rooms --force
php artisan elasticsearch:setup
php artisan elasticsearch:reindex rooms