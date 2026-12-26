import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Button, Card } from 'antd';
import { PrinterOutlined } from '@ant-design/icons';
import PageHeader from '../../Components/Common/PageHeader';
import { fmtDate } from '../../lib/forms';
import { t } from '../../lib/i18n';

export default function Show({ plan }) {
    return (
        <>
            <Head title={plan.title} />
            <PageHeader title={plan.title} subtitle={`${plan.class.name} · ${plan.subject.name} · ${fmtDate(plan.lesson_date)}`}
                extra={<>
                    <Button type="primary" icon={<PrinterOutlined />} onClick={() => window.open(`/lesson-plans/${plan.id}/print`, '_blank')}>{t('Print / Save as PDF')}</Button>
                    <Button onClick={() => router.post(`/lesson-plans/${plan.id}/duplicate`)}>{t('Duplicate')}</Button>
                    <Link href={`/lesson-plans/${plan.id}/edit`}><Button>{t('Edit')}</Button></Link>
                    <Link href="/lesson-plans"><Button>{t('Back to lesson plans')}</Button></Link>
                </>} />
            <Card styles={{ body: { padding: 0 } }}>
                <iframe title="Lesson plan preview" src={`/lesson-plans/${plan.id}/print?embed=1`} style={{ width: '100%', height: '80vh', border: 0 }} />
            </Card>
        </>
    );
}
