<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Elasticsearch Connection Settings
    |--------------------------------------------------------------------------
    |
    | Настройки подключения к Elasticsearch кластеру.
    |
    */

    'hosts' => [
        [
            'host' => env('ELASTICSEARCH_HOST', 'localhost'),
            'port' => env('ELASTICSEARCH_PORT', 9200),
            'scheme' => env('ELASTICSEARCH_SCHEME', 'http'),
            'user' => env('ELASTICSEARCH_USER'),
            'pass' => env('ELASTICSEARCH_PASS'),
            'path' => env('ELASTICSEARCH_PATH'),
            'url' => env('ELASTICSEARCH_URL'),
            'timeout' => env('ELASTICSEARCH_TIMEOUT', 30),
            'PingTimeout' => env('ELASTICSEARCH_PING_TIMEOUT', 5),
            'headers' => [
                'X-Custom-Header' => 'HotelCRM',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | SSL Configuration
    |--------------------------------------------------------------------------
    |
    | Настройки SSL/TLS для защищённого подключения.
    |
    */

    'ssl' => [
        'enabled' => env('ELASTICSEARCH_SSL_ENABLED', false),
        'verify_peer' => env('ELASTICSEARCH_SSL_VERIFY_PEER', true),
        'ca_cert' => env('ELASTICSEARCH_SSL_CA_CERT'),
        'client_cert' => env('ELASTICSEARCH_SSL_CLIENT_CERT'),
        'client_key' => env('ELASTICSEARCH_SSL_CLIENT_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Index Prefix
    |--------------------------------------------------------------------------
    |
    | Префикс для всех индексов Elasticsearch.
    |
    */

    'prefix' => env('ELASTICSEARCH_PREFIX', 'hotel_crm_'),

    /*
    |--------------------------------------------------------------------------
    | Default Index Settings
    |--------------------------------------------------------------------------
    |
    | Настройки по умолчанию для всех индексов.
    |
    */

    'indices' => [

        'default' => [
            'settings' => [
                'number_of_shards' => 1,
                'number_of_replicas' => 0,
                'refresh_interval' => '1s',
                'max_result_window' => 10000,
            ],
            'mappings' => [
                'properties' => [],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | Rooms Index
        |--------------------------------------------------------------------------
        |
        | Индекс для поиска по номерам отеля.
        |
        */

        'rooms' => [
            'settings' => [
                'number_of_shards' => 1,
                'number_of_replicas' => 0,
                'analysis' => [
                    'analyzer' => [
                        'room_analyzer' => [
                            'type' => 'custom',
                            'tokenizer' => 'standard',
                            'filter' => ['lowercase', 'russian_stem', 'english_stem'],
                        ],
                        'room_search_analyzer' => [
                            'type' => 'custom',
                            'tokenizer' => 'standard',
                            'filter' => ['lowercase'],
                        ],
                    ],
                    'filter' => [
                        'russian_stem' => [
                            'type' => 'stemmer',
                            'language' => 'russian',
                        ],
                        'english_stem' => [
                            'type' => 'stemmer',
                            'language' => 'english',
                        ],
                    ],
                ],
            ],
            'mappings' => [
                'properties' => [
                    'id' => ['type' => 'long'],
                    'room_number' => [
                        'type' => 'keyword',
                        'fields' => [
                            'search' => ['type' => 'text'],
                        ],
                    ],
                    'floor' => ['type' => 'integer'],
                    'category_id' => ['type' => 'long'],
                    'category_name' => [
                        'type' => 'text',
                        'analyzer' => 'room_analyzer',
                        'search_ analyzer' => 'room_search_analyzer',
                    ],
                    'status' => ['type' => 'keyword'],
                    'capacity' => ['type' => 'integer'],
                    'size' => ['type' => 'integer'],
                    'description' => [
                        'type' => 'text',
                        'analyzer' => 'room_analyzer',
                        'search_ analyzer' => 'room_search_analyzer',
                    ],
                    'amenities' => [
                        'type' => 'keyword',
                    ],
                    'price' => ['type' => 'float'],
                    'created_at' => ['type' => 'date'],
                    'updated_at' => ['type' => 'date'],
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | Guests Index
        |--------------------------------------------------------------------------
        |
        | Индекс для поиска по гостям.
        |
        */

        'guests' => [
            'settings' => [
                'number_of_shards' => 1,
                'number_of_replicas' => 0,
                'analysis' => [
                    'analyzer' => [
                        'guest_analyzer' => [
                            'type' => 'custom',
                            'tokenizer' => 'standard',
                            'filter' => ['lowercase', 'russian_stem'],
                        ],
                        'phone_analyzer' => [
                            'type' => 'custom',
                            'tokenizer' => 'pattern',
                            'filter' => ['lowercase'],
                            'pattern' => '[^0-9+]',
                        ],
                    ],
                ],
            ],
            'mappings' => [
                'properties' => [
                    'id' => ['type' => 'long'],
                    'user_id' => ['type' => 'long'],
                    'first_name' => [
                        'type' => 'text',
                        'analyzer' => 'guest_analyzer',
                        'fields' => [
                            'keyword' => ['type' => 'keyword'],
                        ],
                    ],
                    'last_name' => [
                        'type' => 'text',
                        'analyzer' => 'guest_analyzer',
                        'fields' => [
                            'keyword' => ['type' => 'keyword'],
                        ],
                    ],
                    'full_name' => [
                        'type' => 'text',
                        'analyzer' => 'guest_analyzer',
                    ],
                    'email' => [
                        'type' => 'keyword',
                        'fields' => [
                            'search' => ['type' => 'text'],
                        ],
                    ],
                    'phone' => [
                        'type' => 'keyword',
                        'fields' => [
                            'normalized' => [
                                'type' => 'text',
                                'analyzer' => 'phone_analyzer',
                            ],
                        ],
                    ],
                    'date_of_birth' => ['type' => 'date'],
                    'gender' => ['type' => 'keyword'],
                    'passport_number' => ['type' => 'keyword'],
                    'passport_issued_by' => ['type' => 'text'],
                    'address' => ['type' => 'text'],
                    'city' => [
                        'type' => 'text',
                        'fields' => [
                            'keyword' => ['type' => 'keyword'],
                        ],
                    ],
                    'country' => [
                        'type' => 'text',
                        'fields' => [
                            'keyword' => ['type' => 'keyword'],
                        ],
                    ],
                    'loyalty_level' => ['type' => 'keyword'],
                    'loyalty_points' => ['type' => 'integer'],
                    'total_stays' => ['type' => 'integer'],
                    'total_spent' => ['type' => 'float'],
                    'notes' => ['type' => 'text'],
                    'created_at' => ['type' => 'date'],
                    'updated_at' => ['type' => 'date'],
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | Bookings Index
        |--------------------------------------------------------------------------
        |
        | Индекс для поиска по бронированиям.
        |
        */

        'bookings' => [
            'settings' => [
                'number_of_shards' => 1,
                'number_of_replicas' => 0,
            ],
            'mappings' => [
                'properties' => [
                    'id' => ['type' => 'long'],
                    'booking_number' => [
                        'type' => 'keyword',
                        'fields' => [
                            'search' => ['type' => 'text'],
                        ],
                    ],
                    'guest_id' => ['type' => 'long'],
                    'guest_name' => ['type' => 'text'],
                    'guest_email' => ['type' => 'keyword'],
                    'room_id' => ['type' => 'long'],
                    'room_number' => ['type' => 'keyword'],
                    'check_in' => ['type' => 'date'],
                    'check_out' => ['type' => 'date'],
                    'adults' => ['type' => 'integer'],
                    'children' => ['type' => 'integer'],
                    'infants' => ['type' => 'integer'],
                    'booking_type' => ['type' => 'keyword'],
                    'source' => ['type' => 'keyword'],
                    'status' => ['type' => 'keyword'],
                    'special_requests' => ['type' => 'text'],
                    'internal_notes' => ['type' => 'text'],
                    'total_price' => ['type' => 'float'],
                    'created_at' => ['type' => 'date'],
                    'updated_at' => ['type' => 'date'],
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | Services Index
        |--------------------------------------------------------------------------
        |
        | Индекс для поиска по услугам отеля.
        |
        */

        'services' => [
            'settings' => [
                'number_of_shards' => 1,
                'number_of_replicas' => 0,
                'analysis' => [
                    'analyzer' => [
                        'service_analyzer' => [
                            'type' => 'custom',
                            'tokenizer' => 'standard',
                            'filter' => ['lowercase', 'russian_stem', 'english_stem'],
                        ],
                    ],
                ],
            ],
            'mappings' => [
                'properties' => [
                    'id' => ['type' => 'long'],
                    'name' => [
                        'type' => 'text',
                        'analyzer' => 'service_analyzer',
                        'fields' => [
                            'keyword' => ['type' => 'keyword'],
                        ],
                    ],
                    'slug' => ['type' => 'keyword'],
                    'description' => [
                        'type' => 'text',
                        'analyzer' => 'service_analyzer',
                    ],
                    'price' => ['type' => 'float'],
                    'duration' => ['type' => 'integer'],
                    'category_id' => ['type' => 'long'],
                    'category_name' => ['type' => 'text'],
                    'is_active' => ['type' => 'boolean'],
                    'created_at' => ['type' => 'date'],
                    'updated_at' => ['type' => 'date'],
                ],
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Analyzer Settings
    |--------------------------------------------------------------------------
    |
    | Общие настройки анализаторов текста.
    |
    */

    'analyzers' => [
        'standard' => [
            'type' => 'standard',
            'stopwords' => '_russian_',
        ],
        'russian' => [
            'type' => 'russian',
            'stopwords' => '_russian_',
        ],
        'edge_ngram' => [
            'type' => 'edge_ngram',
            'min_gram' => 2,
            'max_gram' => 20,
            'token_chars' => ['letter', 'digit'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Connection Pool Options
    |--------------------------------------------------------------------------
    |
    | Настройки пула соединений.
    |
    */

    'connection_pool' => [
        'max_retries' => 3,
        'retry_on_timeout' => true,
        'pool_size' => 10,
        'pool_timeout' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Настройки логирования запросов к Elasticsearch.
    |
    */

    'logging' => [
        'enabled' => env('ELASTICSEARCH_LOGGING', false),
        'channel' => env('ELASTICSEARCH_LOG_CHANNEL', 'single'),
        'level' => env('ELASTICSEARCH_LOG_LEVEL', 'debug'),
    ],

];