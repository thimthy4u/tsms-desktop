import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import { Alert, Avatar, Button, Card, Col, Descriptions, Flex, Form, Input, Row, Table, Typography, Upload } from 'antd';
import { UploadOutlined, UserOutlined } from '@ant-design/icons';
import PageHeader from '../../Components/Common/PageHeader';
import { fmtDate, submit } from '../../lib/forms';
import { t } from '../../lib/i18n';

export default function Show({ profile, assignments }) {
    const [infoForm] = Form.useForm();
    const [pwForm] = Form.useForm();
    const [saving, setSaving] = useState(false);
    const [pwSaving, setPwSaving] = useState(false);
    const [uploading, setUploading] = useState(false);
    const isTeacher = profile.role === 'teacher';

    const upload = (file) => {
        setUploading(true);
        router.post('/profile/avatar', { avatar: file }, { forceFormData: true, preserveScroll: true, onFinish: () => setUploading(false) });
        return false; // stop Ant Design's own upload
    };

    return (
        <>
            <Head title={t('My profile')} />
            <PageHeader title={t('My profile')} subtitle={t('Manage your account details and password')} />
            <Row gutter={[16, 16]}>
                <Col xs={24} lg={8}>
                    <Card title={t('Profile photo')}>
                        <Flex vertical align="center" gap={12}>
                            <Avatar size={120} src={profile.avatar_url} icon={<UserOutlined />} style={{ background: '#0f6b6e' }} />
                            <Typography.Title level={4} style={{ margin: 0 }}>{profile.name}</Typography.Title>
                            <Upload accept=".jpg,.jpeg,.png,.webp" showUploadList={false} beforeUpload={upload}>
                                <Button icon={<UploadOutlined />} loading={uploading}>{t('Upload photo')}</Button>
                            </Upload>
                            {profile.avatar_url && (
                                <Button type="link" danger onClick={() => router.delete('/profile/avatar', { preserveScroll: true })}>{t('Remove photo')}</Button>
                            )}
                            <Typography.Text type="secondary" style={{ fontSize: 12 }}>{t('JPG, PNG or WebP, up to 2 MB')}</Typography.Text>
                        </Flex>
                    </Card>
                    <Card title={t('Account')} style={{ marginTop: 16 }}>
                        <Descriptions column={1} size="small">
                            <Descriptions.Item label={t('Role')}>{profile.role === 'admin' ? t('Administrator') : t('Teacher')}</Descriptions.Item>
                            {isTeacher && <Descriptions.Item label={t('Staff ID')}>{profile.staff_id}</Descriptions.Item>}
                            <Descriptions.Item label={t('Member since')}>{fmtDate(profile.created_at)}</Descriptions.Item>
                        </Descriptions>
                    </Card>
                </Col>

                <Col xs={24} lg={16}>
                    <Card title={t('Personal information')}>
                        <Form form={infoForm} layout="vertical" initialValues={profile}
                            onFinish={(v) => submit('put', '/profile', v, infoForm, { setLoading: setSaving })}>
                            <Row gutter={16}>
                                <Col xs={24} md={12}><Form.Item name="name" label={t('Full name')} rules={[{ required: true }]}><Input /></Form.Item></Col>
                                <Col xs={24} md={12}><Form.Item name="email" label={t('Email')} rules={[{ required: true, type: 'email' }]}><Input /></Form.Item></Col>
                                {isTeacher && <Col xs={24} md={12}><Form.Item name="phone" label={t('Phone')}><Input /></Form.Item></Col>}
                            </Row>
                            <Button type="primary" htmlType="submit" loading={saving}>{t('Save changes')}</Button>
                        </Form>
                    </Card>

                    <Card title={t('Change password')} style={{ marginTop: 16 }}>
                        <Form form={pwForm} layout="vertical"
                            onFinish={(v) => submit('put', '/profile/password', v, pwForm, { onDone: () => pwForm.resetFields(), setLoading: setPwSaving })}>
                            <Form.Item name="current_password" label={t('Current password')} rules={[{ required: true }]}><Input.Password autoComplete="current-password" /></Form.Item>
                            <Row gutter={16}>
                                <Col xs={24} md={12}>
                                    <Form.Item name="password" label={t('New password')} rules={[{ required: true, min: 8 }]}><Input.Password autoComplete="new-password" /></Form.Item>
                                </Col>
                                <Col xs={24} md={12}>
                                    <Form.Item name="password_confirmation" label={t('Confirm new password')} dependencies={['password']}
                                        rules={[{ required: true }, ({ getFieldValue }) => ({
                                            validator: (_, v) => (!v || getFieldValue('password') === v ? Promise.resolve() : Promise.reject(new Error(t('Passwords do not match')))),
                                        })]}>
                                        <Input.Password autoComplete="new-password" />
                                    </Form.Item>
                                </Col>
                            </Row>
                            <Button type="primary" htmlType="submit" loading={pwSaving}>{t('Change password')}</Button>
                        </Form>
                    </Card>

                    {isTeacher && (
                        <Card title={t('My classes')} style={{ marginTop: 16 }}>
                            <Table size="small" rowKey={(r) => r.class + r.subject} dataSource={assignments} pagination={false}
                                locale={{ emptyText: t('No teacher assigned yet.') }}
                                columns={[{ title: t('Class'), dataIndex: 'class' }, { title: t('Subject'), dataIndex: 'subject' }, { title: t('Academic year'), dataIndex: 'academic_year' }]} />
                        </Card>
                    )}
                </Col>
            </Row>
        </>
    );
}
