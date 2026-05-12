import Echo from "laravel-echo";
import Pusher from "pusher-js";
window.Pusher = Pusher;

/**
 * Dynamic Real-time Configuration
 * Fixed for Cloudflare Double-Tunnel Setup
 */
const currentHost = window.location.hostname;
const isLocal = currentHost === '127.0.0.1' || currentHost === 'localhost';

const broadcaster = import.meta.env.VITE_BROADCAST_CONNECTION || 'reverb';

let echoConfig = {
    broadcaster: broadcaster,
};

if (broadcaster === 'pusher') {
    echoConfig = {
        ...echoConfig,
        key: import.meta.env.VITE_PUSHER_APP_KEY,
        cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
        forceTLS: true
    };
} else {
    // Reverb Configuration
    const envHost = import.meta.env.VITE_REVERB_HOST;
    const wsHost = (envHost && envHost.includes('trycloudflare.com')) ? envHost : (isLocal ? envHost : currentHost);
    const wsPort = (wsHost && wsHost.includes('trycloudflare.com')) ? 443 : (isLocal ? (import.meta.env.VITE_REVERB_PORT ?? 8080) : 443);
    const isSecure = wsPort === 443 || import.meta.env.VITE_REVERB_SCHEME === 'https';

    echoConfig = {
        ...echoConfig,
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: wsHost,
        wsPort: wsPort,
        wssPort: wsPort,
        wsPath: '',
        forceTLS: isSecure,
        enabledTransports: isSecure ? ['ws', 'wss'] : ['ws'],
    };
}

window.Echo = new Echo(echoConfig);
