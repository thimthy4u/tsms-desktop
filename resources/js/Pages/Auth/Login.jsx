import React from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Alert, Button, Card, Checkbox, Form, Input, Typography } from 'antd';

import { t } from '../../lib/i18n';
import LanguageSwitch from '../../Components/Common/LanguageSwitch';
export default function Login() {
    const { data, setData, post, processing, errors } = useForm({ email: '', password: '', remember: false });

    return (
        <div style={{ minHeight: '100vh', display: 'grid', placeItems: 'center', background: '#eef3f4', padding: 16 }}>
            <Head title={t("Sign in")} />
            <div style={{ position: 'absolute', top: 16, right: 16 }}><LanguageSwitch /></div>
            <Card style={{ width: 380 }}>
                <Typography.Title level={3} style={{ marginTop: 0 }}>{t("Sign in to TSMS")}</Typography.Title>
                <Typography.Paragraph type="secondary">{t("Teacher–Student Management System")}</Typography.Paragraph>
                {errors.email && <Alert type="error" message={t(errors.email)} style={{ marginBottom: 16 }} showIcon />}
                <Form layout="vertical" onFinish={() => post('/login')}>
                    <Form.Item label={t("Email")}><Input type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} autoFocus /></Form.Item>
                    <Form.Item label={t("Password")}><Input.Password value={data.password} onChange={(e) => setData('password', e.target.value)} /></Form.Item>
                    <Checkbox checked={data.remember} onChange={(e) => setData('remember', e.target.checked)}>{t("Keep me signed in")}</Checkbox>
                    <Button type="primary" htmlType="submit" block loading={processing} style={{ marginTop: 16 }}>{t("Sign in")}</Button>
                </Form>
            </Card>
        </div>
    );
}
