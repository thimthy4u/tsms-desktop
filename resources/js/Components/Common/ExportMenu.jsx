import React from 'react';
import { Button, Dropdown } from 'antd';
import { DownloadOutlined } from '@ant-design/icons';
import { t } from '../../lib/i18n';
import { queryString } from '../../lib/forms';

/** Dropdown that downloads `baseUrl` as Excel, CSV or PDF, forwarding the current filters. */
export default function ExportMenu({ baseUrl, params = {}, label = 'Export', formats = ['xlsx', 'csv', 'pdf'] }) {
    const names = { xlsx: 'Excel (.xlsx)', csv: 'CSV (.csv)', pdf: 'PDF (.pdf)' };
    return (
        <Dropdown
            menu={{
                items: formats.map((f) => ({ key: f, label: names[f] })),
                onClick: ({ key }) => { window.location.href = `${baseUrl}?${queryString({ ...params, format: key })}`; },
            }}
        >
            <Button icon={<DownloadOutlined />}>{t(label)}</Button>
        </Dropdown>
    );
}
