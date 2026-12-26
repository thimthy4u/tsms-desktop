
import React, { useEffect, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';

import {
    App,
    Avatar,
    Button,
    Drawer,
    Dropdown,
    Grid,
    Layout,
    Menu,
    Space,
    Typography,
} from 'antd';

import {
    ApartmentOutlined,
    BarChartOutlined,
    BookOutlined,
    CalendarOutlined,
    DashboardOutlined,
    FileTextOutlined,
    LogoutOutlined,
    MenuOutlined,
    ProfileOutlined,
    SettingOutlined,
    TeamOutlined,
    UserOutlined,
} from '@ant-design/icons';

import { t } from '../lib/i18n';
import LanguageSwitch from '../Components/Common/LanguageSwitch';

const { Header, Sider, Content } = Layout;

const menuItems = (isAdmin) =>
    [
        {
            key: '/dashboard',
            icon: <DashboardOutlined />,
            label: t('Dashboard'),
        },
        {
            key: '/students',
            icon: <TeamOutlined />,
            label: t('Students'),
        },
        {
            key: '/classes',
            icon: <ApartmentOutlined />,
            label: t('Classes'),
        },
        {
            key: '/attendance',
            icon: <CalendarOutlined />,
            label: t('Attendance'),
        },
        {
            key: '/lesson-plans',
            icon: <BookOutlined />,
            label: t('Lesson Plans'),
        },
        {
            key: '/assessments',
            icon: <FileTextOutlined />,
            label: t('Assessments'),
        },
        {
            key: '/reports',
            icon: <BarChartOutlined />,
            label: t('Reports'),
        },
        isAdmin && {
            key: '/settings',
            icon: <SettingOutlined />,
            label: t('Settings'),
        },
    ].filter(Boolean);

export default function AuthenticatedLayout({ children }) {
    const { auth, flash } = usePage().props;
    const { url } = usePage();
    const { message } = App.useApp();

    const screens = Grid.useBreakpoint();
    const isMobile = !screens.md;

    const [open, setOpen] = useState(false);

    useEffect(() => {
        if (flash?.success) {
            message.success(t(flash.success));
        }

        if (flash?.error) {
            message.error(t(flash.error));
        }
    }, [flash?.success, flash?.error]);

    const active =
        '/' + (url.split('?')[0].split('/')[1] || 'dashboard');

    const menu = (
        <Menu
            mode="inline"
            selectedKeys={[active]}
            items={menuItems(auth.user.role === 'admin')}
            onClick={({ key }) => {
                setOpen(false);
                router.visit(key);
            }}
            style={{
                borderInlineEnd: 0,
            }}
        />
    );

    const brand = (
        <Link
            href="/dashboard"
            style={{
                display: 'block',
                padding: '18px 20px',
                fontWeight: 700,
                fontSize: 18,
                color: '#0f6b6e',
            }}
        >
            <img
                src="/favicon.svg"
                alt=""
                width={28}
                height={28}
                style={{
                    borderRadius: 6,
                    marginRight: 8,
                    verticalAlign: 'middle',
                }}
            />

            TSMS{' '}

            <span
                style={{
                    fontWeight: 400,
                    fontSize: 12,
                    color: '#6b7780',
                }}
            >
                {t('Teacher–Student')}
            </span>
        </Link>
    );

    return (
        <Layout
            hasSider={!isMobile}
            style={{
                minHeight: '100vh',
            }}
        >
            {/* Desktop Sticky Sidebar */}
            {!isMobile && (
                <Sider
                    width={230}
                    theme="light"
                    style={{
                        borderRight: '1px solid #e6eaed',
                        position: 'sticky',
                        top: 0,
                        height: '100vh',
                        overflowY: 'auto',
                        overflowX: 'hidden',
                        alignSelf: 'flex-start',
                        flexShrink: 0,
                    }}
                >
                    {brand}
                    {menu}
                </Sider>
            )}

            {/* Mobile Sidebar */}
            <Drawer
                placement="left"
                open={open}
                onClose={() => setOpen(false)}
                width={240}
                styles={{
                    body: {
                        padding: 0,
                    },
                }}
            >
                {brand}
                {menu}
            </Drawer>

            {/* Main Layout */}
            <Layout
                style={{
                    minWidth: 0,
                    minHeight: '100vh',
                }}
            >
                {/* Sticky Header */}
                <Header
                    style={{
                        position: 'sticky',
                        top: 0,
                        zIndex: 100,
                        width: '100%',
                        height: 64,
                        flexShrink: 0,
                        background: '#fff',
                        padding: isMobile ? '0 12px' : '0 20px',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        gap: isMobile ? 8 : 16,
                        borderBottom: '1px solid #e6eaed',
                    }}
                >
                    {/* Left: menu button + system title */}
                    <div
                        style={{
                            display: 'flex',
                            alignItems: 'center',
                            gap: 10,
                            minWidth: 0,
                            flex: 1,
                        }}
                    >
                        {isMobile && (
                            <Button
                                type="text"
                                icon={<MenuOutlined />}
                                onClick={() => setOpen(true)}
                                style={{
                                    flexShrink: 0,
                                }}
                            />
                        )}

                        <Typography.Text
                            strong
                            ellipsis
                            style={{
                                fontSize: isMobile ? 13 : 17,
                                color: '#0f6b6e',
                            }}
                        >
                            {t('Teacher–Student Management System')}
                        </Typography.Text>
                    </div>

                    {/* Right: language + user */}
                    <Space
                        size={isMobile ? 8 : 16}
                        style={{
                            flexShrink: 0,
                        }}
                    >
                        <LanguageSwitch />

                        <Dropdown
                            trigger={['click']}
                            placement="bottomRight"
                            menu={{
                                items: [
                                    {
                                        key: 'role',
                                        label:
                                            auth.user.role === 'admin'
                                                ? t('Administrator')
                                                : t('Teacher'),
                                        disabled: true,
                                    },
                                    {
                                        key: 'profile',
                                        icon: <ProfileOutlined />,
                                        label: t('My profile'),
                                        onClick: () =>
                                            router.visit('/profile'),
                                    },
                                    {
                                        key: 'out',
                                        icon: <LogoutOutlined />,
                                        label: t('Sign out'),
                                        onClick: () =>
                                            router.post('/logout'),
                                    },
                                ],
                            }}
                        >
                            <button
                                type="button"
                                aria-label={t('My profile')}
                                style={{
                                    display: 'flex',
                                    gap: 8,
                                    alignItems: 'center',
                                    color: 'inherit',
                                    cursor: 'pointer',
                                    border: 0,
                                    background: 'transparent',
                                    padding: 0,
                                    font: 'inherit',
                                }}
                            >
                                <Avatar
                                    src={auth.user.avatar_url}
                                    icon={<UserOutlined />}
                                    style={{
                                        background: '#0f6b6e',
                                    }}
                                />

                                {!isMobile && auth.user.name}
                            </button>
                        </Dropdown>
                    </Space>
                </Header>

                {/* Scrollable Page Content */}
                <Content
                    style={{
                        padding: isMobile ? 12 : 24,
                        width: '100%',
                        minWidth: 0,
                        boxSizing: 'border-box',
                    }}
                >
                    {children}
                </Content>
            </Layout>
        </Layout>
    );
}
