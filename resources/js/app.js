// =======================================
// اسم الملف: app.js
// الوصف: تهيئة تطبيق Vue/Inertia
// =======================================

import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { createI18n } from 'vue-i18n';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// جلسة منتهية أو تعارض CSRF: إعادة تحميل لاستلام صفحة وكوكي جديدين
document.addEventListener(
    'inertia:invalid',
    (event) => {
        if (event.detail.response?.status === 419) {
            event.preventDefault();
            window.location.reload();
        }
    },
    false,
);

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const i18n = createI18n({
            legacy: false,
            locale: props.initialPage.props.i18n?.locale || 'en',
            fallbackLocale: 'en',
            messages: props.initialPage.props.i18n?.messages || {},
        });

        const applyDirection = (pageProps) => {
            const locale = pageProps?.i18n?.locale || 'en';
            const dir = pageProps?.i18n?.dir || (locale === 'ar' ? 'rtl' : 'ltr');
            document.documentElement.lang = locale;
            document.documentElement.dir = dir;
            i18n.global.locale.value = locale;
        };

        applyDirection(props.initialPage.props);

        router.on('success', (event) => {
            const pageProps = event.detail.page.props;
            if (pageProps?.i18n?.messages) {
                i18n.global.setLocaleMessage('en', pageProps.i18n.messages.en || {});
                i18n.global.setLocaleMessage('ar', pageProps.i18n.messages.ar || {});
            }
            applyDirection(pageProps);
        });

        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(i18n)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
