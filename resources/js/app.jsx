import React from 'react';
import { createRoot } from 'react-dom/client';
import { createInertiaApp } from '@inertiajs/react';
import { ConfigProvider, App as AntApp } from 'antd';
import enUS from 'antd/locale/en_US';
import kmKH from 'antd/locale/km_KH';
import dayjs from 'dayjs';
import 'dayjs/locale/km';
import '../css/fonts.css';
import AuthenticatedLayout from './Layouts/AuthenticatedLayout';
import { setLocale } from './lib/i18n';

const pages = import.meta.glob('./Pages/**/*.jsx', { eager: true });

const theme = {
    token: {
        colorPrimary: '#0f6b6e',
        borderRadius: 6,
        fontFamily: "'KhmerOS', 'Noto Sans Khmer', system-ui, sans-serif",
    },
};

createInertiaApp({
    title: (title) => (title ? `${title} · TSMS` : 'TSMS'),
    resolve: (name) => {
        const page = pages[`./Pages/${name}.jsx`];
        if (!page) throw new Error(`Page not found: ${name}`);
        if (!name.startsWith('Auth/')) {
            page.default.layout ??= (node) => <AuthenticatedLayout>{node}</AuthenticatedLayout>;
        }
        return page;
    },
    setup({ el, App, props }) {
        // The language is chosen on the server (session) and shared as the `locale` prop.
        const locale = props.initialPage.props.locale === 'en' ? 'en' : 'km';
        setLocale(locale);
        dayjs.locale(locale);
        createRoot(el).render(
            <ConfigProvider theme={theme} locale={locale === 'km' ? kmKH : enUS}>
                <AntApp>
                    <App {...props} />
                </AntApp>
            </ConfigProvider>,
        );
    },
});
