import React, { useState } from "react";
import { Head, usePage } from "@inertiajs/react";
import { Card, Col, Progress, Row, Select, Table, Typography } from "antd";

import PageHeader from "../../Components/Common/PageHeader";
import ExportMenu from "../../Components/Common/ExportMenu";

import { t } from "../../lib/i18n";

export default function Index({ classes = [], summary = [] }) {
    const { auth } = usePage().props;
    const canExportStudents =
        auth.user.role === "admin" || Boolean(auth.user.can_export_students);
    const [classId, setClassId] = useState(undefined);

    const safeClasses = Array.isArray(classes) ? classes : [];
    const safeSummary = Array.isArray(summary) ? summary : [];

    const params = classId != null ? { class_id: classId } : {};

    const reports = [
        canExportStudents && {
            title: "Student list",
            url: "/students/export",
            description: "Every student with class, guardian and status.",
        },
        {
            title: "Attendance report",
            url: "/attendance/export",
            description: "Daily attendance records for each student.",
        },
        {
            title: "Grade report",
            url: "/reports/export/grades",
            description: "Every score with assessment, subject and feedback.",
        },
        {
            title: "Student progress",
            url: "/reports/export/progress",
            description: "Average grade and attendance rate per student.",
        },
    ].filter(Boolean);

    const columns = [
        {
            title: t("Class"),
            dataIndex: "name",
            key: "name",
        },
        {
            title: t("Attendance rate"),
            dataIndex: "attendanceRate",
            key: "attendanceRate",
            width: 200,
            render: (value) =>
                value == null ? (
                    "—"
                ) : (
                    <Progress percent={Number(value)} size="small" />
                ),
        },
        {
            title: t("Average grade"),
            dataIndex: "averageGrade",
            key: "averageGrade",
            width: 200,
            render: (value) =>
                value == null ? (
                    "—"
                ) : (
                    <Progress
                        percent={Number(value)}
                        size="small"
                        strokeColor="#0f6b6e"
                    />
                ),
        },
    ];

    return (
        <>
            <Head title={t("Reports")} />

            <PageHeader
                title={t("Reports")}
                subtitle={t("Class statistics and downloadable reports")}
            />

            <Card title={t("Class overview")} style={{ marginBottom: 16 }}>
                <Table
                    rowKey="id"
                    dataSource={safeSummary}
                    columns={columns}
                    pagination={false}
                    size="middle"
                    scroll={{ x: 520 }}
                    locale={{
                        emptyText: t("No classes yet."),
                    }}
                />
            </Card>

            <Card
                title={t("Export reports")}
                extra={
                    <Select
                        showSearch
                        allowClear
                        optionFilterProp="label"
                        placeholder={t("All my classes")}
                        style={{
                            width: 200,
                            maxWidth: "100%",
                        }}
                        value={classId}
                        onChange={(value) => setClassId(value ?? undefined)}
                        options={safeClasses.map((item) => ({
                            value: Number(item.id),
                            label: item.name,
                        }))}
                    />
                }
            >
                <Row gutter={[16, 16]}>
                    {reports.map((report) => (
                        <Col xs={24} md={12} key={report.url}>
                            <Card
                                size="small"
                                type="inner"
                                title={t(report.title)}
                                extra={
                                    <ExportMenu
                                        baseUrl={report.url}
                                        params={params}
                                    />
                                }
                            >
                                <Typography.Text type="secondary">
                                    {t(report.description)}
                                </Typography.Text>
                            </Card>
                        </Col>
                    ))}
                </Row>
            </Card>
        </>
    );
}
