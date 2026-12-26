import React, { useState } from "react";
import { Head, router } from "@inertiajs/react";
import {
    Alert,
    Button,
    Card,
    Col,
    Form,
    Input,
    InputNumber,
    Modal,
    Popconfirm,
    Row,
    Select,
    Space,
    Switch,
    Table,
    Tabs,
    Typography,
} from "antd";
import { PlusOutlined } from "@ant-design/icons";
import PageHeader from "../../Components/Common/PageHeader";
import { submit } from "../../lib/forms";
import { t } from "../../lib/i18n";

/* ---------- Teachers / subjects dialog ---------- */
function CrudModal({ open, title, record, url, fields, onClose }) {
    const [form] = Form.useForm();
    const [loading, setLoading] = useState(false);
    React.useEffect(() => {
        if (open) {
            form.resetFields();
            form.setFieldsValue(
                record ?? {
                    is_active: true,
                    can_import_students: false,
                    can_export_students: true,
                    can_edit_students: false,
                    can_manage_classes: false,
                },
            );
        }
    }, [open, record]);
    return (
        <Modal
            open={open}
            title={title}
            onCancel={onClose}
            onOk={() => form.submit()}
            confirmLoading={loading}
            okText={t("Save")}
            destroyOnClose
        >
            <Form
                form={form}
                layout="vertical"
                onFinish={(v) =>
                    submit(
                        record ? "put" : "post",
                        record ? `${url}/${record.id}` : url,
                        v,
                        form,
                        { onDone: onClose, setLoading },
                    )
                }
            >
                {fields.map((f) => (
                    <Form.Item
                        key={f.name}
                        name={f.name}
                        label={f.label}
                        valuePropName={f.switch ? "checked" : "value"}
                        extra={f.extra}
                        rules={[
                            {
                                required:
                                    f.required &&
                                    !(f.name === "password" && record),
                            },
                        ]}
                    >
                        {f.switch ? (
                            <Switch />
                        ) : f.password ? (
                            <Input.Password
                                placeholder={
                                    record
                                        ? t("Leave blank to keep current")
                                        : ""
                                }
                            />
                        ) : (
                            <Input placeholder={f.placeholder} />
                        )}
                    </Form.Item>
                ))}
            </Form>
        </Modal>
    );
}

/* ---------- ID format ---------- */
const sample = (pattern, padding, n) => {
    const d = new Date();
    return (pattern || "")
        .replace(/\{YYYY\}/g, d.getFullYear())
        .replace(/\{YY\}/g, String(d.getFullYear()).slice(-2))
        .replace(/\{MM\}/g, String(d.getMonth() + 1).padStart(2, "0"))
        .replace(/\{SEQ\}/g, String(n).padStart(padding || 1, "0"));
};
const TOKENS = ["{YYYY}", "{YY}", "{MM}", "{SEQ}"];

