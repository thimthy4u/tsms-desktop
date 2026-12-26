import React, { useMemo, useState } from 'react';
import { Head, Link } from '@inertiajs/react';

import {
    Button,
    Card,
    Checkbox,
    Col,
    DatePicker,
    Flex,
    Form,
    Input,
    InputNumber,
    Row,
    Select,
    Space,
    Typography,
    Divider,
} from 'antd';

import {
    ArrowDownOutlined,
    ArrowUpOutlined,
    DeleteOutlined,
    PlusOutlined,
    SaveOutlined,
    ArrowLeftOutlined,
} from '@ant-design/icons';

import PageHeader from '../../Components/Common/PageHeader';

import RichTextField, {
    plainToHtml,
} from '../../Components/Common/RichTextField';

import SectionEditor from '../../Components/Common/SectionEditor';

import {
    dateOut,
    submit,
    toDay,
} from '../../lib/forms';

import { t } from '../../lib/i18n';

const MAX_STEPS = 20;

const DEFAULT_STEPS = [
    {
        heading: 'រដ្ឋបាលថ្នាក់រៀន',
        minutes: 2,
    },
    {
        heading: 'រំលឹកមេរៀនចាស់',
        minutes: 3,
    },
    {
        heading: 'ផ្តើមមេរៀនថ្មី',
        minutes: 10,
    },
    {
        heading: 'ពង្រឹងពុទ្ធិ',
        minutes: 25,
        highlight: true,
    },
    {
        heading: 'បណ្តាំផ្ញើ និងកិច្ចការផ្ទះ',
        minutes: 3,
    },
];

const RICH_FIELDS = [
    'content_outline',
    'objective_knowledge',
    'objective_skills',
    'objective_attitude',
    'teaching_methods',
    'materials',
];

const STEP_RICH = [
    'teacher_activity',
    'content',
    'student_activity',
];

const khmerNumber = (number) =>
    String(number).replace(
        /\d/g,
        (digit) => '០១២៣៤៥៦៧៨៩'[Number(digit)]
    );

const Rich = ({
    name,
    label,
    rows = 3,
}) => (
    <Form.Item name={name} label={label}>
        <RichTextField minHeight={rows * 30} />
    </Form.Item>
);

const createStep = (step = {}) => ({
    heading: '',
    minutes: 5,
    highlight: false,
    teacher_activity: '',
    content: '',
    student_activity: '',
    content_sections: [],
    ...step,
});

const upgrade = (plan) => ({
    ...plan,

    ...Object.fromEntries(
        RICH_FIELDS.map((key) => [
            key,
            plainToHtml(plan[key] ?? ''),
        ])
    ),

    steps: (plan.steps || []).map((step) => ({
        ...createStep(step),

        ...Object.fromEntries(
            STEP_RICH.map((key) => [
                key,
                plainToHtml(step[key] ?? ''),
            ])
        ),

        highlight: !!step.highlight,

        content_sections: (
            step.content_sections || []
        ).map((section) => ({
            title: section.title ?? '',
            content: plainToHtml(
                section.content ?? ''
            ),
        })),
    })),
});

