
import React from 'react';

import {
    Button,
    Card,
    Form,
    Input,
    Space,
    Empty,
    Typography,
} from 'antd';

import {
    PlusOutlined,
    DeleteOutlined,
    ArrowUpOutlined,
    ArrowDownOutlined,
} from '@ant-design/icons';

import RichTextField from './RichTextField';
import { t } from '../../lib/i18n';

const MAX_SECTIONS = 30;

const khmerNumber = (number) =>
    String(number).replace(
        /\d/g,
        (digit) => '០១២៣៤៥៦៧៨៩'[Number(digit)]
    );

export default function SectionEditor({
    name,
    label = 'ខ្លឹមសារមេរៀន',
}) {
    return (
        <Form.List name={name}>
            {(fields, { add, remove, move }) => (
                <div>
                    <Typography.Text strong>
                        {label}
                    </Typography.Text>

                    <div style={{ marginTop: 12 }}>
                        {!fields.length && (
                            <Empty
                                image={Empty.PRESENTED_IMAGE_SIMPLE}
                                description="មិនទាន់មានផ្នែកមេរៀន"
                            />
                        )}

                        {fields.map((field, index) => (
                            <Card
                                key={field.key}
                                type="inner"
                                size="small"
                                style={{ marginBottom: 16 }}
                                title={`ផ្នែកទី${khmerNumber(index + 1)}`}
                                extra={
                                    <Space size={4}>
                                        <Button
                                            size="small"
                                            htmlType="button"
                                            icon={<ArrowUpOutlined />}
                                            disabled={index === 0}
                                            title={t('Move up')}
                                            onClick={() =>
                                                move(index, index - 1)
                                            }
                                        />

                                        <Button
                                            size="small"
                                            htmlType="button"
                                            icon={<ArrowDownOutlined />}
                                            disabled={
                                                index === fields.length - 1
                                            }
                                            title={t('Move down')}
                                            onClick={() =>
                                                move(index, index + 1)
                                            }
                                        />

                                        <Button
                                            size="small"
                                            htmlType="button"
                                            danger
                                            icon={<DeleteOutlined />}
                                            title={t('Delete')}
                                            onClick={() =>
                                                remove(field.name)
                                            }
                                        />
                                    </Space>
                                }
                            >
                                <Form.Item
                                    name={[field.name, 'title']}
                                    label="ចំណងជើងផ្នែក"
                                    rules={[
                                        {
                                            required: true,
                                            whitespace: true,
                                            message:
                                                'សូមបញ្ចូលចំណងជើងផ្នែក',
                                        },
                                        {
                                            max: 255,
                                            message:
                                                'ចំណងជើងវែងពេក',
                                        },
                                    ]}
                                >
                                    <Input
                                        placeholder="ឧ. សេចក្ដីផ្ដើម"
                                        maxLength={255}
                                    />
                                </Form.Item>

                                <Form.Item
                                    name={[field.name, 'content']}
                                    label="ខ្លឹមសារផ្នែក"
                                    style={{ marginBottom: 0 }}
                                >
                                    <RichTextField minHeight={140} />
                                </Form.Item>
                            </Card>
                        ))}

                        <Button
                            type="dashed"
                            htmlType="button"
                            block
                            icon={<PlusOutlined />}
                            disabled={fields.length >= MAX_SECTIONS}
                            onClick={() =>
                                add({
                                    title: '',
                                    content: '',
                                })
                            }
                        >
                            បន្ថែមផ្នែកថ្មី
                        </Button>

                        <Typography.Text
                            type="secondary"
                            style={{
                                display: 'block',
                                marginTop: 6,
                                textAlign: 'right',
                            }}
                        >
                            {khmerNumber(fields.length)}
                            {' / '}
                            {khmerNumber(MAX_SECTIONS)}
                        </Typography.Text>
                    </div>
                </div>
            )}
        </Form.List>
    );
}