function CodeCard({ code }) {
    const [form] = Form.useForm();
    const [saving, setSaving] = useState(false);
    const pattern = Form.useWatch("pattern", form);
    const padding = Form.useWatch("padding", form);
    const start = Form.useWatch("start_number", form);
    const titles = { student: t("Student ID"), teacher: t("Teacher staff ID") };

    return (
        <Card
            type="inner"
            title={titles[code.entity] ?? code.entity}
            style={{ marginBottom: 16 }}
        >
            <Form
                form={form}
                layout="vertical"
                initialValues={code}
                onFinish={(v) =>
                    submit("put", `/settings/codes/${code.entity}`, v, form, {
                        setLoading: setSaving,
                    })
                }
            >
                <Row gutter={16}>
                    <Col xs={24} md={12}>
                        <Form.Item
                            name="pattern"
                            label={t("Format")}
                            rules={[{ required: true }]}
                            extra={t(
                                "Use {YYYY} year, {YY} short year, {MM} month and {SEQ} running number.",
                            )}
                        >
                            <Input placeholder="KH-{YYYY}-{SEQ}" />
                        </Form.Item>
                        <Space wrap size={4} style={{ marginBottom: 16 }}>
                            {TOKENS.map((tok) => (
                                <Button
                                    key={tok}
                                    size="small"
                                    onClick={() =>
                                        form.setFieldValue(
                                            "pattern",
                                            (form.getFieldValue("pattern") ||
                                                "") + tok,
                                        )
                                    }
                                >
                                    {tok}
                                </Button>
                            ))}
                        </Space>
                    </Col>
                    <Col xs={12} md={4}>
                        <Form.Item
                            name="padding"
                            label={t("Number of digits")}
                            rules={[{ required: true }]}
                        >
                            <InputNumber
                                min={1}
                                max={10}
                                style={{ width: "100%" }}
                            />
                        </Form.Item>
                    </Col>
                    <Col xs={12} md={4}>
                        <Form.Item
                            name="start_number"
                            label={t("Start number")}
                            rules={[{ required: true }]}
                        >
                            <InputNumber min={0} style={{ width: "100%" }} />
                        </Form.Item>
                    </Col>
                    <Col xs={24} md={4}>
                        <Form.Item
                            name="reset_period"
                            label={t("Restart numbering")}
                            rules={[{ required: true }]}
                        >
                            <Select
                                options={[
                                    { value: "never", label: t("Never") },
                                    { value: "yearly", label: t("Every year") },
                                    {
                                        value: "monthly",
                                        label: t("Every month"),
                                    },
                                ]}
                            />
                        </Form.Item>
                    </Col>
                </Row>

                <Alert
                    type="info"
                    showIcon
                    style={{ marginBottom: 16 }}
                    message={
                        <>
                            {t("Preview")}:{" "}
                            <b>{sample(pattern, padding, start || 1)}</b>
                        </>
                    }
                    description={
                        <>
                            {t("Next ID")}: <b>{code.preview}</b> ·{" "}
                            {t("Last number used")}: {code.last_number}
                        </>
                    }
                />

                <Space>
                    <Button type="primary" htmlType="submit" loading={saving}>
                        {t("Save format")}
                    </Button>
                    <Popconfirm
                        title={t("Reset the counter to zero?")}
                        okText={t("Reset counter")}
                        onConfirm={() =>
                            router.post(
                                `/settings/codes/${code.entity}/reset`,
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <Button>{t("Reset counter")}</Button>
                    </Popconfirm>
                </Space>
            </Form>
        </Card>
    );
}

/* ---------- School settings ---------- */
function SchoolCard({ school }) {
    const [form] = Form.useForm();
    const [saving, setSaving] = useState(false);

    React.useEffect(() => {
        form.setFieldsValue({ school_name: school.name });
    }, [school.name]);

    return (
        <Form
            form={form}
            layout="vertical"
            style={{ maxWidth: 560 }}
            initialValues={{ school_name: school.name }}
            onFinish={(values) =>
                submit("put", "/settings/school", values, form, {
                    setLoading: setSaving,
                })
            }
        >
            <Typography.Paragraph type="secondary">
                {t(
                    "The school name is printed on lesson plans and answer sheets.",
                )}
            </Typography.Paragraph>
            <Form.Item
                name="school_name"
                label={t("School name")}
                rules={[
                    { required: true, message: t("Enter the school name") },
                ]}
            >
                <Input maxLength={120} showCount />
            </Form.Item>
            <Space>
                <Button type="primary" htmlType="submit" loading={saving}>
                    {t("Save")}
                </Button>
                {school.custom && (
                    <Popconfirm
                        title={t("Reset to the default school name?")}
                        okText={t("Reset")}
                        onConfirm={() =>
                            router.delete("/settings/school", {
                                preserveScroll: true,
                            })
                        }
                    >
                        <Button>{t("Reset")}</Button>
                    </Popconfirm>
                )}
            </Space>
        </Form>
    );
}

/* ---------- Page ---------- */
export default function Settings({ teachers, subjects, codes, school }) {
    const [tm, setTm] = useState({ open: false, record: null });
    const [sm, setSm] = useState({ open: false, record: null });
    const del = (url) => router.delete(url, { preserveScroll: true });
    const updateTeacherPermission = (teacherId, patch) => {
        router.patch(`/settings/teachers/${teacherId}/permissions`, patch, {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title={t("Settings")} />
            <PageHeader
                title={t("Settings")}
                subtitle={t("Teacher accounts and subjects")}
            />
            <Card>
                <Tabs
                    items={[
                        {
                            key: "teachers",
                            label: t("Teachers"),
                            children: (
                                <>
                                    <Button
                                        type="primary"
                                        icon={<PlusOutlined />}
                                        style={{ marginBottom: 12 }}
                                        onClick={() =>
                                            setTm({ open: true, record: null })
                                        }
                                    >
                                        {t("Add teacher")}
                                    </Button>
                                    <Table
                                        rowKey="id"
                                        dataSource={teachers}
                                        pagination={false}
                                        scroll={{ x: 1120 }}
                                        columns={[
                                            {
                                                title: t("Staff ID"),
                                                dataIndex: "staff_id",
                                            },
                                            {
                                                title: t("Name"),
                                                dataIndex: "name",
                                            },
                                            {
                                                title: t("Email"),
                                                dataIndex: "email",
                                            },
                                            {
                                                title: t("Role"),
                                                dataIndex: "role",
                                                width: 150,
                                                render: (role) =>
                                                    role === "admin"
                                                        ? t("Administrator")
                                                        : t("Teacher"),
                                            },
                                            {
                                                title: t("Phone"),
                                                dataIndex: "phone",
                                            },
                                            {
                                                title: t("Import students"),
                                                dataIndex:
                                                    "can_import_students",
                                                width: 130,
                                                render: (v, r) => (
                                                    <Switch
                                                        size="small"
                                                        checked={Boolean(v)}
                                                        onChange={(checked) =>
                                                            updateTeacherPermission(
                                                                r.id,
                                                                {
                                                                    can_import_students:
                                                                        checked,
                                                                },
                                                            )
                                                        }
                                                    />
                                                ),
                                            },
                                            {
                                                title: t("Export students"),
                                                dataIndex:
                                                    "can_export_students",
                                                width: 130,
                                                render: (v, r) => (
                                                    <Switch
                                                        size="small"
                                                        checked={Boolean(v)}
                                                        onChange={(checked) =>
                                                            updateTeacherPermission(
                                                                r.id,
                                                                {
                                                                    can_export_students:
                                                                        checked,
                                                                },
                                                            )
                                                        }
                                                    />
                                                ),
                                            },
                                            {
                                                title: t("Edit student info"),
                                                dataIndex: "can_edit_students",
                                                width: 140,
                                                render: (v, r) => (
                                                    <Switch
                                                        size="small"
                                                        checked={Boolean(v)}
                                                        onChange={(checked) =>
                                                            updateTeacherPermission(
                                                                r.id,
                                                                {
                                                                    can_edit_students:
                                                                        checked,
                                                                },
                                                            )
                                                        }
                                                    />
                                                ),
                                            },
                                            {
                                                title: t("Manage classes"),
                                                dataIndex: "can_manage_classes",
                                                width: 140,
                                                render: (v, r) => (
                                                    <Switch
                                                        size="small"
                                                        checked={Boolean(v)}
                                                        onChange={(checked) =>
                                                            updateTeacherPermission(
                                                                r.id,
                                                                {
                                                                    can_manage_classes:
                                                                        checked,
                                                                },
                                                            )
                                                        }
                                                    />
                                                ),
                                            },
                                            {
                                                title: t("Active"),
                                                dataIndex: "is_active",
                                                render: (v) =>
                                                    v ? t("Yes") : t("No"),
                                            },
                                            {
                                                title: "",
                                                width: 150,
                                                render: (_, r) => (
                                                    <>
                                                        <Button
                                                            size="small"
                                                            style={{
                                                                marginRight: 4,
                                                            }}
                                                            onClick={() =>
                                                                setTm({
                                                                    open: true,
                                                                    record: r,
                                                                })
                                                            }
                                                        >
                                                            {t("Edit")}
                                                        </Button>
                                                        <Popconfirm
                                                            title={t(
                                                                "Delete this teacher account?",
                                                            )}
                                                            okText={t("Delete")}
                                                            okButtonProps={{
                                                                danger: true,
                                                            }}
                                                            onConfirm={() =>
                                                                del(
                                                                    `/settings/teachers/${r.id}`,
                                                                )
                                                            }
                                                        >
                                                            <Button
                                                                size="small"
                                                                danger
                                                            >
                                                                {t("Delete")}
                                                            </Button>
                                                        </Popconfirm>
                                                    </>
                                                ),
                                            },
                                        ]}
                                    />
                                </>
                            ),
                        },
                        {
                            key: "subjects",
                            label: t("Subjects"),
                            children: (
                                <>
                                    <Button
                                        type="primary"
                                        icon={<PlusOutlined />}
                                        style={{ marginBottom: 12 }}
                                        onClick={() =>
                                            setSm({ open: true, record: null })
                                        }
                                    >
                                        {t("Add subject")}
                                    </Button>
                                    <Table
                                        rowKey="id"
                                        dataSource={subjects}
                                        pagination={false}
                                        columns={[
                                            {
                                                title: t("Code"),
                                                dataIndex: "code",
                                            },
                                            {
                                                title: t("Name"),
                                                dataIndex: "name",
                                            },
                                            {
                                                title: t("Khmer name"),
                                                dataIndex: "name_km",
                                            },
                                            {
                                                title: "",
                                                width: 150,
                                                render: (_, r) => (
                                                    <>
                                                        <Button
                                                            size="small"
                                                            style={{
                                                                marginRight: 4,
                                                            }}
                                                            onClick={() =>
                                                                setSm({
                                                                    open: true,
                                                                    record: r,
                                                                })
                                                            }
                                                        >
                                                            {t("Edit")}
                                                        </Button>
                                                        <Popconfirm
                                                            title={t(
                                                                "Delete this subject?",
                                                            )}
                                                            okText={t("Delete")}
                                                            okButtonProps={{
                                                                danger: true,
                                                            }}
                                                            onConfirm={() =>
                                                                del(
                                                                    `/settings/subjects/${r.id}`,
                                                                )
                                                            }
                                                        >
                                                            <Button
                                                                size="small"
                                                                danger
                                                            >
                                                                {t("Delete")}
                                                            </Button>
                                                        </Popconfirm>
                                                    </>
                                                ),
                                            },
                                        ]}
                                    />
                                </>
                            ),
                        },
                        {
                            key: "ids",
                            label: t("ID format"),
                            children: (
                                <>
                                    <Typography.Paragraph type="secondary">
                                        {t(
                                            "Set how new student IDs and teacher staff IDs are generated. Leave the ID empty when adding a record and the next one is used.",
                                        )}
                                    </Typography.Paragraph>
                                    {codes.map((c) => (
                                        <CodeCard key={c.entity} code={c} />
                                    ))}
                                </>
                            ),
                        },
                        {
                            key: "school",
                            label: t("School"),
                            children: <SchoolCard school={school} />,
                        },
                    ]}
                />
            </Card>
            <CrudModal
                open={tm.open}
                record={tm.record}
                title={tm.record ? t("Edit teacher") : t("Add teacher")}
                url="/settings/teachers"
                onClose={() => setTm({ open: false, record: null })}
                fields={[
                    { name: "name", label: t("Full name"), required: true },
                    { name: "email", label: t("Email"), required: true },
                    {
                        name: "staff_id",
                        label: t("Staff ID"),
                        placeholder: tm.record ? "" : t("Auto"),
                        extra: tm.record
                            ? null
                            : t("Leave empty to auto-generate"),
                    },
                    { name: "phone", label: t("Phone") },
                    {
                        name: "password",
                        label: t("Password"),
                        required: true,
                        password: true,
                    },
                    {
                        name: "can_import_students",
                        label: t("Allow import students"),
                        switch: true,
                    },
                    {
                        name: "can_export_students",
                        label: t("Allow export students"),
                        switch: true,
                    },
                    {
                        name: "can_edit_students",
                        label: t("Allow edit student information"),
                        extra: t(
                            "This edit permission only allows editing existing students in assigned classes. Import/export permissions are separate; deleting students remains admin-only.",
                        ),
                        switch: true,
                    },
                    {
                        name: "can_manage_classes",
                        label: t("Allow manage own classes"),
                        switch: true,
                    },
                    ...(tm.record
                        ? [
                              {
                                  name: "is_active",
                                  label: t("Account active"),
                                  switch: true,
                              },
                          ]
                        : []),
                ]}
            />
            <CrudModal
                open={sm.open}
                record={sm.record}
                title={sm.record ? t("Edit subject") : t("Add subject")}
                url="/settings/subjects"
                onClose={() => setSm({ open: false, record: null })}
                fields={[
                    { name: "code", label: t("Code"), required: true },
                    { name: "name", label: t("Name"), required: true },
                    { name: "name_km", label: t("Khmer name") },
                ]}
            />
        </>
    );
}
