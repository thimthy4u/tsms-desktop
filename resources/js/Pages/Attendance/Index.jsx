
import React, { useEffect, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    Alert,
    Button,
    Card,
    DatePicker,
    Flex,
    Select,
} from 'antd';
import dayjs from 'dayjs';

import PageHeader from '../../Components/Common/PageHeader';
import AttendanceSheet from '../../Components/Attendance/AttendanceSheet';

import { t } from '../../lib/i18n';

export default function Index({
    classes = [],
    students = [],
    date,
    classId = null,
    canEdit = false,
}) {
    const safeClasses = Array.isArray(classes) ? classes : [];
    const safeStudents = Array.isArray(students) ? students : [];

    const [rows, setRows] = useState(safeStudents);
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        setRows(safeStudents);
    }, [students]);

    const selectedDate = date || dayjs().format('YYYY-MM-DD');

    const go = (patch) => {
        router.get(
            '/attendance',
            {
                class_id: classId,
                date: selectedDate,
                ...patch,
            },
            {
                preserveState: false,
                replace: true,
            }
        );
    };

    const save = () => {
        if (
            !classId ||
            !canEdit ||
            rows.length === 0 ||
            saving
        ) {
            return;
        }

        setSaving(true);

        router.post(
            '/attendance',
            {
                class_id: classId,
                date: selectedDate,
                records: rows.map((row) => ({
                    student_id: row.id,
                    status: row.status ?? 'present',
                    note: row.note ?? '',
                })),
            },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            }
        );
    };

    return (
        <>
            <Head title={t("Attendance")} />

            <PageHeader
                title={t("Attendance")}
                subtitle={t(
                    "Choose a class and a date, then record each student"
                )}
                extra={
                    <Link href="/attendance/history">
                        <Button>
                            {t("History and reports")}
                        </Button>
                    </Link>
                }
            />

            <Card>
                <Flex
                    gap={12}
                    wrap
                    style={{ marginBottom: 16 }}
                >
                    <Select
                        showSearch
                        optionFilterProp="label"
                        placeholder={t("Select class")}
                        style={{
                            width: '100%',
                            maxWidth: 280,
                        }}
                        value={
                            classId != null
                                ? Number(classId)
                                : undefined
                        }
                        options={safeClasses.map((item) => ({
                            value: Number(item.id),
                            label: item.name,
                        }))}
                        onChange={(class_id) =>
                            go({ class_id })
                        }
                    />

                    <DatePicker
                        allowClear={false}
                        value={dayjs(selectedDate)}
                        disabledDate={(current) =>
                            current.isAfter(dayjs(), 'day')
                        }
                        onChange={(value) => {
                            if (value) {
                                go({
                                    date: value.format('YYYY-MM-DD'),
                                });
                            }
                        }}
                    />
                </Flex>

                {!classId && (
                    <Alert
                        type="info"
                        showIcon
                        message={t(
                            "Select a class to see its students."
                        )}
                    />
                )}

                {classId && !canEdit && (
                    <Alert
                        type="warning"
                        showIcon
                        style={{ marginBottom: 12 }}
                        message={t(
                            "This date is locked. Teachers can edit attendance for the last 7 days; ask an administrator to change older records."
                        )}
                    />
                )}

                {classId && rows.length === 0 && (
                    <Alert
                        type="info"
                        showIcon
                        message={t(
                            "This class has no active students."
                        )}
                    />
                )}

                {classId && rows.length > 0 && (
                    <>
                        <AttendanceSheet
                            rows={rows}
                            onChange={setRows}
                            disabled={!canEdit || saving}
                        />

                        <Button
                            type="primary"
                            style={{ marginTop: 16 }}
                            loading={saving}
                            disabled={!canEdit || saving}
                            onClick={save}
                        >
                            {t("Save attendance")}
                        </Button>
                    </>
                )}
            </Card>
        </>
    );
}
