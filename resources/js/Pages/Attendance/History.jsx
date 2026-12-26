
import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    Button,
    Card,
    DatePicker,
    Flex,
    Select,
    Table,
} from 'antd';
import dayjs from 'dayjs';

import PageHeader from '../../Components/Common/PageHeader';
import ExportMenu from '../../Components/Common/ExportMenu';
import StatusTag from '../../Components/Common/StatusTag';

import { fmtDate } from '../../lib/forms';
import { t } from '../../lib/i18n';

export default function History({
    records = {},
    classes = [],
    filters = {},
}) {
    const safeClasses = Array.isArray(classes) ? classes : [];
    const safeRecords = Array.isArray(records?.data)
        ? records.data
        : [];

    const go = (patch) => {
        router.get(
            '/attendance/history',
            {
                ...filters,
                ...patch,
                page: 1,
            },
            {
                preserveState: true,
                replace: true,
            }
        );
    };

    const studentName = (student) => {
        if (!student) {
            return {
                english: '',
                khmer: '',
            };
        }

        const english = [
            student.last_name_en,
            student.first_name_en,
        ].filter(Boolean).join(' ');

        const khmer = [
            student.last_name_km,
            student.first_name_km,
        ].filter(Boolean).join(' ');

        return {
            english: student.full_name_en || english,
            khmer: student.full_name_km || khmer,
        };
    };

    const columns = [
        {
            title: t("Date"),
            dataIndex: 'date',
            key: 'date',
            render: fmtDate,
        },
        {
            title: t("Class"),
            key: 'class',
            render: (_, record) =>
                record.class?.name ?? '-',
        },
        {
            title: t("Student"),
            key: 'student',
            width: 230,
            render: (_, record) => {
                if (!record.student) {
                    return '-';
                }

                const name = studentName(record.student);

                return (
                    <Link
                        href={`/students/${record.student.id}`}
                    >
                        <div>
                            <div>
                                {name.khmer || name.english || '-'}
                            </div>

                            {name.khmer && name.english && (
                                <div
                                    style={{
                                        fontSize: 12,
                                        color: '#888',
                                    }}
                                >
                                    {name.english}
                                </div>
                            )}
                        </div>
                    </Link>
                );
            },
        },
        {
            title: t("Status"),
            dataIndex: 'status',
            key: 'status',
            render: (value) => (
                <StatusTag value={value} />
            ),
        },
        {
            title: t("Note"),
            dataIndex: 'note',
            key: 'note',
            render: (value) => value || '-',
        },
    ];

    return (
        <>
            <Head title={t("Attendance history")} />

            <PageHeader
                title={t("Attendance history")}
                extra={
                    <>
                        <ExportMenu
                            baseUrl="/attendance/export"
                            params={filters}
                            label={t("Export report")}
                        />

                        <Link href="/attendance">
                            <Button>
                                {t("Record attendance")}
                            </Button>
                        </Link>
                    </>
                }
            />

            <Card>
                <Flex
                    gap={12}
                    wrap
                    style={{ marginBottom: 16 }}
                >
                    <Select
                        allowClear
                        placeholder={t("All classes")}
                        style={{ width: 200 }}
                        value={
                            filters.class_id
                                ? Number(filters.class_id)
                                : undefined
                        }
                        options={safeClasses.map((item) => ({
                            value: item.id,
                            label: item.name,
                        }))}
                        onChange={(class_id) =>
                            go({ class_id: class_id ?? null })
                        }
                    />

                    <DatePicker.RangePicker
                        value={
                            filters.from && filters.to
                                ? [
                                    dayjs(filters.from),
                                    dayjs(filters.to),
                                ]
                                : null
                        }
                        onChange={(range) =>
                            go({
                                from: range?.[0]?.format('YYYY-MM-DD') ?? null,
                                to: range?.[1]?.format('YYYY-MM-DD') ?? null,
                            })
                        }
                    />
                </Flex>

                <Table
                    rowKey="id"
                    dataSource={safeRecords}
                    columns={columns}
                    scroll={{ x: 760 }}
                    locale={{
                        emptyText: t(
                            "No attendance records for these filters."
                        ),
                    }}
                    pagination={{
                        current: records?.current_page ?? 1,
                        pageSize: records?.per_page ?? 20,
                        total: records?.total ?? 0,
                        showSizeChanger: false,
                        onChange: (page) =>
                            router.get(
                                '/attendance/history',
                                {
                                    ...filters,
                                    page,
                                },
                                {
                                    preserveState: true,
                                }
                            ),
                    }}
                />
            </Card>
        </>
    );
}
