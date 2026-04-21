<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Echo Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration for Laravel Echo server. You may
    | also use this to configure how Echo should work in your JavaScript
    | client application.
    |
    */

    'default_auth_token' => env('ECHO_AUTH_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Broadcaster
    |--------------------------------------------------------------------------
    |
    | This is the default broadcaster that will be used by Echo. By default,
    | we use "reverb" which uses Laravel Reverb as the broadcaster. You
    | may change this to "pusher" if you prefer Pusher as your broadcaster.
    |
    | Supported: "reverb", "pusher", "redis"
    |
    */

    'broadcaster' => env('ECHO_BROADCASTER', 'reverb'),

    /*
    |--------------------------------------------------------------------------
    | Pusher Configuration
    |--------------------------------------------------------------------------
    |
    | If you are using Pusher as your broadcaster, you may configure your
    | Pusher credentials here. This will be used by the JavaScript client
    | to connect to Pusher.
    |
    */

    'pusher' => [
        'key' => env('PUSHER_APP_KEY'),
        'cluster' => env('PUSHER_APP_CLUSTER', 'mt1'),
        'channel_namespace' => env('PUSHER_CHANNEL_NAMESPACE', 'App\\Events'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Reverb Configuration
    |--------------------------------------------------------------------------
    |
    | If you are using Reverb as your broadcaster, you may configure your
    | Reverb credentials here. This will be used by the JavaScript client
    | to connect to Reverb.
    |
    */

    'reverb' => [
        'key' => env('REVERB_APP_KEY'),
        'host' => env('REVERB_HOST', 'localhost'),
        'port' => env('REVERB_PORT', 8080),
        'scheme' => env('REVERB_SCHEME', 'http'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Configuration
    |--------------------------------------------------------------------------
    |
    | If you are using Redis as your broadcaster, you may configure your
    | Redis credentials here. This will be used by the JavaScript client
    | to connect to Redis.
    |
    */

    'redis' => [
        'connection' => env('REDIS_BROADCAST_CONNECTION', 'default'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Channel Prefixes
    |--------------------------------------------------------------------------
    |
    | This value controls the prefix that will be used for all channels. By
    | default, we use the "private-" and "presence-" prefixes. You may
    | change this if you want a different prefix for your channels.
    |
    */

    'channel_prefix' => env('ECHO_CHANNEL_PREFIX', ''),

    /*
    |--------------------------------------------------------------------------
    | API Authentication
    |--------------------------------------------------------------------------
    |
    | These options configure the API authentication for Echo. By default,
    | we use CSRF tokens for CSRF protection and cookies for auth.
    |
    */

    'auth' => [
        'type' => env('ECHO_AUTH_TYPE', 'token'),
        'csrf_token' => env('ECHO_CSRF_TOKEN', '/csrf-token'),
    ],

];