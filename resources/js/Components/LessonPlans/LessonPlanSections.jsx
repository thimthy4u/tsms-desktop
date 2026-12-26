import React from 'react';
import { Descriptions, Typography } from 'antd';
import { t } from '../../lib/i18n';

export const SECTIONS = [
    ['objectives', 'Learning objectives'], ['materials', 'Teaching materials'], ['teaching_activities', 'Teaching activities'],
    ['student_activities', 'Student activities'], ['assessment_methods', 'Assessment methods'], ['homework', 'Homework'], ['notes', 'Additional notes'],
];

export default function LessonPlanSections({ plan }) {
    return (
        <Descriptions column={1} bordered size="small" labelStyle={{ width: 200, verticalAlign: 'top' }}>
            {SECTIONS.map(([k, label]) => (
                <Descriptions.Item key={k} label={t(label)}>
                    <Typography.Text style={{ whiteSpace: 'pre-line' }}>{plan[k] || '—'}</Typography.Text>
                </Descriptions.Item>
            ))}
        </Descriptions>
    );
}