export default function LessonPlanForm({
    plan,
    classes = [],
    subjects = [],
    pairs = [],
    schoolName,
}) {
    const [form] = Form.useForm();
    const [loading, setLoading] = useState(false);

    const classId = Form.useWatch('class_id', form);

    const presentationMinutes =
        Form.useWatch('presentation_minutes', form) ?? 0;

    const practiceMinutes =
        Form.useWatch('practice_minutes', form) ?? 0;

    const steps =
        Form.useWatch('steps', form) ?? [];

    const duration =
        Number(presentationMinutes) +
        Number(practiceMinutes);

    const totalStepMinutes = steps.reduce(
        (total, step) =>
            total + Number(step?.minutes ?? 0),
        0
    );

    const subjectOptions = useMemo(() => {
        const ids = new Set(
            pairs
                .filter(
                    (pair) =>
                        String(pair.class_id) === String(classId)
                )
                .map(
                    (pair) => String(pair.subject_id)
                )
        );

        return subjects
            .filter(
                (subject) => ids.has(String(subject.id))
            )
            .map((subject) => ({
                value: subject.id,
                label: subject.name,
            }));
    }, [classId, pairs, subjects]);

    const initial = useMemo(() => {
        if (plan) {
            return {
                ...upgrade(plan),
                lesson_date: toDay(plan.lesson_date),
            };
        }

        return {
            school_name: schoolName,
            lesson_date: toDay(new Date()),
            presentation_minutes: 20,
            practice_minutes: 25,

            steps: DEFAULT_STEPS.map(
                (step) => createStep(step)
            ),
        };
    }, [plan, schoolName]);

    const save = (values) => {
        const payload = {
            ...values,

            lesson_date: dateOut(values.lesson_date),

            steps: (values.steps || []).map((step) => ({
                heading: step.heading ?? '',
                minutes: Number(step.minutes ?? 0),
                highlight: !!step.highlight,

                teacher_activity:
                    step.teacher_activity ?? '',

                content:
                    step.content ?? '',

                student_activity:
                    step.student_activity ?? '',

                content_sections: (
                    step.content_sections || []
                ).map((section) => ({
                    title: section.title.trim(),
                    content: section.content ?? '',
                })),
            })),
        };

        submit(
            plan ? 'put' : 'post',

            plan
                ? `/lesson-plans/${plan.id}`
                : '/lesson-plans',

            payload,

            form,

            { setLoading }
        );
    };

    const title = plan
        ? t('Edit lesson plan')
        : t('New lesson plan');

    return (
        <>
            <Head title={title} />

            <PageHeader
                title={title}
                extra={
                    <Link href="/lesson-plans">
                        <Button icon={<ArrowLeftOutlined />}>
                            {t('Back to lesson plans')}
                        </Button>
                    </Link>
                }
            />

            <Form
                form={form}
                layout="vertical"
                initialValues={initial}
                onFinish={save}
                scrollToFirstError
            >
                {/* General information */}

                <Card
                    title={t('General information')}
                    style={{ marginBottom: 20 }}
                >
                    <Row gutter={[16, 8]}>
                        <Col xs={24} md={8}>
                            <Form.Item
                                name="school_name"
                                label={t('School name')}
                                rules={[{ required: true }]}
                            >
                                <Input />
                            </Form.Item>
                        </Col>

                        <Col xs={24} md={8}>
                            <Form.Item
                                name="class_id"
                                label={t('Class')}
                                rules={[{ required: true }]}
                            >
                                <Select
                                    showSearch
                                    optionFilterProp="label"
                                    options={classes.map((item) => ({
                                        value: item.id,
                                        label: item.name,
                                    }))}
                                    onChange={() =>
                                        form.setFieldValue(
                                            'subject_id',
                                            undefined
                                        )
                                    }
                                />
                            </Form.Item>
                        </Col>

                        <Col xs={24} md={8}>
                            <Form.Item
                                name="subject_id"
                                label={t('Subject')}
                                rules={[{ required: true }]}
                            >
                                <Select
                                    showSearch
                                    optionFilterProp="label"
                                    options={subjectOptions}
                                    disabled={!classId}
                                />
                            </Form.Item>
                        </Col>

                        <Col xs={24} md={8}>
                            <Form.Item
                                name="lesson_date"
                                label={t('Date')}
                                rules={[{ required: true }]}
                            >
                                <DatePicker
                                    format="DD/MM/YYYY"
                                    style={{ width: '100%' }}
                                />
                            </Form.Item>
                        </Col>

                        <Col xs={12} md={8}>
                            <Form.Item
                                name="presentation_minutes"
                                label={t(
                                    'Presentation time (minutes)'
                                )}
                                rules={[{ required: true }]}
                            >
                                <InputNumber
                                    min={0}
                                    max={480}
                                    precision={0}
                                    style={{ width: '100%' }}
                                />
                            </Form.Item>
                        </Col>

                        <Col xs={12} md={8}>
                            <Form.Item
                                name="practice_minutes"
                                label={t(
                                    'Practice time (minutes)'
                                )}
                                rules={[{ required: true }]}
                            >
                                <InputNumber
                                    min={0}
                                    max={480}
                                    precision={0}
                                    style={{ width: '100%' }}
                                />
                            </Form.Item>
                        </Col>
                    </Row>

                    <Typography.Text strong>
                        រយៈពេលសរុប៖ {khmerNumber(duration)} នាទី
                    </Typography.Text>
                </Card>

                {/* 1. Lesson title */}

                <Card
                    title={t('1. Lesson title')}
                    style={{ marginBottom: 20 }}
                >
                    <Form.Item
                        name="chapter_title"
                        label={t('Chapter')}
                    >
                        <Input />
                    </Form.Item>

                    <Form.Item
                        name="title"
                        label={t('Lesson title')}
                        rules={[{ required: true }]}
                    >
                        <Input />
                    </Form.Item>

                    <Rich
                        name="content_outline"
                        label={t('Lesson content (one item per line)')}
                        rows={4}
                    />
                </Card>

                {/* 2. Objectives */}

                <Card
                    title={t('2. Objectives')}
                    style={{ marginBottom: 20 }}
                >
                    <Rich
                        name="objective_knowledge"
                        label={t('Knowledge')}
                        rows={3}
                    />

                    <Rich
                        name="objective_skills"
                        label={t('Skills')}
                        rows={3}
                    />

                    <Rich
                        name="objective_attitude"
                        label={t('Attitude')}
                        rows={3}
                    />
                </Card>

                {/* 3. Teaching methods */}

                <Card
                    title={t('3. Teaching methods')}
                    style={{ marginBottom: 20 }}
                >
                    <Rich
                        name="teaching_methods"
                        label={t('One method per line')}
                        rows={3}
                    />
                </Card>

                {/* 4. Materials */}

                <Card
                    title={t('4. Materials (one per line)')}
                    style={{ marginBottom: 20 }}
                >
                    <Rich
                        name="materials"
                        label={t('Teaching materials')}
                        rows={4}
                    />
                </Card>

                {/* 5. Lesson procedure */}

                <Card
                    title={t('5. Lesson procedure')}
                    style={{ marginBottom: 20 }}
                    extra={
                        <Typography.Text
                            type={
                                totalStepMinutes === duration
                                    ? 'success'
                                    : 'warning'
                            }
                        >
                            {khmerNumber(totalStepMinutes)}
                            {' / '}
                            {khmerNumber(duration)} នាទី
                        </Typography.Text>
                    }
                >
                    <Form.List name="steps">
                        {(fields, { add, remove, move }) => (
                            <>
                                {fields.map((field, index) => (
                                    <Card
                                        key={field.key}
                                        type="inner"
                                        style={{ marginBottom: 20 }}
                                        title={`ជំហានទី${khmerNumber(index + 1)}`}
                                        extra={
                                            <Space size={4}>
                                                <Button
                                                    size="small"
                                                    htmlType="button"
                                                    icon={<ArrowUpOutlined />}
                                                    disabled={index === 0}
                                                    onClick={() =>
                                                        move(
                                                            index,
                                                            index - 1
                                                        )
                                                    }
                                                />

                                                <Button
                                                    size="small"
                                                    htmlType="button"
                                                    icon={<ArrowDownOutlined />}
                                                    disabled={
                                                        index ===
                                                        fields.length - 1
                                                    }
                                                    onClick={() =>
                                                        move(
                                                            index,
                                                            index + 1
                                                        )
                                                    }
                                                />

                                                <Button
                                                    size="small"
                                                    htmlType="button"
                                                    danger
                                                    icon={<DeleteOutlined />}
                                                    onClick={() =>
                                                        remove(field.name)
                                                    }
                                                />
                                            </Space>
                                        }
                                    >
                                        <Row gutter={[16, 8]}>
                                            <Col xs={24} md={14}>
                                                <Form.Item
                                                    name={[
                                                        field.name,
                                                        'heading',
                                                    ]}
                                                    label={t('Step title')}
                                                >
                                                    <Input />
                                                </Form.Item>
                                            </Col>

                                            <Col xs={12} md={5}>
                                                <Form.Item
                                                    name={[
                                                        field.name,
                                                        'minutes',
                                                    ]}
                                                    label={t('Minutes')}
                                                >
                                                    <InputNumber
                                                        min={0}
                                                        max={480}
                                                        precision={0}
                                                        style={{
                                                            width: '100%',
                                                        }}
                                                    />
                                                </Form.Item>
                                            </Col>

                                            <Col xs={12} md={5}>
                                                <Form.Item
                                                    name={[
                                                        field.name,
                                                        'highlight',
                                                    ]}
                                                    valuePropName="checked"
                                                    label=" "
                                                >
                                                    <Checkbox>
                                                        {t('Highlight this step')}
                                                    </Checkbox>
                                                </Form.Item>
                                            </Col>
                                        </Row>

                                        <Divider />

                                        {/* Teacher activity */}

                                        <Rich
                                            name={[
                                                field.name,
                                                'teacher_activity',
                                            ]}
                                            label={t('Teacher activity')}
                                            rows={5}
                                        />

                                        <Divider />

                                        {/* Existing/general lesson content */}

                                        <Rich
                                            name={[
                                                field.name,
                                                'content',
                                            ]}
                                            label="ខ្លឹមសារទូទៅ"
                                            rows={5}
                                        />

                                        {/* Dynamic lesson sections */}

                                        <SectionEditor
                                            name={[
                                                field.name,
                                                'content_sections',
                                            ]}
                                            label="ផ្នែកនៃខ្លឹមសារមេរៀន"
                                        />

                                        <Divider />

                                        {/* Student activity */}

                                        <Rich
                                            name={[
                                                field.name,
                                                'student_activity',
                                            ]}
                                            label={t('Student activity')}
                                            rows={5}
                                        />
                                    </Card>
                                ))}

                                <Button
                                    type="dashed"
                                    htmlType="button"
                                    block
                                    icon={<PlusOutlined />}
                                    disabled={
                                        fields.length >= MAX_STEPS
                                    }
                                    onClick={() =>
                                        add(createStep())
                                    }
                                >
                                    {t('Add step')}
                                </Button>
                            </>
                        )}
                    </Form.List>
                </Card>

                {/* Actions */}

                <Card>
                    <Flex gap={12} justify="end" wrap>
                        <Link href="/lesson-plans">
                            <Button>
                                {t('Cancel')}
                            </Button>
                        </Link>

                        <Button
                            type="primary"
                            htmlType="submit"
                            loading={loading}
                            icon={<SaveOutlined />}
                        >
                            {t('Save lesson plan')}
                        </Button>
                    </Flex>
                </Card>
            </Form>
        </>
    );
}
