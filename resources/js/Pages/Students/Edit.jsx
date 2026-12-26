import React from 'react';
import { Head } from '@inertiajs/react';

import PageHeader from '../../Components/Common/PageHeader';
import StudentForm from '../../Components/Students/StudentForm';
import { t } from '../../lib/i18n';

export default function Edit({ student, classes }) {
    return (
        <>
            <Head title={t('Edit student')} />

            <PageHeader
                title={t('Edit student')}
                subtitle={student.student_id}
            />

            <StudentForm
                student={student}
                classes={classes}
            />
        </>
    );
}
