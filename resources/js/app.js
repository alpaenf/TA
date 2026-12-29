import './bootstrap';
import '../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { router } from '@inertiajs/vue3';

// Refresh CSRF token setiap 50 menit (sesi default Laravel 120 menit) agar PWA tidak 419
let csrfRefreshInterval = null;

const refreshCsrfToken = async () => {
    try {
        const response = await fetch('/api/csrf-token', {
            method: 'GET',
            credentials: 'same-origin',
        });
        
        if (response.ok) {
            const data = await response.json();
            const metaTag = document.querySelector('meta[name="csrf-token"]');
            if (metaTag && data.token) {
                metaTag.setAttribute('content', data.token);
            }
        }
    } catch (error) {
        console.error('Error refreshing CSRF token:', error);
    }
};

const startCsrfRefresh = () => {
    refreshCsrfToken();
    csrfRefreshInterval = setInterval(refreshCsrfToken, 50 * 60 * 1000);
};

// Segarkan token saat aplikasi PWA kembali aktif dari background
if (typeof document.hidden !== 'undefined') {
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            refreshCsrfToken();
        }
    });
}

window.fetchWithCsrfRetry = async (url, options = {}, retries = 1) => {
    try {
        const response = await fetch(url, {
            ...options,
            credentials: 'same-origin',
            headers: {
                ...options.headers,
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json',
            },
        });
        
        if (response.status === 419 && retries > 0) {
            await refreshCsrfToken();
            await new Promise(resolve => setTimeout(resolve, 500));
            return window.fetchWithCsrfRetry(url, options, retries - 1);
        }
        
        return response;
    } catch (error) {
        throw error;
    }
};

createInertiaApp({
    title: (title) => title ? `${title} - PAMSIMAS` : 'PAMSIMAS',
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#1e40af',
    },
});

router.on('error', (event) => {
    if (event.detail.response?.status === 419) {
        refreshCsrfToken().then(() => {
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        });
    }
});

startCsrfRefresh();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch((error) => {
            console.error('Service Worker registration failed:', error);
        });
    });
}
