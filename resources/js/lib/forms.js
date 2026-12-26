import { router } from '@inertiajs/react';
import dayjs from 'dayjs';

/** Send a form through Inertia and map Laravel validation errors back onto the Ant Design form. */
export function submit(method, url, values, form, { onDone, setLoading } = {}) {
    setLoading?.(true);
    router[method](url, values, {
        preserveScroll: true,
        onSuccess: () => onDone?.(),
        onError: (errors) => form?.setFields(Object.entries(errors).map(([name, e]) => ({ name, errors: [e] }))),
        onFinish: () => setLoading?.(false),
    });
}

export const fmtDate = (v) => (v ? dayjs(v).format('DD MMM YYYY') : '—');
export const toDay = (v) => (v ? dayjs(v) : null);
export const dateOut = (v) => (v ? dayjs(v).format('YYYY-MM-DD') : null);
export const queryString = (params) =>
    new URLSearchParams(Object.fromEntries(Object.entries(params).filter(([, v]) => v !== undefined && v !== null && v !== ''))).toString();
