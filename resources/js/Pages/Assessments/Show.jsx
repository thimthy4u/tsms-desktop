import React, { useEffect, useMemo, useRef, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    App,
    Button,
    Card,
    Col,
    Drawer,
    Empty,
    Input,
    InputNumber,
    Popconfirm,
    Radio,
    Row,
    Select,
    Space,
    Statistic,
    Table,
    Tabs,
    Tag,
    Typography,
    Upload,
} from 'antd';
import {
    CheckCircleOutlined,
    CloseOutlined,
    CloudUploadOutlined,
    DeleteOutlined,
    FilePdfOutlined,
    PlusOutlined,
    ReloadOutlined,
} from '@ant-design/icons';
import PageHeader from '../../Components/Common/PageHeader';
import RichTextField from '../../Components/Common/RichTextField';
import { fmtDate } from '../../lib/forms';
import { t } from '../../lib/i18n';

const OPTION_LETTERS = ['A', 'B', 'C', 'D', 'E'];

const STATUS_TAGS = {
    pending: ['default', 'Not scanned'],
    processed: ['green', 'Processed'],
    needs_review: ['orange', 'Needs review'],
    reviewed: ['blue', 'Reviewed'],
};

function StatusTag({ status }) {
    const [color, label] = STATUS_TAGS[status] ?? ['default', status];
    return <Tag color={color}>{t(label)}</Tag>;
}

const defaultRows = () =>
    Array.from({ length: 10 }, () => ({ question_text: '', correct_option: null, points: 1 }));

const rowsFromQuestions = (questions) =>
    questions?.length
        ? questions.map((q) => ({
              question_text: q.question_text ?? '',
              correct_option: q.correct_option ?? null,
              points: q.points ?? 1,
          }))
        : defaultRows();

const isFilledRow = (row) => Boolean((row.question_text ?? '').trim()) || Boolean(row.correct_option);

export default function Show({ assessment, students, stats, omr }) {
    const max = assessment.max_score;

    return (
        <>
            <Head title={assessment.title} />
            <PageHeader
                title={assessment.title}
                subtitle={`${assessment.class.name} · ${assessment.subject.name} · ${fmtDate(assessment.assessment_date)} · ${t('out of')} ${max}`}
                extra={<Link href="/assessments">{t('Back to assessments')}</Link>}
            />
            <Row gutter={16} style={{ marginBottom: 16 }}>
                <Col xs={12} md={6}>
                    <Card><Statistic title={t('Scored')} value={`${stats.count} / ${students.length}`} /></Card>
                </Col>
                <Col xs={12} md={6}>
                    <Card><Statistic title={t('Average')} value={stats.average ?? '—'} /></Card>
                </Col>
                <Col xs={12} md={6}>
                    <Card><Statistic title={t('Highest')} value={stats.highest ?? '—'} /></Card>
                </Col>
                <Col xs={12} md={6}>
                    <Card><Statistic title={t('Lowest')} value={stats.lowest ?? '—'} /></Card>
                </Col>
            </Row>
            <Tabs
                defaultActiveKey="scores"
                items={[
                    {
                        key: 'scores',
                        label: t('Scores'),
                        children: <ScoresTab assessment={assessment} students={students} max={max} />,
                    },
                    {
                        key: 'questions',
                        label: t('Questions & key'),
                        children: <QuestionsTab assessment={assessment} omr={omr} />,
                    },
                    {
                        key: 'omr',
                        label: t('OMR sheets'),
                        children: <OmrTab assessment={assessment} omr={omr} students={students} />,
                    },
                ]}
            />
        </>
    );
}

