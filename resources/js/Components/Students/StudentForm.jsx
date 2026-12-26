import React, { useEffect, useState } from "react";
import { Link, router } from "@inertiajs/react";
import {
    Button,
    Card,
    Col,
    DatePicker,
    Flex,
    Form,
    Input,
    Row,
    Select,
    Space,
    Typography,
    Upload,
} from "antd";
import {
    ArrowLeftOutlined,
    DeleteOutlined,
    SaveOutlined,
    UploadOutlined,
} from "@ant-design/icons";

import LocationSelect from "../Common/LocationSelect";
import StudentAvatar from "./StudentAvatar";
import { dateOut, toDay } from "../../lib/forms";
import { t } from "../../lib/i18n";

export default function StudentForm({ student = null, classes = [] }) {
    const [form] = Form.useForm();
    const [loading, setLoading] = useState(false);
    const [nextId, setNextId] = useState("");
    const [avatarFile, setAvatarFile] = useState(null);
    const [avatarPreview, setAvatarPreview] = useState(null);
    const [removeAvatar, setRemoveAvatar] = useState(false);

    const isEdit = Boolean(student);
    const watchedGender = Form.useWatch("gender", form);

    useEffect(() => {
        form.resetFields();
        setAvatarFile(null);
        setAvatarPreview(null);
        setRemoveAvatar(false);

        if (student) {
            form.setFieldsValue({
                ...student,
                date_of_birth: toDay(student.date_of_birth),
                enrollment_date: toDay(student.enrollment_date),
                class_id: student.classes?.[0]?.id,
            });
        } else {
            form.setFieldsValue({
                status: "active",
                gender: "male",
            });
        }
    }, [student, form]);

    useEffect(() => {
        return () => {
            if (avatarPreview) {
                URL.revokeObjectURL(avatarPreview);
            }
        };
    }, [avatarPreview]);

    useEffect(() => {
        if (isEdit) return;

        let active = true;

        fetch("/settings/codes/student/preview", {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
        })
            .then((response) => (response.ok ? response.json() : null))
            .then((data) => {
                if (active) setNextId(data?.code || "");
            })
            .catch(() => {
                if (active) setNextId("");
            });

        return () => {
            active = false;
        };
    }, [isEdit]);

    const handleAvatarSelect = (file) => {
        if (avatarPreview) {
            URL.revokeObjectURL(avatarPreview);
        }

        setAvatarFile(file);
        setAvatarPreview(URL.createObjectURL(file));
        setRemoveAvatar(false);

        return false; // Prevent Ant Design auto-upload
    };

    const handleAvatarRemove = () => {
        if (avatarPreview) {
            URL.revokeObjectURL(avatarPreview);
        }

        setAvatarFile(null);
        setAvatarPreview(null);
        setRemoveAvatar(true);
    };

    const currentAvatarSrc =
        avatarPreview || (removeAvatar ? null : student?.avatar_url) || null;

    const save = (values) => {
        const data = {
            ...values,
            student_id: values.student_id ?? "",
            date_of_birth: dateOut(values.date_of_birth) ?? "",
            enrollment_date: dateOut(values.enrollment_date) ?? "",
            class_id: values.class_id ?? "",
            province_code: values.province_code ?? "",
            district_code: values.district_code ?? "",
            commune_code: values.commune_code ?? "",
            village_code: values.village_code ?? "",
            remove_avatar: removeAvatar ? 1 : 0,
        };

        if (avatarFile) {
            data.avatar = avatarFile;
        }

        if (isEdit) {
            data._method = "put";
        }

        setLoading(true);
        router.post(isEdit ? `/students/${student.id}` : "/students", data, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => router.visit("/students"),
            onError: (errors) =>
                form.setFields(
                    Object.entries(errors).map(([name, error]) => ({
                        name,
                        errors: [error],
                    })),
                ),
            onFinish: () => setLoading(false),
        });
    };

    const sectionTitle = (title) => (
        <div
            style={{
                fontWeight: 600,
                fontSize: 16,
                marginBottom: 16,
            }}
        >
            {t(title)}
        </div>
    );

    return (
        <Form
            form={form}
            layout="vertical"
            onFinish={save}
            scrollToFirstError
            style={{ width: "100%" }}
        >
            <Flex
                justify="space-between"
                align="center"
                wrap
                gap={12}
                style={{ marginBottom: 20 }}
            >
                <Link href="/students">
                    <Button icon={<ArrowLeftOutlined />}>
                        {t("Back to students")}
                    </Button>
                </Link>

                <Space>
                    <Link href="/students">
                        <Button>{t("Cancel")}</Button>
                    </Link>

                    <Button
                        type="primary"
                        htmlType="submit"
                        loading={loading}
                        icon={<SaveOutlined />}
                    >
                        {t("Save student")}
                    </Button>
                </Space>
            </Flex>

            <Card style={{ marginBottom: 16 }}>
                {sectionTitle("Student information")}

                <Flex align="center" gap={16} wrap style={{ marginBottom: 20 }}>
                    <StudentAvatar
                        src={currentAvatarSrc}
                        gender={watchedGender}
                        size={72}
                    />

                    <div>
                        <div style={{ fontWeight: 500, marginBottom: 6 }}>
                            {t("Profile photo (optional)")}
                        </div>

                        <Space wrap>
                            <Upload
                                accept=".jpg,.jpeg,.png,.webp"
                                showUploadList={false}
                                beforeUpload={handleAvatarSelect}
                            >
                                <Button icon={<UploadOutlined />}>
                                    {t("Upload photo")}
                                </Button>
                            </Upload>

                            {currentAvatarSrc && (
                                <Button
                                    danger
                                    icon={<DeleteOutlined />}
                                    onClick={handleAvatarRemove}
                                >
                                    {t("Remove photo")}
                                </Button>
                            )}
                        </Space>

                        <div style={{ marginTop: 4 }}>
                            <Typography.Text
                                type="secondary"
                                style={{ fontSize: 12 }}
                            >
                                {t(
                                    "JPG, PNG or WebP, up to 2 MB. Leave empty to use gender icon.",
                                )}
                            </Typography.Text>
                        </div>
                    </div>
                </Flex>

                <Row gutter={16}>
                    <Col xs={24} md={8}>
                        <Form.Item
                            name="student_id"
                            label={t("Student ID")}
                            extra={
                                isEdit
                                    ? null
                                    : t("Leave empty to auto-generate")
                            }
                        >
                            <Input
                                placeholder={
                                    isEdit
                                        ? ""
                                        : nextId
                                          ? `${t("Auto")}: ${nextId}`
                                          : t("Auto")
                                }
                            />
                        </Form.Item>
                    </Col>
                </Row>

                {sectionTitle("English name")}

                <Row gutter={16}>
                    <Col xs={24} md={12}>
                        <Form.Item name="first_name_en" label={t("First name")}>
                            <Input />
                        </Form.Item>
                    </Col>

                    <Col xs={24} md={12}>
                        <Form.Item name="last_name_en" label={t("Last name")}>
                            <Input />
                        </Form.Item>
                    </Col>
                </Row>

                {sectionTitle("Khmer name")}

                <Row gutter={16}>
                    <Col xs={24} md={12}>
                        <Form.Item
                            name="first_name_km"
                            label={t("First name")}
                            rules={[{ required: true }]}
                        >
                            <Input />
                        </Form.Item>
                    </Col>

                    <Col xs={24} md={12}>
                        <Form.Item
                            name="last_name_km"
                            label={t("Last name")}
                            rules={[{ required: true }]}
                        >
                            <Input />
                        </Form.Item>
                    </Col>
                </Row>

                <Row gutter={16}>
                    <Col xs={24} md={8}>
                        <Form.Item
                            name="gender"
                            label={t("Gender")}
                            rules={[{ required: true }]}
                        >
                            <Select
                                options={[
                                    {
                                        value: "male",
                                        label: t("Male"),
                                    },
                                    {
                                        value: "female",
                                        label: t("Female"),
                                    },
                                ]}
                            />
                        </Form.Item>
                    </Col>

                    <Col xs={24} md={8}>
                        <Form.Item
                            name="date_of_birth"
                            label={t("Date of birth")}
                        >
                            <DatePicker style={{ width: "100%" }} />
                        </Form.Item>
                    </Col>

                    <Col xs={24} md={8}>
                        <Form.Item name="phone" label={t("Phone")}>
                            <Input />
                        </Form.Item>
                    </Col>
                </Row>
            </Card>

            <Card style={{ marginBottom: 16 }}>
                {sectionTitle("Address information")}

                <LocationSelect form={form} />

                <Form.Item
                    name="address"
                    label={t("House / street (optional)")}
                >
                    <Input />
                </Form.Item>
            </Card>

            <Card style={{ marginBottom: 16 }}>
                {sectionTitle("Guardian information")}

                <Row gutter={16}>
                    <Col xs={24} md={12}>
                        <Form.Item
                            name="guardian_name"
                            label={t("Parent or guardian")}
                        >
                            <Input />
                        </Form.Item>
                    </Col>

                    <Col xs={24} md={12}>
                        <Form.Item
                            name="guardian_phone"
                            label={t("Guardian phone")}
                        >
                            <Input />
                        </Form.Item>
                    </Col>
                </Row>
            </Card>

            <Card style={{ marginBottom: 16 }}>
                {sectionTitle("Enrollment information")}

                <Row gutter={16}>
                    <Col xs={24} md={8}>
                        <Form.Item name="class_id" label={t("Class")}>
                            <Select
                                allowClear
                                showSearch
                                optionFilterProp="label"
                                options={classes.map((item) => ({
                                    value: item.id,
                                    label: item.name,
                                }))}
                            />
                        </Form.Item>
                    </Col>

                    <Col xs={24} md={8}>
                        <Form.Item
                            name="enrollment_date"
                            label={t("Enrollment date")}
                        >
                            <DatePicker style={{ width: "100%" }} />
                        </Form.Item>
                    </Col>

                    <Col xs={24} md={8}>
                        <Form.Item
                            name="status"
                            label={t("Status")}
                            rules={[{ required: true }]}
                        >
                            <Select
                                options={[
                                    "active",
                                    "inactive",
                                    "graduated",
                                    "transferred",
                                ].map((status) => ({
                                    value: status,
                                    label: t(
                                        status[0].toUpperCase() +
                                            status.slice(1),
                                    ),
                                }))}
                            />
                        </Form.Item>
                    </Col>
                </Row>
            </Card>

            <Flex justify="end" gap={12} wrap>
                <Link href="/students">
                    <Button>{t("Cancel")}</Button>
                </Link>

                <Button
                    type="primary"
                    htmlType="submit"
                    loading={loading}
                    icon={<SaveOutlined />}
                >
                    {t("Save student")}
                </Button>
            </Flex>
        </Form>
    );
}
