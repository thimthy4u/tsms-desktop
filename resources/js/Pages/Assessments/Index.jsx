import React, { useMemo, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Button, Card, DatePicker, Form, Input, InputNumber, Modal, Popconfirm, Select, Table } from 'antd';
import { PlusOutlined } from '@ant-design/icons';
import PageHeader from '../../Components/Common/PageHeader';
import { dateOut, fmtDate, submit } from '../../lib/forms';

import { t } from '../../lib/i18n';
export default function Index({ assessments, classes, subjects, pairs, types, filters }) {
    const [form] = Form.useForm();
    const [open, setOpen] = useState(false);
    const [loading, setLoading] = useState(false);
    const classId = Form.useWatch('class_id', form);
    const subjectOptions = useMemo(() => {
        const ids = new Set(pairs.filter((p) => p.class_id === classId).map((p) => p.subject_id));
        return subjects.filter((s) => ids.has(s.id)).map((s) => ({ value: s.id, label: s.name }));
    }, [classId, pairs, subjects]);

    return (
        <>
            <Head title={t("Assessments")} />
            <PageHeader title={t("Assessments")} extra={<>
                <Select allowClear placeholder={t("All classes")} style={{ width: 180 }} value={filters.class_id ? Number(filters.class_id) : undefined}
                    options={classes.map((c) => ({ value: c.id, label: c.name }))} onChange={(class_id) => router.get('/assessments', { class_id }, { preserveState: true })} />
                <Button type="primary" icon={<PlusOutlined />} onClick={() => { form.resetFields(); form.setFieldsValue({ type: 'quiz', max_score: 100 }); setOpen(true); }}>{t("New assessment")}</Button>
            </>} />
            <Card>
                <Table rowKey="id" dataSource={assessments.data} scroll={{ x: 680 }} locale={{ emptyText: t("No assessments yet.") }}
                    pagination={{ current: assessments.current_page, pageSize: assessments.per_page, total: assessments.total, showSizeChanger: false, onChange: (page) => router.get('/assessments', { ...filters, page }, { preserveState: true }) }}
                    columns={[{ title: t("Date"), dataIndex: 'assessment_date', width: 120, render: fmtDate },
                        { title: t("Title"), dataIndex: 'title', render: (v, r) => <Link href={`/assessments/${r.id}`}>{v}</Link> },
                        { title: t("Class"), render: (_, r) => r.class.name }, { title: t("Subject"), render: (_, r) => r.subject.name },
                        { title: t("Type"), dataIndex: 'type', render: (v) => <span style={{ textTransform: 'capitalize' }}>{v}</span> },
                        { title: t("Max"), dataIndex: 'max_score', width: 70 }, { title: t("Scored"), dataIndex: 'grades_count', width: 80 },
                        { title: '', width: 90, render: (_, r) => (<Popconfirm title={t("Delete this assessment and its grades?")} okText={t("Delete")} okButtonProps={{ danger: true }} onConfirm={() => router.delete(`/assessments/${r.id}`)}><Button size="small" danger>{t("Delete")}</Button></Popconfirm>) }]} />
            </Card>
            <Modal open={open} title={t("New assessment")} onCancel={() => setOpen(false)} onOk={() => form.submit()} confirmLoading={loading} okText={t("Create assessment")} destroyOnClose>
                <Form form={form} layout="vertical" onFinish={(v) => submit('post', '/assessments', { ...v, assessment_date: dateOut(v.assessment_date) }, form, { setLoading })}>
                    <Form.Item name="title" label={t("Title")} rules={[{ required: true }]}><Input placeholder="Monthly test, November" /></Form.Item>
                    <Form.Item name="class_id" label={t("Class")} rules={[{ required: true }]}><Select options={classes.map((c) => ({ value: c.id, label: c.name }))} onChange={() => form.setFieldValue('subject_id', undefined)} /></Form.Item>
                    <Form.Item name="subject_id" label={t("Subject")} rules={[{ required: true }]}><Select options={subjectOptions} placeholder={classId ? t("Choose subject") : t("Choose a class first")} /></Form.Item>
                    <Form.Item name="type" label={t("Type")} rules={[{ required: true }]}><Select options={types.map((ty) => ({ value: ty, label: t(ty[0].toUpperCase() + ty.slice(1)) }))} /></Form.Item>
                    <Form.Item name="assessment_date" label={t("Date")} rules={[{ required: true }]}><DatePicker style={{ width: '100%' }} /></Form.Item>
                    <Form.Item name="max_score" label={t("Maximum score")} rules={[{ required: true }]}><InputNumber min={1} max={1000} style={{ width: '100%' }} /></Form.Item>
                </Form>
            </Modal>
        </>
    );
}