function ScoresTab({ assessment, students, max }) {
    const [rows, setRows] = useState(students);
    const [saving, setSaving] = useState(false);
    useEffect(() => setRows(students), [students]);
    const set = (id, patch) => setRows(rows.map((r) => (r.id === id ? { ...r, ...patch } : r)));

    return (
        <Card title={t('Scores and feedback')}>
            <Table
                rowKey="id"
                dataSource={rows}
                pagination={false}
                scroll={{ x: 640 }}
                locale={{ emptyText: t('No students in this class.') }}
                columns={[
                    { title: t('ID'), dataIndex: 'student_id', width: 130 },
                    { title: 'Student', dataIndex: 'full_name' },
                    {
                        title: `${t('Score')} (${t('max')} ${max})`,
                        width: 150,
                        render: (_, r) => (
                            <InputNumber
                                min={0}
                                max={max}
                                value={r.score}
                                onChange={(v) => set(r.id, { score: v })}
                                style={{ width: '100%' }}
                            />
                        ),
                    },
                    {
                        title: '%',
                        width: 70,
                        render: (_, r) => (r.score != null ? Math.round((r.score / max) * 100) : '—'),
                    },
                    {
                        title: t('Feedback'),
                        render: (_, r) => (
                            <Input value={r.feedback} onChange={(e) => set(r.id, { feedback: e.target.value })} />
                        ),
                    },
                ]}
            />
            <Button
                type="primary"
                style={{ marginTop: 16 }}
                loading={saving}
                onClick={() => {
                    setSaving(true);
                    router.post(
                        `/assessments/${assessment.id}/grades`,
                        { grades: rows.map((r) => ({ student_id: r.id, score: r.score, feedback: r.feedback })) },
                        { preserveScroll: true, onFinish: () => setSaving(false) },
                    );
                }}
            >
                {t('Save grades')}
            </Button>
        </Card>
    );
}

