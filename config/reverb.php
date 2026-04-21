<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Reverb Server
    |--------------------------------------------------------------------------
    |
    | Here you may configure the Reverb server settings for your application.
    | These values will be used when starting the Reverb server to ensure
    | the correct information is present in the handshake request.
    |
    */

    'server' => env('REVERB_SERVER', 'reverb'),

    /*
    |--------------------------------------------------------------------------
    | Reverb Host
    |--------------------------------------------------------------------------
    |
    | This is the host where Reverb will be accessible. By default, Reverb
    | will use the host from your SOCKET_DOMAIN, or 0.0.0.0 for local dev.
    |
    */

    'host' => env('REVERB_HOST', '0.0.0.0'),

    /*
    |--------------------------------------------------------------------------
    | Reverb Port
    |--------------------------------------------------------------------------
    |
    | This is the port where Reverb will be accessible. By default, Reverb
    | will attempt to determine the correct port to use. You may manually
    | set this to ensure the correct port is being used in production.
    |
    */

    'port' => env('REVERB_PORT', 8080),

    /*
    |--------------------------------------------------------------------------
    | Reverb Scheme
    |--------------------------------------------------------------------------
    |
    | This is the protocol scheme that Reverb will use for communication.
    | By default, Reverb will use TLS for secure environments, and then
    | fall back to raw TCP for local development.
    |
    | Supported: "ssl", "tls", "tcp"
    |
    */

    'scheme' => env('REVERB_SCHEME', 'tcp'),

    /*
    |--------------------------------------------------------------------------
    | Reverb Path
    |--------------------------------------------------------------------------
    |
    | This is the path where Reverb will be accessible. By default, Reverb
    | will be accessible at the root of the given host. You may change
    | this to a specific path if you want Reverb to be at a subpath.
    |
    */

    'path' => env('REVERB_PATH'),

    /*
    |--------------------------------------------------------------------------
    | Reverb Timeouts
    |--------------------------------------------------------------------------
    |
    | These are the timeouts for the Reverb server. The read/write timeout
    | is used for activity within the socket, while the ping timeout
    | determines how often the server will ping connected clients.
    |
    */

    'timeouts' => [
        'read' => env('REVERB_READ_TIMEOUT', 30),
        'write' => env('REVERB_WRITE_TIMEOUT', 30),
        'ping' => env('REVERB_PING_TIMEOUT', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Reverb Heartbeat
    |--------------------------------------------------------------------------
    |
    | This option controls how often the Reverb server will send heartbeat
    | messages to connected clients. This helps determine the health of
    | the connection and detect any disconnected clients.
    |
    */

    'heartbeat' => env('REVERB_HEARTBEAT', 30),

    /*
    |--------------------------------------------------------------------------
    | Reverb Max Message Size
    |--------------------------------------------------------------------------
    |
    | This is the maximum message size in bytes that Reverb will allow to
    | be received from a client. Messages larger than this will be split
    | into smaller chunks automatically.
    |
    */

    'max_message_size' => env('REVERB_MAX_MESSAGE_SIZE', 102400),

    /*
    |--------------------------------------------------------------------------
    | Reverb Authentication
    |--------------------------------------------------------------------------
    |
    | When the Reverb server is started, it will use the configured app
    | credentials to authenticate with the Laravel Reverb package. This
    | ensures only authorized applications can connect to your server.
    |
    */

    'app_id' => env('REVERB_APP_ID', 'hotel-crm'),
    'app_key' => env('REVERB_APP_KEY', 'hotel-crm-key'),
    'app_secret' => env('REVERB_APP_SECRET', 'hotel-crm-secret'),

    /*
    |--------------------------------------------------------------------------
    | Reverb Allowed Origins
    |--------------------------------------------------------------------------
    |
    | This is the list of origins that are allowed to connect to the Reverb
    | server. By default, all origins are allowed. You may specify exact
    | domain matches, or patterns to allow all subdomains as well.
    |
    */

    'allowed_origins' => [
        env('APP_URL', 'http://localhost'),
        env('FRONTEND_URL', 'http://localhost:3000'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Reverb TLS
    |--------------------------------------------------------------------------
    |
    | These options configure the TLS settings for Reverb when using SSL
    | or TLS. You may specify the path to the certificate and private
    | key, or leave these options null to use the default TLS settings.
    |
    */

    'tls' => [
        'cert' => env('REVERB_TLS_CERT'),
        'key' => env('REVERB_TLS_KEY'),
        'passphrase' => env('REVERB_TLS_PASSPHRASE'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Reverb Scale
    |--------------------------------------------------------------------------
    |
    | When running multiple instances of Reverb behind a load balancer,
    | you will need to enable the scaling option. This allows Reverb
    | to sync state across all instances using the configured database
    | and cache drivers.
    |
    */

    'scale' => [
        'enabled' => env('REVERB_SCALE_ENABLED', false),
        'channel' => env('REVERB_SCALE_CHANNEL', 'reverb-scale'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Reverb Logger
    |--------------------------------------------------------------------------
    |
    | This option configures the logger that will be used by the Reverb
    | server. By default, Reverb will use the default Laravel logger.
    |
    */

    'logger' => env('REVERB_LOGGER'),

];