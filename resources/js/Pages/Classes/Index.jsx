import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Button, Card, Form, Input, Modal, Popconfirm, Select, Table } from 'antd';
import { PlusOutlined } from '@ant-design/icons';
import PageHeader from '../../Components/Common/PageHeader';
import { submit } from '../../lib/forms';

import { t } from '../../lib/i18n';
export default function Index({ classes, years, filters }) {
    const { auth } = usePage().props;
    const isAdmin = auth.user.role === 'admin';
    const canManageClasses = isAdmin || Boolean(auth.user.can_manage_classes);
    const hasEditableClasses = isAdmin || classes.some((cls) => Boolean(cls.can_edit));
    const [form] = Form.useForm();
    const [modal, setModal] = useState({ open: false, cls: null });
    const [loading, setLoading] = useState(false);

    const openModal = (cls) => {
        setModal({ open: true, cls });
        form.resetFields();
        form.setFieldsValue(cls ?? { academic_year: years[0] ?? '2025-2026' });
    };
    const save = (v) => submit(modal.cls ? 'put' : 'post', modal.cls ? `/classes/${modal.cls.id}` : '/classes', v, form,
        { onDone: () => setModal({ open: false, cls: null }), setLoading });

    return (
        <>
            <Head title={t("Classes")} />
            <PageHeader title={t("Classes")} subtitle={isAdmin ? t("All classes") : t("Classes assigned to you")}
                extra={<>
                    <Select allowClear placeholder={t("Academic year")} style={{ width: 160 }} value={filters.year}
                        options={years.map((y) => ({ value: y, label: y }))} onChange={(year) => router.get('/classes', { year }, { preserveState: true })} />
                    {canManageClasses && <Button type="primary" icon={<PlusOutlined />} onClick={() => openModal(null)}>{t("Add class")}</Button>}
                </>} />
            <Card>
                <Table rowKey="id" dataSource={classes} pagination={false} scroll={{ x: 640 }} locale={{ emptyText: t("No classes yet.") }}
                    columns={[
                        { title: t("Class"), dataIndex: 'name', render: (v, r) => <Link href={`/classes/${r.id}`}>{v}</Link> },
                        { title: t("Grade"), dataIndex: 'grade_level', width: 80 },
                        { title: t("Year"), dataIndex: 'academic_year', width: 120 },
                        { title: t("Students"), dataIndex: 'students_count', width: 100 },
                        { title: t("Teachers"), render: (_, r) => [...new Set(r.teachers.map((t) => t.user.name))].join(', ') || '—' },
                        hasEditableClasses && { title: '', width: 150, render: (_, r) => (
                            isAdmin || r.can_edit ? (
                                <>
                                    <Button size="small" onClick={() => openModal(r)} style={{ marginRight: 4 }}>{t("Edit")}</Button>
                                    <Popconfirm title={t("Delete this class?")} okText={t("Delete")} okButtonProps={{ danger: true }} onConfirm={() => router.delete(`/classes/${r.id}`)}>
                                        <Button size="small" danger>{t("Delete")}</Button></Popconfirm>
                                </>
                            ) : null) },
                    ].filter(Boolean)} />
            </Card>
            <Modal open={modal.open} title={modal.cls ? t("Edit class") : t("Add class")} onCancel={() => setModal({ open: false, cls: null })} onOk={() => form.submit()} confirmLoading={loading} okText={t("Save class")} destroyOnClose>
                <Form form={form} layout="vertical" onFinish={save}>
                    <Form.Item name="name" label={t("Class name")} rules={[{ required: true }]}><Input placeholder="Grade 6A" /></Form.Item>
                    <Form.Item name="grade_level" label={t("Grade level")} rules={[{ required: true }]}><Input placeholder="6" /></Form.Item>
                    <Form.Item name="academic_year" label={t("Academic year")} rules={[{ required: true }]}><Input placeholder="2025-2026" /></Form.Item>
                    <Form.Item name="room" label={t("Room")}><Input /></Form.Item>
                </Form>
            </Modal>
        </>
    );
}
