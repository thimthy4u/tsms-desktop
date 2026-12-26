import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Button, Card, Flex, Input, Popconfirm, Select, Table } from 'antd';
import { PlusOutlined } from '@ant-design/icons';
import PageHeader from '../../Components/Common/PageHeader';
import { fmtDate } from '../../lib/forms';

import { t } from '../../lib/i18n';
export default function Index({ plans, classes, filters }) {
    const go = (patch) => router.get('/lesson-plans', { ...filters, ...patch, page: 1 }, { preserveState: true, replace: true });
    return (
        <>
            <Head title={t("Lesson plans")} />
            <PageHeader title={t("Lesson plans")} subtitle={t("Your lesson plan history")} extra={<Link href="/lesson-plans/create"><Button type="primary" icon={<PlusOutlined />}>{t("New lesson plan")}</Button></Link>} />
            <Card>
                <Flex gap={12} wrap style={{ marginBottom: 16 }}>
                    <Input.Search allowClear placeholder={t("Search by title")} defaultValue={filters.q} style={{ width: 260 }} onSearch={(q) => go({ q })} />
                    <Select allowClear placeholder={t("All classes")} style={{ width: 180 }} value={filters.class_id ? Number(filters.class_id) : undefined}
                        options={classes.map((c) => ({ value: c.id, label: c.name }))} onChange={(class_id) => go({ class_id })} />
                </Flex>
                <Table rowKey="id" dataSource={plans.data} scroll={{ x: 700 }} locale={{ emptyText: t("No lesson plans yet. Create your first one.") }}
                    pagination={{ current: plans.current_page, pageSize: plans.per_page, total: plans.total, showSizeChanger: false, onChange: (page) => router.get('/lesson-plans', { ...filters, page }, { preserveState: true }) }}
                    columns={[{ title: t("Date"), dataIndex: 'lesson_date', width: 120, render: fmtDate },
                        { title: t("Title"), dataIndex: 'title', render: (v, r) => <Link href={`/lesson-plans/${r.id}`}>{v}</Link> },
                        { title: t("Class"), render: (_, r) => r.class.name }, { title: t("Subject"), render: (_, r) => r.subject.name }, { title: t("Teacher"), render: (_, r) => r.teacher.user.name },
                        { title: '', width: 210, render: (_, r) => (
                            <Flex gap={4}>
                                <Button size="small" onClick={() => router.post(`/lesson-plans/${r.id}/duplicate`)}>{t("Duplicate")}</Button>
                                <Link href={`/lesson-plans/${r.id}/edit`}><Button size="small">{t("Edit")}</Button></Link>
                                <Popconfirm title={t("Delete this lesson plan?")} okText={t("Delete")} okButtonProps={{ danger: true }} onConfirm={() => router.delete(`/lesson-plans/${r.id}`)}><Button size="small" danger>{t("Delete")}</Button></Popconfirm>
                            </Flex>) }]} />
            </Card>
        </>
    );
}
