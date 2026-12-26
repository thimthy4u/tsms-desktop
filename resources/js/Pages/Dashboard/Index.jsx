import React from 'react';
import { Head, Link } from '@inertiajs/react';
import {
    Card,
    Col,
    List,
    Progress,
    Row,
    Statistic,
    Table,
    Typography,
} from 'antd';

import PageHeader from '../../Components/Common/PageHeader';
import StatusTag from '../../Components/Common/StatusTag';
import { fmtDate } from '../../lib/forms';
import { t } from '../../lib/i18n';

export default function Dashboard({
    totals = {},
    attendanceToday = {},
    upcomingPlans = [],
    activities = [],
    studentStats = {},
}) {
    const att = Object.values(attendanceToday).reduce(
        (total, value) => total + value,
        0
    );

    const gender = studentStats.gender || {};
    const perClass = studentStats.perClass || [];

    const totalStudents = totals.students || 1;

    const maxClass = Math.max(
        1,
        ...perClass.map(
            (studentClass) => studentClass.students_count || 0
        )
    );

    return (
        <>
            <Head title={t('Dashboard')} />

            <PageHeader
                title={t('Dashboard')}
                subtitle={`${t('Today is')} ${fmtDate(new Date())}`}
            />

            <Row gutter={[16, 16]}>
                {totals.teachers !== null &&
                    totals.teachers !== undefined && (
                        <Col xs={12} md={6}>
                            <Card>
                                <Statistic
                                    title={t('Teachers')}
                                    value={totals.teachers || 0}
                                />
                            </Card>
                        </Col>
                    )}

                <Col xs={12} md={6}>
                    <Card>
                        <Statistic
                            title={t('Students')}
                            value={totals.students || 0}
                        />
                    </Card>
                </Col>

                <Col xs={12} md={6}>
                    <Card>
                        <Statistic
                            title={t('Classes')}
                            value={totals.classes || 0}
                        />
                    </Card>
                </Col>

                <Col xs={12} md={6}>
                    <Card>
                        <Statistic
                            title={t('Attendance records today')}
                            value={att}
                        />
                    </Card>
                </Col>

                {/* Today's attendance */}
                <Col xs={24} lg={12}>
                    <Card title={t("Today's attendance")}>
                        {att === 0 ? (
                            <Typography.Text type="secondary">
                                {t('No attendance recorded yet today.')}{' '}
                                <Link href="/attendance">
                                    {t('Record attendance')}
                                </Link>
                            </Typography.Text>
                        ) : (
                            Object.entries(attendanceToday).map(
                                ([status, count]) => (
                                    <div
                                        key={status}
                                        style={{ marginBottom: 8 }}
                                    >
                                        <StatusTag value={status} /> {count}

                                        <Progress
                                            percent={Math.round(
                                                (count / att) * 100
                                            )}
                                            size="small"
                                        />
                                    </div>
                                )
                            )
                        )}
                    </Card>
                </Col>

                {/* Upcoming lesson plans */}
                <Col xs={24} lg={12}>
                    <Card
                        title={t('Upcoming lesson plans')}
                        extra={
                            <Link href="/lesson-plans/create">
                                {t('New plan')}
                            </Link>
                        }
                    >
                        <List
                            dataSource={upcomingPlans}
                            locale={{
                                emptyText: t(
                                    'No upcoming lesson plans'
                                ),
                            }}
                            renderItem={(plan) => (
                                <List.Item
                                    extra={fmtDate(plan.lesson_date)}
                                >
                                    <List.Item.Meta
                                        title={
                                            <Link
                                                href={`/lesson-plans/${plan.id}`}
                                            >
                                                {plan.title}
                                            </Link>
                                        }
                                        description={`${plan.class?.name || '—'} · ${
                                            plan.subject?.name || '—'
                                        }`}
                                    />
                                </List.Item>
                            )}
                        />
                    </Card>
                </Col>

                {/* Student statistics */}
                <Col xs={24} lg={12}>
                    <Card title={t('Student statistics')}>
                        <Typography.Text type="secondary">
                            {t('Gender')}
                        </Typography.Text>

                        <Progress
                            percent={Math.round(
                                ((gender.female || 0) /
                                    totalStudents) *
                                    100
                            )}
                            format={() =>
                                `${gender.female || 0} ${t('girls')} / ` +
                                `${gender.male || 0} ${t('boys')}`
                            }
                        />

                        <Typography.Text type="secondary">
                            {t('Students per class')}
                        </Typography.Text>

                        {perClass.map((studentClass) => (
                            <div key={studentClass.id}>
                                <Typography.Text>
                                    {studentClass.name}
                                </Typography.Text>

                                <Progress
                                    percent={Math.round(
                                        ((studentClass.students_count || 0) /
                                            maxClass) *
                                            100
                                    )}
                                    format={() =>
                                        studentClass.students_count || 0
                                    }
                                    size="small"
                                />
                            </div>
                        ))}
                    </Card>
                </Col>

                {/* Recent activities */}
                <Col xs={24} lg={12}>
                    <Card title={t('Recent activities')}>
                        <Table
                            size="small"
                            pagination={false}
                            rowKey={(row) =>
                                `${row.type}-${row.text}-${row.at}`
                            }
                            dataSource={activities}
                            locale={{
                                emptyText: t('Nothing yet'),
                            }}
                            columns={[
                                {
                                    title: t('Type'),
                                    dataIndex: 'type',
                                    width: 110,
                                },
                                {
                                    title: t('Details'),
                                    dataIndex: 'text',
                                },
                                {
                                    title: t('When'),
                                    dataIndex: 'at',
                                    width: 120,
                                },
                            ]}
                        />
                    </Card>
                </Col>
            </Row>
        </>
    );
}
