import React from "react";
import { Head, Link, usePage } from "@inertiajs/react";
import {
    Button,
    Card,
    Col,
    Descriptions,
    Flex,
    Progress,
    Row,
    Statistic,
    Table,
    Tabs,
} from "antd";

import PageHeader from "../../Components/Common/PageHeader";
import StatusTag from "../../Components/Common/StatusTag";
import StudentAvatar from "../../Components/Students/StudentAvatar";
import { fmtDate } from "../../lib/forms";
import { t } from "../../lib/i18n";
import { studentName } from "../../lib/student";

export default function Show({
    student,
    canEdit = false,
    addressText,
    attendance,
    attendanceSummary,
    grades,
    average,
    bySubject,
}) {
    const { locale = "km" } = usePage().props;

    // Get the student's name based on the selected language.
    const name = studentName(student, locale);

    return (
        <>
            <Head title={name} />

            <PageHeader
                title={name}
                subtitle={`${student.student_id} · ${
                    student.classes
                        .map((studentClass) => studentClass.name)
                        .join(", ") || t("No class")
                }`}
                extra={
                    <>
                        {canEdit && (
                            <Link href={`/students/${student.id}/edit`}>
                                <Button>{t("Edit")}</Button>
                            </Link>
                        )}
                        <Link href="/students">{t("Back to students")}</Link>
                    </>
                }
            />

            <Row gutter={[16, 16]}>
                {/* Student details */}
                <Col xs={24} lg={10}>
                    <Card title={t("Details")}>
                        <Flex
                            align="center"
                            gap={16}
                            style={{ marginBottom: 16 }}
                        >
                            <StudentAvatar student={student} size={64} />
                            <div>
                                <div style={{ fontWeight: 600, fontSize: 16 }}>
                                    {name || "—"}
                                </div>
                                <div style={{ color: "#6b7780", fontSize: 13 }}>
                                    {student.student_id}
                                </div>
                            </div>
                        </Flex>

                        <Descriptions column={1} size="small">
                            <Descriptions.Item label={t("Name")}>
                                <b>{name || "—"}</b>
                            </Descriptions.Item>

                            <Descriptions.Item label={t("Gender")}>
                                <StatusTag value={student.gender} />
                            </Descriptions.Item>

                            <Descriptions.Item label={t("Date of birth")}>
                                {fmtDate(student.date_of_birth)}
                            </Descriptions.Item>

                            <Descriptions.Item label={t("Phone")}>
                                {student.phone || "—"}
                            </Descriptions.Item>

                            <Descriptions.Item label={t("Address")}>
                                {addressText || "—"}
                            </Descriptions.Item>

                            <Descriptions.Item label={t("Guardian")}>
                                {student.guardian_name || "—"}{" "}
                                {student.guardian_phone &&
                                    `(${student.guardian_phone})`}
                            </Descriptions.Item>

                            <Descriptions.Item label={t("Enrolled")}>
                                {fmtDate(student.enrollment_date)}
                            </Descriptions.Item>

                            <Descriptions.Item label={t("Status")}>
                                <StatusTag value={student.status} />
                            </Descriptions.Item>
                        </Descriptions>
                    </Card>
                </Col>

                {/* Academic progress */}
                <Col xs={24} lg={14}>
                    <Card title={t("Academic progress")}>
                        <Row gutter={16}>
                            <Col span={8}>
                                <Statistic
                                    title={t("Average")}
                                    value={average ?? "—"}
                                    suffix={average !== null ? "%" : ""}
                                />
                            </Col>

                            <Col span={8}>
                                <Statistic
                                    title={t("Present / late")}
                                    value={
                                        (attendanceSummary.present || 0) +
                                        (attendanceSummary.late || 0)
                                    }
                                />
                            </Col>

                            <Col span={8}>
                                <Statistic
                                    title={t("Absent")}
                                    value={attendanceSummary.absent || 0}
                                />
                            </Col>
                        </Row>

                        <div style={{ marginTop: 16 }}>
                            {bySubject.map((subject) => (
                                <div key={subject.subject}>
                                    {subject.subject}

                                    <Progress
                                        percent={subject.average}
                                        size="small"
                                    />
                                </div>
                            ))}
                        </div>
                    </Card>
                </Col>

                {/* Grades and attendance */}
                <Col span={24}>
                    <Card>
                        <Tabs
                            items={[
                                {
                                    key: "grades",
                                    label: t("Grades"),
                                    children: (
                                        <Table
                                            rowKey="id"
                                            size="small"
                                            dataSource={grades}
                                            pagination={{ pageSize: 8 }}
                                            scroll={{ x: 600 }}
                                            columns={[
                                                {
                                                    title: t("Date"),
                                                    dataIndex: "date",
                                                    render: fmtDate,
                                                },
                                                {
                                                    title: t("Subject"),
                                                    dataIndex: "subject",
                                                },
                                                {
                                                    title: t("Assessment"),
                                                    dataIndex: "title",
                                                },
                                                {
                                                    title: t("Score"),
                                                    render: (_, record) =>
                                                        `${record.score} / ${record.max}`,
                                                },
                                                {
                                                    title: "%",
                                                    dataIndex: "percent",
                                                },
                                                {
                                                    title: t("Feedback"),
                                                    dataIndex: "feedback",
                                                },
                                            ]}
                                        />
                                    ),
                                },
                                {
                                    key: "attendance",
                                    label: t("Attendance history"),
                                    children: (
                                        <Table
                                            rowKey="id"
                                            size="small"
                                            dataSource={attendance}
                                            pagination={{ pageSize: 10 }}
                                            columns={[
                                                {
                                                    title: t("Date"),
                                                    dataIndex: "date",
                                                    render: fmtDate,
                                                },
                                                {
                                                    title: t("Status"),
                                                    dataIndex: "status",
                                                    render: (value) => (
                                                        <StatusTag
                                                            value={value}
                                                        />
                                                    ),
                                                },
                                                {
                                                    title: t("Note"),
                                                    dataIndex: "note",
                                                },
                                            ]}
                                        />
                                    ),
                                },
                            ]}
                        />
                    </Card>
                </Col>
            </Row>
        </>
    );
}
