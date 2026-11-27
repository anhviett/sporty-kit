import { createInertiaApp } from '@inertiajs/vue3';
import { reveal } from '@/lib/reveal';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
        app.directive('reveal', reveal);
    },
    defaults: {
        // Chuyển trang mượt bằng View Transitions API cho mọi lượt điều hướng GET
        // (form POST giữ nguyên để lỗi validate hiện ngay, không nhấp nháy).
        visitOptions: (_href, options) =>
            options.method === 'get' ? { viewTransition: true } : {},
        prefetch: {
            hoverDelay: 60,
        },
    },
    progress: {
        color: '#97FB57',
        delay: 150,
    },
});