function QuestionsTab({ assessment, omr }) {
    const { message } = App.useApp();
    const [rows, setRows] = useState(() => rowsFromQuestions(omr.questions));
    const [optionCount, setOptionCount] = useState(omr.option_count ?? 4);
    const [duration, setDuration] = useState(omr.duration_minutes ?? null);
    const [instructions, setInstructions] = useState(omr.instructions ?? '');
    const [keyInput, setKeyInput] = useState('');
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        setRows(rowsFromQuestions(omr.questions));
        setOptionCount(omr.option_count ?? 4);
        setDuration(omr.duration_minutes ?? null);
        setInstructions(omr.instructions ?? '');
    }, [omr.questions, omr.option_count, omr.duration_minutes, omr.instructions]);

    const letters = OPTION_LETTERS.slice(0, optionCount);
    const setRow = (index, patch) =>
        setRows((current) => current.map((row, i) => (i === index ? { ...row, ...patch } : row)));
    const addRows = (count) =>
        setRows((current) => [
            ...current,
            ...Array.from({ length: count }, () => ({ question_text: '', correct_option: null, points: 1 })),
        ]);
    const removeRow = (index) => setRows((current) => current.filter((_, i) => i !== index));

    const changeOptionCount = (value) => {
        setOptionCount(value);
        const allowed = OPTION_LETTERS.slice(0, value);
        setRows((current) =>
            current.map((row) =>
                row.correct_option && !allowed.includes(row.correct_option) ? { ...row, correct_option: null } : row,
            ),
        );
    };

    const applyKey = () => {
        const typed = (keyInput.toUpperCase().match(/[A-E]/g) ?? []).filter((letter) => letters.includes(letter));

        if (typed.length === 0) {
            return;
        }

        if (typed.length > omr.max_questions) {
            message.error(t('OMR sheets support at most 100 questions.'));
            return;
        }

        setRows((current) => {
            const next = current.slice();
            while (next.length < typed.length) {
                next.push({ question_text: '', correct_option: null, points: 1 });
            }
            typed.forEach((letter, index) => {
                next[index] = { ...next[index], correct_option: letter };
            });
            return next;
        });
        setKeyInput('');
    };

    const save = () => {
        setSaving(true);
        router.put(
            `/assessments/${assessment.id}/questions`,
            {
                option_count: optionCount,
                duration_minutes: duration ?? null,
                instructions: instructions || '',
                questions: rows.map((row) => ({
                    question_text: (row.question_text ?? '').trim() || null,
                    correct_option: row.correct_option ?? null,
                    points: row.points ?? 1,
                })),
            },
            {
                preserveScroll: true,
                onError: (errors) => message.error(Object.values(errors)[0] || t('Could not save questions.')),
                onFinish: () => setSaving(false),
            },
        );
    };

    const filled = rows.filter(isFilledRow);
    const totalPoints = Math.round(filled.reduce((sum, row) => sum + (Number(row.points) || 0), 0) * 100) / 100;

    return (
        <Card
            title={t('Questions & answer key')}
            extra={
                <Button type="primary" loading={saving} onClick={save}>
                    {t('Save questions & key')}
                </Button>
            }
        >
            <Row gutter={[16, 12]} style={{ marginBottom: 16 }}>
                <Col xs={12} md={5}>
                    <Typography.Text type="secondary">{t('Options per question')}</Typography.Text>
                    <Select
                        style={{ width: '100%' }}
                        value={optionCount}
                        onChange={changeOptionCount}
                        options={[2, 3, 4, 5].map((n) => ({
                            value: n,
                            label: OPTION_LETTERS.slice(0, n).join(' '),
                        }))}
                    />
                </Col>
                <Col xs={12} md={5}>
                    <Typography.Text type="secondary">{t('Duration (minutes)')}</Typography.Text>
                    <InputNumber
                        style={{ width: '100%' }}
                        min={1}
                        max={600}
                        value={duration}
                        onChange={(value) => setDuration(value ?? null)}
                        placeholder="60"
                    />
                </Col>
                <Col xs={24} md={14}>
                    <Typography.Text type="secondary">{t('Instructions printed on the sheet')}</Typography.Text>
                    <Input
                        value={instructions}
                        maxLength={300}
                        onChange={(e) => setInstructions(e.target.value)}
                        placeholder={t('Fill one bubble per question with a dark pencil or blue pen.')}
                    />
                </Col>
            </Row>
            <Row gutter={[12, 12]} style={{ marginBottom: 12 }} align="middle">
                <Col flex="1 1 320px">
                    <Input
                        value={keyInput}
                        onChange={(e) => setKeyInput(e.target.value)}
                        onPressEnter={applyKey}
                        placeholder={t('Quick key: type the answers in order, e.g. ABCDABCD...')}
                        suffix={
                            <Button size="small" type="link" onClick={applyKey} style={{ padding: 0 }}>
                                {t('Apply key')}
                            </Button>
                        }
                    />
                </Col>
                <Col>
                    <Button icon={<PlusOutlined />} onClick={() => addRows(5)} disabled={rows.length >= omr.max_questions}>
                        {t('Add 5 questions')}
                    </Button>
                </Col>
            </Row>
            <Table
                rowKey={(_, index) => index}
                dataSource={rows}
                pagination={false}
                size="small"
                scroll={{ x: 640 }}
                locale={{ emptyText: t('No questions yet.') }}
                columns={[
                    { title: '#', width: 50, render: (_, __, index) => index + 1 },
                    {
                        title: t('Question (optional)'),
                        render: (_, row, index) => (
                            <RichTextField
                                minHeight={36}
                                value={row.question_text}
                                onChange={(html) => setRow(index, { question_text: html })}
                            />
                        ),
                    },
                    {
                        title: t('Answer key'),
                        width: 210,
                        render: (_, row, index) => (
                            <Radio.Group
                                size="small"
                                optionType="button"
                                buttonStyle="solid"
                                value={row.correct_option}
                                options={letters.map((letter) => ({ label: letter, value: letter }))}
                                onChange={(e) => setRow(index, { correct_option: e.target.value })}
                            />
                        ),
                    },
                    {
                        title: t('Points'),
                        width: 100,
                        render: (_, row, index) => (
                            <InputNumber
                                size="small"
                                min={0.25}
                                max={100}
                                step={0.5}
                                value={row.points}
                                onChange={(value) => setRow(index, { points: value ?? 1 })}
                                style={{ width: '100%' }}
                            />
                        ),
                    },
                    {
                        title: '',
                        width: 48,
                        render: (_, __, index) => (
                            <Button
                                type="text"
                                danger
                                size="small"
                                icon={<DeleteOutlined />}
                                onClick={() => removeRow(index)}
                            />
                        ),
                    },
                ]}
            />
            <Typography.Text type="secondary" style={{ display: 'block', marginTop: 12 }}>
                {`${filled.length} ${t('questions')} · ${totalPoints} ${t('points')} · ${t('max questions')}: ${omr.max_questions}`}
            </Typography.Text>
        </Card>
    );
}

