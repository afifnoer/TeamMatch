import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const readMeta = (name) => {
    const value = document.querySelector(`meta[name="${name}"]`)?.getAttribute('content');

    return value && value.trim() !== '' ? value.trim() : null;
};

const reverbKey = readMeta('reverb-key') ?? import.meta.env.VITE_REVERB_APP_KEY;

if (reverbKey) {
    const csrfToken = readMeta('csrf-token') ?? '';
    const scheme =
        readMeta('reverb-scheme') ??
        import.meta.env.VITE_REVERB_SCHEME ??
        (window.location.protocol === 'https:' ? 'https' : 'http');
    const rawPort = readMeta('reverb-port') ?? import.meta.env.VITE_REVERB_PORT;
    const port = Number(rawPort ?? (scheme === 'https' ? 443 : 8080));
    const host = readMeta('reverb-host') ?? import.meta.env.VITE_REVERB_HOST ?? window.location.hostname;

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: reverbKey,
        wsHost: host,
        wsPort: port,
        wssPort: port,
        forceTLS: scheme === 'https',
        enabledTransports: ['ws', 'wss'],
        authEndpoint: '/broadcasting/auth',
        auth: {
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
        },
    });
} else {
    window.Echo = null;
}
