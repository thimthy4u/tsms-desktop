import React, { useEffect, useState } from 'react';
import {
    Col,
    DatePicker,
    Form,
    Input,
    Modal,
    Row,
    Select,
} from 'antd';

import LocationSelect from '../Common/LocationSelect';
import { dateOut, submit, toDay } from '../../lib/forms';
import { t } from '../../lib/i18n';

export default function StudentFormModal({
    open,
    student,
    classes,
    onClose,
}) {
    const [form] = Form.useForm();
    const [loading, setLoading] = useState(false);
    const [nextId, setNextId] = useState('');

    useEffect(() => {
        if (!open) {
            return;
        }

        form.resetFields();

        if (student) {
            form.setFieldsValue({
                ...student,

                date_of_birth: toDay(
                    student.date_of_birth
                ),

                enrollment_date: toDay(
                    student.enrollment_date
                ),

                class_id:
                    student.classes?.[0]?.id,
            });
        } else {
            form.setFieldsValue({
                status: 'active',
                gender: 'male',
            });
        }
    }, [open, student, form]);

    useEffect(() => {
        if (!open || student) {
            return;
        }

        fetch(
            '/settings/codes/student/preview',
            {
                headers: {
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
            }
        )
            .then((response) =>
                response.ok
                    ? response.json()
                    : null
            )
            .then((data) =>
                setNextId(data?.code || '')
            )
            .catch(() => setNextId(''));
    }, [open, student]);

    const save = (values) => {
        const data = {
            ...values,

            student_id:
                values.student_id || null,

            date_of_birth: dateOut(
                values.date_of_birth
            ),

            enrollment_date: dateOut(
                values.enrollment_date
            ),

            class_id:
                values.class_id ?? null,

            province_code:
                values.province_code ?? null,

            district_code:
                values.district_code ?? null,

            commune_code:
                values.commune_code ?? null,

            village_code:
                values.village_code ?? null,
        };

        submit(
            student ? 'put' : 'post',
            student
                ? `/students/${student.id}`
                : '/students',
            data,
            form,
            {
                onDone: onClose,
                setLoading,
            }
        );
    };

    return (
        <Modal
            open={open}
            onCancel={onClose}
            onOk={() => form.submit()}
            confirmLoading={loading}
            width={760}
            title={
                student
                    ? t('Edit student')
                    : t('Add student')
            }
            okText={t('Save student')}
            destroyOnClose
        >
            <Form
                form={form}
                layout="vertical"
                onFinish={save}
            >
                <Row gutter={16}>
                    <Col xs={24} md={8}>
                        <Form.Item
                            name="student_id"
                            label={t('Student ID')}
                            extra={
                                student
                                    ? null
                                    : t(
                                        'Leave empty to auto-generate'
                                    )
                            }
                        >
                            <Input
                                placeholder={
                                    student
                                        ? ''
                                        : nextId
                                            ? `${t('Auto')}: ${nextId}`
                                            : t('Auto')
                                }
                            />
                        </Form.Item>
                    </Col>
                </Row>

                <Row gutter={16}>
                    <Col xs={24}>
                        <strong>
                            {t('English name')}
                        </strong>
                    </Col>

                    <Col xs={12}>
                        <Form.Item
                            name="first_name_en"
                            label={t('First name')}
                        >
                            <Input />
                        </Form.Item>
                    </Col>

                    <Col xs={12}>
                        <Form.Item
                            name="last_name_en"
                            label={t('Last name')}
                        >
                            <Input />
                        </Form.Item>
                    </Col>
                </Row>

                <Row gutter={16}>
                    <Col xs={24}>
                        <strong>
                            {t('Khmer name')}
                        </strong>
                    </Col>

                    <Col xs={12}>
                        <Form.Item
                            name="first_name_km"
                            label={t('First name')}
                            rules={[
                                {
                                    required: true,
                                },
                            ]}
                        >
                            <Input />
                        </Form.Item>
                    </Col>

                    <Col xs={12}>
                        <Form.Item
                            name="last_name_km"
                            label={t('Last name')}
                            rules={[
                                {
                                    required: true,
                                },
                            ]}
                        >
                            <Input />
                        </Form.Item>
                    </Col>
                </Row>

                <Row gutter={16}>
                    <Col xs={12} md={8}>
                        <Form.Item
                            name="gender"
                            label={t('Gender')}
                            rules={[
                                {
                                    required: true,
                                },
                            ]}
                        >
                            <Select
                                options={[
                                    {
                                        value: 'male',
                                        label: t('Male'),
                                    },
                                    {
                                        value: 'female',
                                        label: t('Female'),
                                    },
                                ]}
                            />
                        </Form.Item>
                    </Col>

                    <Col xs={12} md={8}>
                        <Form.Item
                            name="date_of_birth"
                            label={t('Date of birth')}
                        >
                            <DatePicker
                                style={{
                                    width: '100%',
                                }}
                            />
                        </Form.Item>
                    </Col>

                    <Col xs={24} md={8}>
                        <Form.Item
                            name="phone"
                            label={t('Phone')}
                        >
                            <Input />
                        </Form.Item>
                    </Col>
                </Row>

                <LocationSelect form={form} />

                <Form.Item
                    name="address"
                    label={t(
                        'House / street (optional)'
                    )}
                >
                    <Input />
                </Form.Item>

                <Row gutter={16}>
                    <Col xs={24} md={12}>
                        <Form.Item
                            name="guardian_name"
                            label={t(
                                'Parent or guardian'
                            )}
                        >
                            <Input />
                        </Form.Item>
                    </Col>

                    <Col xs={24} md={12}>
                        <Form.Item
                            name="guardian_phone"
                            label={t(
                                'Guardian phone'
                            )}
                        >
                            <Input />
                        </Form.Item>
                    </Col>

                    <Col xs={24} md={8}>
                        <Form.Item
                            name="class_id"
                            label={t('Class')}
                        >
                            <Select
                                allowClear
                                showSearch
                                optionFilterProp="label"
                                options={classes.map(
                                    (studentClass) => ({
                                        value:
                                            studentClass.id,
                                        label:
                                            studentClass.name,
                                    })
                                )}
                            />
                        </Form.Item>
                    </Col>

                    <Col xs={12} md={8}>
                        <Form.Item
                            name="enrollment_date"
                            label={t(
                                'Enrollment date'
                            )}
                        >
                            <DatePicker
                                style={{
                                    width: '100%',
                                }}
                            />
                        </Form.Item>
                    </Col>

                    <Col xs={12} md={8}>
                        <Form.Item
                            name="status"
                            label={t('Status')}
                            rules={[
                                {
                                    required: true,
                                },
                            ]}
                        >
                            <Select
                                options={[
                                    'active',
                                    'inactive',
                                    'graduated',
                                    'transferred',
                                ].map((status) => ({
                                    value: status,
                                    label: t(
                                        status[0].toUpperCase() +
                                        status.slice(1)
                                    ),
                                }))}
                            />
                        </Form.Item>
                    </Col>
                </Row>
            </Form>
        </Modal>
    );
}
