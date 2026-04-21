<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Filament Path
    |--------------------------------------------------------------------------
    |
    | The default path where Filament will be accessible from. This is used
    | for generating URLs and redirects.
    |
    */

    'path' => env('FILAMENT_PATH', 'admin'),

    /*
    |--------------------------------------------------------------------------
    | Filament Domain
    |--------------------------------------------------------------------------
    |
    | You may change the domain where Filament should be active. If you are
    | using subdomains, you may need to set this to "*".
    |
    */

    'domain' => env('FILAMENT_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    |
    | You may customize how authentication is handled. The guard and provider
    | can be configured here.
    |
    */

    'auth' => [
        'guard' => env('FILAMENT_AUTH_GUARD', 'web'),
        'provider' => env('FILAMENT_AUTH_PROVIDER', 'users'),
        'login_url' => 'login',
        'username_column' => 'email',
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Theme
    |--------------------------------------------------------------------------
    |
    | This is the theme that will be used for Filament. You can change this
    | to use a different theme, but you must also publish the theme's assets.
    |
    */

    'default_theme' => \Filament\Support\Facades\FilamentIcon::null(),

    /*
    |--------------------------------------------------------------------------
    | Branding
    |--------------------------------------------------------------------------
    |
    | You may customize the branding of Filament here.
    |
    */

    'branding' => [
        'title' => env('FILAMENT_BRANDING_TITLE', 'Hotel CRM'),
        'logo' => env('FILAMENT_BRANDING_LOGO'),
        'icon' => 'heroicon-o-building-office',
    ],

    /*
    |--------------------------------------------------------------------------
    | Login Page
    |--------------------------------------------------------------------------
    |
    | You may customize the login page here.
    |
    */

    'login' => [
        'remember' => true,
        'redirect' => '/',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    |
    | You may customize the default pagination here.
    |
    */

    'pagination' => [
        'records_per_page' => 25,
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    |
    | You may customize the notifications settings here.
    |
    */

    'notifications' => [
        'enabled' => true,
        'duration' => 3000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | You may customize the default layout settings here.
    |
    */

    'layout' => [
        'max_content_width' => null,
        'sidebar_width' => '280px',
        'topbar_height' => '64px',
    ],

    /*
    |--------------------------------------------------------------------------
    | Widgets
    |--------------------------------------------------------------------------
    |
    | You may customize the widget settings here.
    |
    */

    'widgets' => [
        'dashboard' => [
            'columns' => 12,
            'refresh_interval' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resources
    |--------------------------------------------------------------------------
    |
    | You may customize the resource settings here.
    |
    */

    'resources' => [
        'label' => null,
        'plural_label' => null,
        'slug' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    |
    | You may customize the middleware used for Filament here.
    |
    */

    'middleware' => [
        'auth' => ['auth'],
        'authenticate' => ['auth'],
        'can' => ['can'],
        'can_access' => ['can'],
        'view_any' => ['can'],
    ],

    /*
    |--------------------------------------------------------------------------
    | File Upload Settings
    |--------------------------------------------------------------------------
    |
    | You may customize the default file upload settings here.
    |
    */

    'default_filesystem_disk' => env('FILAMENT_FILESYSTEM_DISK', 'public'),

    /*
    |--------------------------------------------------------------------------
    | SVG Upload Settings
    |--------------------------------------------------------------------------
    |
    | You may customize the SVG upload settings here.
    |
    */

    'svg_upload_folder' => 'svgs',
    'allow_svg_upload' => true,

    /*
    |--------------------------------------------------------------------------
    | Defer Notifications
    |--------------------------------------------------------------------------
    |
    | You may disable notifications deferring for faster page loads.
    |
    */

    'defer_notifications' => false,

    /*
    |--------------------------------------------------------------------------
    | Disable Alerts On Window Error
    |--------------------------------------------------------------------------
    |
    | Disable alerts on window error. Not recommended for production.
    |
    */

    'disable_alerts_on_window_error' => env('APP_ENV') === 'testing',

];