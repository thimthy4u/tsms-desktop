import React from "react";
import { Head, Link, router, usePage } from "@inertiajs/react";
import { Button, Card, Flex, Input, Popconfirm, Select, Table } from "antd";
import { PlusOutlined, UploadOutlined } from "@ant-design/icons";

import PageHeader from "../../Components/Common/PageHeader";
import ExportMenu from "../../Components/Common/ExportMenu";
import StatusTag from "../../Components/Common/StatusTag";
import StudentAvatar from "../../Components/Students/StudentAvatar";

import { t } from "../../lib/i18n";
import { studentName } from "../../lib/student";

export default function Index({ students, classes, filters }) {
    const { auth, locale = "km" } = usePage().props;

    const isAdmin = auth.user.role === "admin";
    const canImportStudents = isAdmin || Boolean(auth.user.can_import_students);
    const canExportStudents = isAdmin || Boolean(auth.user.can_export_students);

    const hasEditableStudents =
        isAdmin ||
        students.data.some((student) =>
            Boolean(student.can_edit || student.can_delete),
        );

    const go = (patch) => {
        router.get(
            "/students",
            {
                ...filters,
                ...patch,
                page: patch.page ?? 1,
            },
            {
                preserveState: true,
                replace: true,
            },
        );
    };

    const columns = [
        {
            title: t("ID"),
            dataIndex: "student_id",
            width: 130,
        },
        {
            title: t("Name"),
            key: "name",
            render: (_, record) => (
                <Flex align="center" gap={10}>
                    <StudentAvatar student={record} size={34} />
                    <Link href={`/students/${record.id}`}>
                        {studentName(record, locale)}
                    </Link>
                </Flex>
            ),
        },
        {
            title: t("Gender"),
            dataIndex: "gender",
            width: 100,
            render: (value) => <StatusTag value={value} />,
        },
        {
            title: t("Class"),
            render: (_, record) =>
                record.classes
                    ?.map((studentClass) => studentClass.name)
                    .join(", ") || "—",
        },
        {
            title: t("Guardian"),
            dataIndex: "guardian_name",
            responsive: ["lg"],
        },
        {
            title: t("Status"),
            dataIndex: "status",
            width: 110,
            render: (value) => <StatusTag value={value} />,
        },
        hasEditableStudents && {
            title: "",
            width: 130,
            render: (_, record) =>
                isAdmin || record.can_edit || record.can_delete ? (
                    <Flex gap={4}>
                        {(isAdmin || record.can_edit) && (
                            <Button
                                size="small"
                                onClick={() =>
                                    router.visit(`/students/${record.id}/edit`)
                                }
                            >
                                {t("Edit")}
                            </Button>
                        )}

                        {(isAdmin || record.can_delete) && (
                            <Popconfirm
                                title={t("Delete this student?")}
                                description={t(
                                    "Their attendance and grades are deleted too.",
                                )}
                                okText={t("Delete")}
                                okButtonProps={{ danger: true }}
                                onConfirm={() =>
                                    router.delete(`/students/${record.id}`)
                                }
                            >
                                <Button size="small" danger>
                                    {t("Delete")}
                                </Button>
                            </Popconfirm>
                        )}
                    </Flex>
                ) : null,
        },
    ].filter(Boolean);

    return (
        <>
            <Head title={t("Students")} />

            <PageHeader
                title={t("Students")}
                subtitle={`${students.total} ${t("students")}`}
                extra={
                    <>
                        {canExportStudents && (
                            <ExportMenu
                                baseUrl="/students/export"
                                params={filters}
                            />
                        )}

                        {canImportStudents && (
                            <Link href="/students/import">
                                <Button icon={<UploadOutlined />}>
                                    {t("Import")}
                                </Button>
                            </Link>
                        )}

                        {isAdmin && (
                            <Button
                                type="primary"
                                icon={<PlusOutlined />}
                                onClick={() => router.visit("/students/create")}
                            >
                                {t("Add student")}
                            </Button>
                        )}
                    </>
                }
            />

            <Card>
                <Flex gap={12} wrap style={{ marginBottom: 16 }}>
                    <Input.Search
                        allowClear
                        placeholder={t("Search name, ID or guardian")}
                        defaultValue={filters.q}
                        style={{ width: 280 }}
                        onSearch={(q) => go({ q })}
                    />

                    <Select
                        allowClear
                        placeholder={t("All classes")}
                        style={{ width: 180 }}
                        value={
                            filters.class_id
                                ? Number(filters.class_id)
                                : undefined
                        }
                        options={classes.map((studentClass) => ({
                            value: studentClass.id,
                            label: studentClass.name,
                        }))}
                        onChange={(class_id) => go({ class_id })}
                    />

                    <Select
                        allowClear
                        placeholder={t("Any status")}
                        style={{ width: 150 }}
                        value={filters.status}
                        options={[
                            "active",
                            "inactive",
                            "graduated",
                            "transferred",
                        ].map((status) => ({
                            value: status,
                            label: t(status[0].toUpperCase() + status.slice(1)),
                        }))}
                        onChange={(status) => go({ status })}
                    />
                </Flex>

                <Table
                    rowKey="id"
                    columns={columns}
                    dataSource={students.data}
                    scroll={{ x: 700 }}
                    locale={{
                        emptyText: t("No students match these filters."),
                    }}
                    pagination={{
                        current: students.current_page,
                        pageSize: students.per_page,
                        total: students.total,
                        showSizeChanger: false,
                        onChange: (page) => go({ page }),
                    }}
                />
            </Card>
        </>
    );
}
