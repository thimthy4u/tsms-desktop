import React from 'react';
import { Head } from '@inertiajs/react';

import PageHeader from '../../Components/Common/PageHeader';
import StudentForm from '../../Components/Students/StudentForm';
import { t } from '../../lib/i18n';

export default function Create({ classes }) {
    return (
        <>
            <Head title={t('Add student')} />

            <PageHeader
                title={t('Add student')}
                subtitle={t('Student information')}
            />

            <StudentForm classes={classes} />
        </>
    );
}
