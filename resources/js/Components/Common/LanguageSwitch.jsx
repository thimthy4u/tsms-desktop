import React from 'react';
import { router, usePage } from '@inertiajs/react';
import { Segmented } from 'antd';

export default function LanguageSwitch() {
    const { locale } = usePage().props;
    return (
        <Segmented
            size="small" value={locale}
            options={[{ label: 'EN', value: 'en' }, { label: 'ខ្មែរ', value: 'km' }]}
            onChange={(l) => router.post('/locale', { locale: l }, { preserveScroll: true, onSuccess: () => window.location.reload() })}
        />
    );
}
