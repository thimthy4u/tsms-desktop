import React, { useState } from "react";
import { Head, Link, router, usePage } from "@inertiajs/react";
import { Button, Card, Col, Flex, Popconfirm, Row, Select, Table } from "antd";
import PageHeader from "../../Components/Common/PageHeader";
import StatusTag from "../../Components/Common/StatusTag";
import StudentAvatar from "../../Components/Students/StudentAvatar";

import { t } from "../../lib/i18n";
export default function Show({
    class: cls,
    students,
    assignments,
    availableStudents,
    teachers,
    subjects,
    canEnroll = false,
}) {
    const isAdmin = usePage().props.auth.user.role === "admin";
    const showEnroll = isAdmin || canEnroll;
    const [picked, setPicked] = useState([]);
    const [teacher, setTeacher] = useState();
    const [subject, setSubject] = useState();
    const base = `/classes/${cls.id}`;

    return (
        <>
            <Head title={cls.name} />
            <PageHeader
                title={cls.name}
                subtitle={`${t("Grade")} ${cls.grade_level} · ${cls.academic_year}${cls.room ? ` · ${cls.room}` : ""}`}
                extra={
                    <>
                        <Link href={`/attendance?class_id=${cls.id}`}>
                            <Button>{t("Take attendance")}</Button>
                        </Link>
                        <Link href="/classes">{t("Back to classes")}</Link>
                    </>
                }
            />
            <Row gutter={[16, 16]}>
                <Col xs={24} lg={14}>
                    <Card title={`${t("Students")} (${students.length})`}>
                        {showEnroll && (
                            <Flex gap={8} style={{ marginBottom: 12 }}>
                                <Select
                                    mode="multiple"
                                    showSearch
                                    optionFilterProp="label"
                                    style={{ flex: 1 }}
                                    placeholder={t("Choose students to enrol")}
                                    value={picked}
                                    onChange={setPicked}
                                    options={availableStudents.map((s) => ({
                                        value: s.id,
                                        label: `${s.student_id} · ${s.full_name}`,
                                    }))}
                                />
                                <Button
                                    type="primary"
                                    disabled={!picked.length}
                                    onClick={() =>
                                        router.post(
                                            `${base}/students`,
                                            { student_ids: picked },
                                            { onSuccess: () => setPicked([]) },
                                        )
                                    }
                                >
                                    {t("Enrol")}
                                </Button>
                            </Flex>
                        )}
                        <Table
                            rowKey="id"
                            size="small"
                            dataSource={students}
                            pagination={{ pageSize: 10 }}
                            locale={{
                                emptyText: t("No students in this class yet."),
                            }}
                            columns={[
                                { title: t("ID"), dataIndex: "student_id" },
                                {
                                    title: t("Name"),
                                    dataIndex: "full_name",
                                    render: (v, r) => (
                                        <Flex align="center" gap={8}>
                                            <StudentAvatar
                                                student={r}
                                                size={28}
                                            />
                                            <Link href={`/students/${r.id}`}>
                                                {v}
                                            </Link>
                                        </Flex>
                                    ),
                                },
                                {
                                    title: t("Gender"),
                                    dataIndex: "gender",
                                    render: (v) => <StatusTag value={v} />,
                                },
                                showEnroll && {
                                    title: "",
                                    render: (_, r) => (
                                        <Popconfirm
                                            title={t("Remove from this class?")}
                                            onConfirm={() =>
                                                router.delete(
                                                    `${base}/students/${r.id}`,
                                                )
                                            }
                                        >
                                            <Button size="small">
                                                {t("Remove")}
                                            </Button>
                                        </Popconfirm>
                                    ),
                                },
                            ].filter(Boolean)}
                        />
                    </Card>
                </Col>
                <Col xs={24} lg={10}>
                    <Card title={t("Teachers and subjects")}>
                        {isAdmin && (
                            <Flex gap={8} wrap style={{ marginBottom: 12 }}>
                                <Select
                                    style={{ minWidth: 140, flex: 1 }}
                                    placeholder={t("Teacher")}
                                    value={teacher}
                                    onChange={setTeacher}
                                    options={teachers.map((t) => ({
                                        value: t.id,
                                        label: t.name,
                                    }))}
                                />
                                <Select
                                    style={{ minWidth: 140, flex: 1 }}
                                    placeholder={t("Subject")}
                                    value={subject}
                                    onChange={setSubject}
                                    options={subjects.map((s) => ({
                                        value: s.id,
                                        label: s.name,
                                    }))}
                                />
                                <Button
                                    type="primary"
                                    disabled={!teacher || !subject}
                                    onClick={() =>
                                        router.post(`${base}/teachers`, {
                                            teacher_id: teacher,
                                            subject_id: subject,
                                        })
                                    }
                                >
                                    {t("Assign")}
                                </Button>
                            </Flex>
                        )}
                        <Table
                            rowKey="id"
                            size="small"
                            dataSource={assignments}
                            pagination={false}
                            locale={{
                                emptyText: t("No teacher assigned yet."),
                            }}
                            columns={[
                                { title: t("Teacher"), dataIndex: "teacher" },
                                { title: t("Subject"), dataIndex: "subject" },
                                isAdmin && {
                                    title: "",
                                    render: (_, r) => (
                                        <Popconfirm
                                            title={t("Remove assignment?")}
                                            onConfirm={() =>
                                                router.delete(
                                                    `${base}/teachers/${r.id}`,
                                                )
                                            }
                                        >
                                            <Button size="small">
                                                {t("Remove")}
                                            </Button>
                                        </Popconfirm>
                                    ),
                                },
                            ].filter(Boolean)}
                        />
                    </Card>
                </Col>
            </Row>
        </>
    );
}
