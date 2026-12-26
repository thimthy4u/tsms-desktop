import React, { useEffect, useState } from 'react';
import { Col, Form, Row, Select } from 'antd';
import { getLocale, t } from '../../lib/i18n';

const cache = {};

async function load(url) {
    if (cache[url]) return cache[url];
    const res = await fetch(url, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
    if (!res.ok) throw new Error(`Could not load ${url}`);
    const rows = await res.json();
    cache[url] = rows;
    return rows;
}

/**
 * Province > District > Commune > Village dropdowns.
 * Use inside an Ant Design <Form form={form}>; it reads and writes
 * province_code, district_code, commune_code and village_code.
 */
export default function LocationSelect({ form }) {
    const province = Form.useWatch('province_code', form);
    const district = Form.useWatch('district_code', form);
    const commune = Form.useWatch('commune_code', form);
    const [lists, setLists] = useState({ provinces: [], districts: [], communes: [], villages: [] });
    const [busy, setBusy] = useState({});
    const km = getLocale() === 'km';

    const fill = async (key, url) => {
        if (!url) {
            setLists((l) => ({ ...l, [key]: [] }));
            return;
        }
        setBusy((b) => ({ ...b, [key]: true }));
        try {
            const rows = await load(url);
            setLists((l) => ({ ...l, [key]: rows }));
        } catch {
            setLists((l) => ({ ...l, [key]: [] }));
        } finally {
            setBusy((b) => ({ ...b, [key]: false }));
        }
    };

    useEffect(() => { fill('provinces', '/locations/provinces'); }, []);
    useEffect(() => { fill('districts', province ? `/locations/districts?province=${province}` : null); }, [province]);
    useEffect(() => { fill('communes', district ? `/locations/communes?district=${district}` : null); }, [district]);
    useEffect(() => { fill('villages', commune ? `/locations/villages?commune=${commune}` : null); }, [commune]);

    const options = (rows) => rows.map((r) => ({
        value: r.code,
        label: km ? r.name_km || r.name_en : r.name_en || r.name_km,
        search: `${r.name_km || ''} ${r.name_en || ''}`.toLowerCase(),
    }));
    const filter = (input, option) => option.search.includes(input.toLowerCase());
    const clear = (...names) => form.setFieldsValue(Object.fromEntries(names.map((n) => [n, undefined])));
    const common = { showSearch: true, allowClear: true, filterOption: filter };

    return (
        <Row gutter={16}>
            <Col xs={24} md={12}>
                <Form.Item name="province_code" label={t('Province / City')}>
                    <Select {...common} loading={busy.provinces} placeholder={t('Select province')} options={options(lists.provinces)}
                        onChange={() => clear('district_code', 'commune_code', 'village_code')} />
                </Form.Item>
            </Col>
            <Col xs={24} md={12}>
                <Form.Item name="district_code" label={t('District / Khan')}>
                    <Select {...common} disabled={!province} loading={busy.districts} placeholder={t('Select district')} options={options(lists.districts)}
                        onChange={() => clear('commune_code', 'village_code')} />
                </Form.Item>
            </Col>
            <Col xs={24} md={12}>
                <Form.Item name="commune_code" label={t('Commune / Sangkat')}>
                    <Select {...common} disabled={!district} loading={busy.communes} placeholder={t('Select commune')} options={options(lists.communes)}
                        onChange={() => clear('village_code')} />
                </Form.Item>
            </Col>
            <Col xs={24} md={12}>
                <Form.Item name="village_code" label={t('Village')}>
                    <Select {...common} disabled={!commune} loading={busy.villages} placeholder={t('Select village')} options={options(lists.villages)} />
                </Form.Item>
            </Col>
        </Row>
    );
}