function OmrTab({ assessment, omr, students }) {
    const { message } = App.useApp();
    const [busy, setBusy] = useState(null);
    const [reviewId, setReviewId] = useState(null);
    const [uploading, setUploading] = useState(false);
    const [progress, setProgress] = useState({ done: 0, total: 0 });
    const queue = useRef([]);
    const processing = useRef(false);

    const reviewSheet = omr.sheets.find((sheet) => sheet.id === reviewId) ?? null;

    const runQueue = () => {
        if (processing.current) {
            return;
        }

        const next = queue.current.shift();

        if (!next) {
            setUploading(false);
            return;
        }

        processing.current = true;
        setUploading(true);

        router.post(
            `/assessments/${assessment.id}/omr/scans`,
            { file: next },
            {
                forceFormData: true,
                preserveScroll: true,
                preserveState: true,
                onError: (errors) => message.error(errors?.file || t('Upload failed.')),
                onFinish: () => {
                    processing.current = false;
                    setProgress((current) => ({ ...current, done: current.done + 1 }));
                    runQueue();
                },
            },
        );
    };

    const beforeUpload = (file) => {
        if (!processing.current && queue.current.length === 0) {
            setProgress({ done: 0, total: 0 });
        }

        queue.current.push(file);
        setProgress((current) => ({ ...current, total: current.total + 1 }));
        runQueue();

        return false;
    };

    const generate = () => {
        setBusy('generate');
        router.post(`/assessments/${assessment.id}/omr/generate`, {}, {
            preserveScroll: true,
            onFinish: () => setBusy(null),
        });
    };

    const applyGrades = () => {
        setBusy('apply');
        router.post(`/assessments/${assessment.id}/omr/apply`, {}, {
            preserveScroll: true,
            onFinish: () => setBusy(null),
        });
    };

    if (omr.questions.length === 0) {
        return (
            <Card>
                <Empty description={t('Add questions and the answer key first.')} />
            </Card>
        );
    }

    const columns = [
        { title: t('Code'), dataIndex: 'sheet_code', width: 90, render: (value) => value ?? '—' },
        {
            title: t('Student'),
            render: (_, sheet) =>
                sheet.student ? (
                    <div>
                        <div>{sheet.student.full_name}</div>
                        <Typography.Text type="secondary">{sheet.student.student_id}</Typography.Text>
                    </div>
                ) : (
                    <Tag color="red">{t('Unmatched')}</Tag>
                ),
        },
        {
            title: t('Status'),
            dataIndex: 'status',
            width: 140,
            render: (status) => <StatusTag status={status} />,
        },
        {
            title: t('Score'),
            width: 110,
            render: (_, sheet) => (sheet.score != null ? `${sheet.score} / ${omr.total_points}` : '—'),
        },
        {
            title: t('Confidence'),
            width: 110,
            render: (_, sheet) => (sheet.confidence != null ? `${Math.round(sheet.confidence * 100)}%` : '—'),
        },
        {
            title: '',
            width: 100,
            render: (_, sheet) => (
                <Button
                    size="small"
                    disabled={!sheet.has_image}
                    onClick={() => setReviewId(sheet.id)}
                >
                    {t('Review')}
                </Button>
            ),
        },
    ];

    return (
        <Card
            title={t('OMR answer sheets')}
            extra={
                <Space wrap size={8}>
                    <Button icon={<ReloadOutlined />} loading={busy === 'generate'} onClick={generate}>
                        {t('Generate sheets')}
                    </Button>
                    <Button icon={<FilePdfOutlined />} onClick={() => window.open(omr.pdf_url, '_blank')}>
                        {t('Print sheets (PDF)')}
                    </Button>
                    <Upload
                        multiple
                        accept=".jpg,.jpeg,.png,.webp"
                        showUploadList={false}
                        beforeUpload={beforeUpload}
                    >
                        <Button icon={<CloudUploadOutlined />} loading={uploading}>
                            {uploading
                                ? `${t('Processing scans')} ${progress.done}/${progress.total}`
                                : t('Upload scans')}
                        </Button>
                    </Upload>
                    <Button type="primary" icon={<CheckCircleOutlined />} loading={busy === 'apply'} onClick={applyGrades}>
                        {t('Apply to grades')}
                    </Button>
                </Space>
            }
        >
            <Typography.Paragraph type="secondary">
                {t('Upload JPG, PNG or WebP photos or scans. Each student has a personal code so sheets are matched automatically.')}
            </Typography.Paragraph>
            {omr.sheets.length === 0 ? (
                <Empty description={t('No sheets yet. Generate personalized sheets for this class.')} />
            ) : (
                <Table
                    rowKey="id"
                    dataSource={omr.sheets}
                    columns={columns}
                    pagination={false}
                    scroll={{ x: 720 }}
                    locale={{ emptyText: t('No sheets yet. Generate personalized sheets for this class.') }}
                />
            )}
            <ReviewDrawer
                omr={omr}
                students={students}
                sheet={reviewSheet}
                onClose={() => setReviewId(null)}
            />
        </Card>
    );
}

