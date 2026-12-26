import React from 'react';
import { Tag } from 'antd';
import { t } from '../../lib/i18n';

const colors = {
    active: 'green', inactive: 'default', graduated: 'blue', transferred: 'orange',
    present: 'green', absent: 'red', late: 'gold', excused: 'blue',
    male: 'geekblue', female: 'magenta',
};

export default function StatusTag({ value }) {
    return <Tag color={colors[value] ?? 'default'} style={{ textTransform: 'capitalize' }}>{t(value[0].toUpperCase() + value.slice(1))}</Tag>;
}
