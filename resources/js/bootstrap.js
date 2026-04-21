/**
 * Echo Bootstrap
 *
 * This file bootstraps Laravel Echo for real-time communication.
 * It configures the broadcasting client and sets up channel listeners.
 */

import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Window object for storing Echo instance
window.Echo = Echo;

/**
 * Get the broadcaster configuration
 */
function getBroadcasterConfig() {
    const driver = document.head.querySelector('meta[name="broadcast-driver"]')?.content || 'reverb';
    
    const configs = {
        reverb: {
            key: document.head.querySelector('meta[name="reverb-key"]')?.content || import.meta.env.VITE_REVERB_APP_KEY || 'hotel-crm-key',
            host: document.head.querySelector('meta[name="reverb-host"]')?.content || import.meta.env.VITE_REVERB_HOST || window.location.hostname,
            port: import.meta.env.VITE_REVERB_PORT || 8080,
            scheme: import.meta.env.VITE_REVERB_SCHEME || 'ws',
        },
        pusher: {
            key: document.head.querySelector('meta[name="pusher-key"]')?.content || import.meta.env.VITE_PUSHER_APP_KEY,
            cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER || 'mt1',
            host: import.meta.env.VITE_PUSHER_HOST,
            port: import.meta.env.VITE_PUSHER_PORT,
            scheme: import.meta.env.VITE_PUSHER_SCHEME || 'https',
        }
    };
    
    return { driver, config: configs[driver] || configs.reverb };
}

/**
 * Get CSRF token for authentication
 */
function getCsrfToken() {
    return document.head.querySelector('meta[name="csrf-token"]')?.content 
        || document.querySelector('input[name="_token"]')?.value
        || document.head.querySelector('meta[name="csrf"]')?.content;
}

/**
 * Initialize Echo with the configured driver
 */
function initializeEcho() {
    const { driver, config } = getBroadcasterConfig();
    const csrfToken = getCsrfToken();
    
    const echoConfig = {
        broadcaster: driver,
        csrfToken: csrfToken,
        client: driver === 'pusher' ? new Pusher(config.key, {
            cluster: config.cluster,
            wsHost: config.host,
            wsPort: config.port,
            wssPort: config.port,
            forceTLS: config.scheme === 'https',
        }) : undefined,
    };
    
    // Add driver-specific configuration
    if (driver === 'reverb') {
        echoConfig.key = config.key;
        echoConfig.wsHost = config.host;
        echoConfig.wsPort = config.port;
        echoConfig.wssPort = config.port;
        echoConfig.scheme = config.scheme === 'https' ? 'wss' : 'ws';
        echoConfig.enabledTransports = ['ws', 'wss'];
    } else if (driver === 'pusher') {
        echoConfig.key = config.key;
        echoConfig.cluster = config.cluster;
    }
    
    // Create Echo instance
    const echo = new Echo(echoConfig);
    
    // Store in window for global access
    window.Echo = echo;
    
    return echo;
}

/**
 * Connect to Echo channels based on user permissions
 */
function connectChannels(echo, user) {
    if (!user) {
        console.log('No authenticated user, skipping channel connections');
        return;
    }
    
    // Log connected user info
    console.log('Connecting to channels as:', user.name, user.roles);
    
    // Return the echo instance for further configuration
    return echo;
}

/**
 * Disconnect from all channels
 */
function disconnectChannels() {
    if (window.Echo) {
        window.Echo.disconnect();
    }
}

// Export initialization functions
window.HotelCRM = window.HotelCRM || {};
window.HotelCRM.Broadcast = {
    initialize: initializeEcho,
    connect: connectChannels,
    disconnect: disconnectChannels,
};

// Auto-initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        const user = window.HotelCRM?.User || null;
        initializeEcho();
        connectChannels(window.Echo, user);
    });
} else {
    const user = window.HotelCRM?.User || null;
    initializeEcho();
    connectChannels(window.Echo, user);
}

// Export for module usage
export { initializeEcho, connectChannels, disconnectChannels };