function ReviewDrawer({ omr, students, sheet, onClose }) {
    const { message } = App.useApp();
    const [studentId, setStudentId] = useState(null);
    const [answers, setAnswers] = useState({});
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        if (sheet) {
            setStudentId(sheet.student?.id ?? null);
            setAnswers({ ...(sheet.answers ?? {}) });
        }
    }, [sheet]);

    const score = useMemo(
        () =>
            omr.questions.reduce(
                (sum, question) =>
                    question.correct_option && answers[question.number] === question.correct_option
                        ? sum + Number(question.points)
                        : sum,
                0,
            ),
        [omr.questions, answers],
    );

    const setAnswer = (number, letter) =>
        setAnswers((current) => ({ ...current, [number]: letter }));

    const save = () => {
        setSaving(true);
        router.put(
            `/omr-sheets/${sheet.id}`,
            { student_id: studentId ?? null, answers },
            {
                preserveScroll: true,
                onSuccess: () => onClose(),
                onError: (errors) => message.error(Object.values(errors)[0] || t('Could not save review.')),
                onFinish: () => setSaving(false),
            },
        );
    };

    const remove = () => {
        router.delete(`/omr-sheets/${sheet.id}`, {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    const letters = OPTION_LETTERS.slice(0, omr.option_count);

    return (
        <Drawer
            open={Boolean(sheet)}
            onClose={onClose}
            width={760}
            title={sheet ? `${t('Review sheet')} ${sheet.sheet_code ?? ''}`.trim() : t('Review sheet')}
            extra={
                sheet && (
                    <Space>
                        <Popconfirm
                            title={t('Delete this sheet and its scan?')}
                            okText={t('Delete')}
                            okButtonProps={{ danger: true }}
                            onConfirm={remove}
                        >
                            <Button danger icon={<DeleteOutlined />}>
                                {t('Delete')}
                            </Button>
                        </Popconfirm>
                        <Button type="primary" loading={saving} onClick={save}>
                            {t('Save review')}
                        </Button>
                    </Space>
                )
            }
        >
            {sheet && (
                <Space direction="vertical" size="middle" style={{ width: '100%' }}>
                    <Space wrap>
                        <StatusTag status={sheet.status} />
                        {Object.keys(sheet.flags ?? {}).length > 0 && (
                            <Tag color="warning">{`${Object.keys(sheet.flags).length} ${t('flagged questions')}`}</Tag>
                        )}
                        {sheet.confidence != null && (
                            <Typography.Text type="secondary">
                                {`${t('Confidence')}: ${Math.round(sheet.confidence * 100)}%`}
                            </Typography.Text>
                        )}
                    </Space>

                    <div>
                        <Typography.Text type="secondary">{t('Student')}</Typography.Text>
                        <Select
                            allowClear
                            showSearch
                            optionFilterProp="label"
                            style={{ width: '100%' }}
                            placeholder={t('Choose student')}
                            value={studentId}
                            onChange={(value) => setStudentId(value ?? null)}
                            options={students.map((student) => ({
                                value: student.id,
                                label: `${student.full_name} (${student.student_id})`,
                            }))}
                        />
                    </div>

                    <Row gutter={16} align="middle">
                        <Col>
                            <Statistic title={t('Score')} value={score} suffix={`/ ${omr.total_points}`} />
                        </Col>
                        <Col flex="auto">
                            <Typography.Text type="secondary">
                                {t('Green = correct answer, red = wrong answer, compared to the answer key.')}
                            </Typography.Text>
                        </Col>
                    </Row>

                    {sheet.has_image && (
                        <div style={{ background: '#f5f5f5', borderRadius: 8, padding: 8, textAlign: 'center' }}>
                            <img
                                src={`/omr-sheets/${sheet.id}/image`}
                                alt={`Scan ${sheet.sheet_code ?? ''}`}
                                style={{ maxWidth: '100%', maxHeight: 520, objectFit: 'contain' }}
                            />
                        </div>
                    )}

                    <div>
                        <Typography.Text strong>{t('Answers')}</Typography.Text>
                        <div
                            style={{
                                display: 'grid',
                                gridTemplateColumns: 'repeat(auto-fill, minmax(200px, 1fr))',
                                gap: 6,
                                marginTop: 8,
                            }}
                        >
                            {omr.questions.map((question) => {
                                const value = answers[question.number] ?? null;
                                const isCorrect =
                                    value != null && question.correct_option && value === question.correct_option;
                                const isWrong =
                                    value != null && question.correct_option && value !== question.correct_option;
                                const flag = sheet.flags?.[question.number];
                                const border = isCorrect ? '#b7eb8f' : isWrong ? '#ffa39e' : '#f0f0f0';
                                const background = isCorrect ? '#f6ffed' : isWrong ? '#fff1f0' : '#fff';

                                return (
                                    <div
                                        key={question.number}
                                        title={flag ? `${t('Flagged')}: ${flag}` : undefined}
                                        style={{
                                            display: 'flex',
                                            alignItems: 'center',
                                            gap: 6,
                                            padding: '2px 6px',
                                            borderRadius: 6,
                                            border: `1px solid ${border}`,
                                            background,
                                        }}
                                    >
                                        <span
                                            style={{
                                                minWidth: 26,
                                                textAlign: 'right',
                                                color: flag ? '#d46b08' : '#555',
                                                fontWeight: flag ? 700 : 400,
                                            }}
                                        >
                                            {question.number}
                                        </span>
                                        <Radio.Group
                                            size="small"
                                            optionType="button"
                                            buttonStyle="solid"
                                            value={value}
                                            options={letters.map((letter) => ({ label: letter, value: letter }))}
                                            onChange={(e) => setAnswer(question.number, e.target.value)}
                                        />
                                        <Button
                                            size="small"
                                            type="text"
                                            icon={<CloseOutlined />}
                                            onClick={() => setAnswer(question.number, null)}
                                        />
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                </Space>
            )}
        </Drawer>
    );
}
