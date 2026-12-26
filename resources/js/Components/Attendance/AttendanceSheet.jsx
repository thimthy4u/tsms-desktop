
import React from 'react';
import { Input, Table } from 'antd';

import { t } from '../../lib/i18n';
import '../../../css/AttendanceSheet.css';

const STATUSES = [
    {
        value: 'present',
        label: 'Present',
        color: '#00c920',
    },
    {
        value: 'absent',
        label: 'Absent',
        color: '#ff2028',
    },
    {
        value: 'late',
        label: 'Late',
        color: '#f59e0b',
    },
    {
        value: 'excused',
        label: 'Excused',
        color: '#2563eb',
    },
];

export default function AttendanceSheet({
    rows = [],
    onChange,
    disabled = false,
}) {
    const safeRows = Array.isArray(rows) ? rows : [];

    const updateRows = (nextRows) => {
        if (disabled || typeof onChange !== 'function') {
            return;
        }

        onChange(nextRows);
    };

    const set = (id, patch) => {
        updateRows(
            safeRows.map((row) =>
                row.id === id
                    ? { ...row, ...patch }
                    : row
            )
        );
    };

    const markAll = (status) => {
        updateRows(
            safeRows.map((row) => ({
                ...row,
                status,
            }))
        );
    };

    const studentName = (student) => {
        const english = [
            student?.last_name_en,
            student?.first_name_en,
        ]
            .filter(Boolean)
            .join(' ');

        const khmer = [
            student?.last_name_km,
            student?.first_name_km,
        ]
            .filter(Boolean)
            .join(' ');

        return {
            english: student?.full_name_en || english,
            khmer: student?.full_name_km || khmer,
        };
    };

    const renderStatusButtons = (row) => {
        const selectedStatus = row.status ?? 'present';

        return (
            <div
                className="attendance-status-options"
                role="group"
                aria-label={t("Status")}
            >
                {STATUSES.map((item) => {
                    const selected =
                        selectedStatus === item.value;

                    return (
                        <button
                            key={item.value}
                            type="button"
                            disabled={disabled}
                            aria-pressed={selected}
                            className={
                                'attendance-status-option' +
                                (selected ? ' is-selected' : '')
                            }
                            style={{
                                '--attendance-active-color':
                                    item.color,
                            }}
                            onClick={() =>
                                set(row.id, {
                                    status: item.value,
                                })
                            }
                        >
                            <span
                                className="attendance-status-circle"
                                aria-hidden="true"
                            />
                            <span>{t(item.label)}</span>
                        </button>
                    );
                })}
            </div>
        );
    };

    const renderBulkButtons = () => (
        <div
            className="attendance-status-options"
            role="group"
            aria-label={t("Mark all")}
        >
            {STATUSES.map((item) => (
                <button
                    key={item.value}
                    type="button"
                    disabled={
                        disabled || safeRows.length === 0
                    }
                    className={
                        'attendance-status-option attendance-bulk-option'
                    }
                    style={{
                        '--attendance-active-color': item.color,
                    }}
                    onClick={() => markAll(item.value)}
                >
                    <span
                        className="attendance-status-circle"
                        aria-hidden="true"
                    />
                    <span>
                        {t(item.label)} {t("All")}
                    </span>
                </button>
            ))}
        </div>
    );

    const tableRows = [
        {
            id: '__bulk__',
            isBulk: true,
        },
        ...safeRows,
    ];

    const columns = [
        {
            title: t("ID"),
            dataIndex: 'student_id',
            key: 'student_id',
            width: 130,
            render: (value, row) =>
                row.isBulk
                    ? (
                        <span className="attendance-bulk-label">
                            {t("Mark all")}
                        </span>
                    )
                    : value,
        },
        {
            title: t("Student"),
            key: 'student_name',
            width: 230,
            render: (_, student) => {
                if (student.isBulk) {
                    return null;
                }

                const name = studentName(student);

                return (
                    <div>
                        <div>
                            {name.khmer || name.english || '-'}
                        </div>

                        {name.khmer && name.english && (
                            <div className="attendance-secondary-name">
                                {name.english}
                            </div>
                        )}
                    </div>
                );
            },
        },
        {
            title: t("Status"),
            key: 'status',
            width: 420,
            render: (_, row) =>
                row.isBulk
                    ? renderBulkButtons()
                    : renderStatusButtons(row),
        },
        {
            title: t("Note"),
            key: 'note',
            width: 220,
            render: (_, row) => {
                if (row.isBulk) {
                    return null;
                }

                return (
                    <Input
                        size="small"
                        disabled={disabled}
                        value={row.note ?? ''}
                        onChange={(event) =>
                            set(row.id, {
                                note: event.target.value,
                            })
                        }
                    />
                );
            },
        },
    ];

    return (
        <Table
            className="attendance-sheet-table"
            rowKey="id"
            dataSource={tableRows}
            columns={columns}
            pagination={false}
            size="middle"
            scroll={{ x: 1000 }}
            rowClassName={(row) =>
                row.isBulk ? 'attendance-bulk-row' : ''
            }
        />
    );
}
