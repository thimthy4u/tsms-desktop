import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Alert,
    Button,
    Card,
    Space,
    Steps,
    Table,
    Tabs,
    Upload,
} from 'antd';
import {
    DownloadOutlined,
    InboxOutlined,
} from '@ant-design/icons';

import PageHeader from '../../Components/Common/PageHeader';
import { fmtDate } from '../../lib/forms';
import { t } from '../../lib/i18n';
import { studentName } from '../../lib/student';

/*
 * Columns displayed in the import preview.
 *
 * These must match StudentImportService::HEADINGS.
 */
const COLS = [
    'student_id',
    'first_name_en',
    'last_name_en',
    'first_name_km',
    'last_name_km',
    'gender',
    'date_of_birth',
    'class',
    'guardian_name',
    'status',
];

export default function Import({ history }) {
    const { locale = 'km' } = usePage().props;
    const preview = usePage().props.flash.preview;

    const [busy, setBusy] = useState(false);

    /*
     * Step 1 = upload
     * Step 2 = review and import
     */
    const step = preview ? 2 : 1;

    const upload = (file) => {
        setBusy(true);

        router.post(
            '/students/import/preview',
            { file },
            {
                forceFormData: true,
                onFinish: () => setBusy(false),
            }
        );

        // Stop Ant Design's own upload.
        return false;
    };

    /*
     * Get the student's display name from the imported data.
     *
     * We reuse the same studentName helper used throughout
     * the application.
     */
    const previewName = (data) =>
        studentName(
            {
                first_name_en: data.first_name_en,
                last_name_en: data.last_name_en,
                first_name_km: data.first_name_km,
                last_name_km: data.last_name_km,
            },
            locale
        );

    return (
        <>
            <Head title={t('Import students')} />

            <PageHeader
                title={t('Import students')}
                subtitle={t('CSV or Excel files up to 5 MB')}
                extra={
                    <Link href="/students">
                        {t('Back to students')}
                    </Link>
                }
            />

            <Card style={{ marginBottom: 16 }}>
                <Steps
                    current={step}
                    items={[
                        {
                            title: t('Download template'),
                        },
                        {
                            title: t('Upload file'),
                        },
                        {
                            title: t('Review & import'),
                        },
                    ]}
                    style={{ marginBottom: 24 }}
                />

                {!preview && (
                    <Space
                        direction="vertical"
                        style={{ width: '100%' }}
                        size="large"
                    >
                        <Space wrap>
                            <Button
                                icon={<DownloadOutlined />}
                                href="/students/import/template?format=xlsx"
                            >
                                {t('Template (.xlsx)')}
                            </Button>

                            <Button
                                icon={<DownloadOutlined />}
                                href="/students/import/template?format=csv"
                            >
                                {t('Template (.csv)')}
                            </Button>
                        </Space>

                        <Upload.Dragger
                            accept=".csv,.xlsx,.xls"
                            maxCount={1}
                            showUploadList={false}
                            beforeUpload={upload}
                            disabled={busy}
                        >
                            <p className="ant-upload-drag-icon">
                                <InboxOutlined />
                            </p>

                            <p className="ant-upload-text">
                                {busy
                                    ? t('Checking file…')
                                    : t(
                                        'Drop a file here or click to choose one'
                                    )}
                            </p>

                            <p className="ant-upload-hint">
                                {t(
                                    'The class column must match an existing class name, e.g. "Grade 6A".'
                                )}
                            </p>
                        </Upload.Dragger>
                    </Space>
                )}

                {preview && (
                    <>
                        <Alert
                            showIcon
                            type={
                                preview.invalid.length
                                    ? 'warning'
                                    : 'success'
                            }
                            style={{
                                marginBottom: 16,
                            }}
                            message={
                                `${preview.filename}: ` +
                                `${preview.valid.length} ` +
                                `${t('valid rows')}, ` +
                                `${preview.invalid.length} ` +
                                `${t('rows with errors')}`
                            }
                            description={
                                preview.invalid.length
                                    ? t(
                                        'Rows with errors are skipped. Fix them in your file and upload again, or import the valid rows now.'
                                    )
                                    : t('Everything looks good.')
                            }
                        />

                        <Tabs
                            items={[
                                {
                                    key: 'valid',
                                    label:
                                        `${t('Valid')} ` +
                                        `(${preview.valid.length})`,

                                    children: (
                                        <Table
                                            size="small"
                                            rowKey="row"
                                            dataSource={preview.valid}
                                            pagination={{
                                                pageSize: 8,
                                            }}
                                            scroll={{
                                                x: 900,
                                            }}
                                            columns={[
                                                {
                                                    title: t('Row'),
                                                    dataIndex: 'row',
                                                    width: 60,
                                                },
                                                {
                                                    title: t('Name'),
                                                    render: (_, record) =>
                                                        previewName(
                                                            record.data
                                                        ) || '—',
                                                },

                                                ...COLS
                                                    .filter(
                                                        (column) =>
                                                            ![
                                                                'first_name_en',
                                                                'last_name_en',
                                                                'first_name_km',
                                                                'last_name_km',
                                                            ].includes(
                                                                column
                                                            )
                                                    )
                                                    .map(
                                                        (column) => ({
                                                            title: t(
                                                                column
                                                            ),
                                                            render: (
                                                                _,
                                                                record
                                                            ) =>
                                                                record.data[
                                                                    column
                                                                ] ?? '—',
                                                        })
                                                    ),
                                            ]}
                                        />
                                    ),
                                },
                                {
                                    key: 'invalid',
                                    label:
                                        `${t('Errors')} ` +
                                        `(${preview.invalid.length})`,

                                    children: (
                                        <Table
                                            size="small"
                                            rowKey="row"
                                            dataSource={
                                                preview.invalid
                                            }
                                            pagination={{
                                                pageSize: 8,
                                            }}
                                            scroll={{
                                                x: 700,
                                            }}
                                            columns={[
                                                {
                                                    title: t('Row'),
                                                    dataIndex: 'row',
                                                    width: 60,
                                                },
                                                {
                                                    title: t('Student ID'),
                                                    render: (
                                                        _,
                                                        record
                                                    ) =>
                                                        record.data
                                                            .student_id ??
                                                        '—',
                                                },
                                                {
                                                    title: t('Name'),
                                                    render: (
                                                        _,
                                                        record
                                                    ) =>
                                                        previewName(
                                                            record.data
                                                        ) || '—',
                                                },
                                                {
                                                    title: t('Problems'),
                                                    render: (
                                                        _,
                                                        record
                                                    ) =>
                                                        record.errors.map(
                                                            (error) => (
                                                                <div
                                                                    key={
                                                                        error
                                                                    }
                                                                >
                                                                    {
                                                                        error
                                                                    }
                                                                </div>
                                                            )
                                                        ),
                                                },
                                            ]}
                                        />
                                    ),
                                },
                            ]}
                        />

                        <Space
                            style={{
                                marginTop: 16,
                            }}
                        >
                            <Button
                                type="primary"
                                disabled={
                                    !preview.valid.length
                                }
                                loading={busy}
                                onClick={() => {
                                    setBusy(true);

                                    router.post(
                                        '/students/import/commit',
                                        {
                                            token: preview.token,
                                        },
                                        {
                                            onFinish: () =>
                                                setBusy(false),
                                        }
                                    );
                                }}
                            >
                                {t('Import')}{' '}
                                {preview.valid.length}{' '}
                                {t('students')}
                            </Button>

                            <Button
                                onClick={() =>
                                    router.visit(
                                        '/students/import'
                                    )
                                }
                            >
                                {t('Cancel')}
                            </Button>
                        </Space>
                    </>
                )}
            </Card>

            <Card title={t('Import history')}>
                <Table
                    size="small"
                    rowKey="id"
                    dataSource={history}
                    pagination={false}
                    locale={{
                        emptyText: t('No imports yet.'),
                    }}
                    columns={[
                        {
                            title: t('Date'),
                            dataIndex: 'created_at',
                            render: fmtDate,
                        },
                        {
                            title: t('File'),
                            dataIndex: 'filename',
                        },
                        {
                            title: t('By'),
                            render: (_, record) =>
                                record.user?.name,
                        },
                        {
                            title: t('Imported'),
                            dataIndex: 'imported_rows',
                        },
                        {
                            title: t('Skipped'),
                            dataIndex: 'failed_rows',
                        },
                    ]}
                />
            </Card>
        </>
    );
}
