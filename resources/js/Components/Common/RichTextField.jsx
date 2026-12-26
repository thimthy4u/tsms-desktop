import React, { useEffect } from 'react';
import { Button, Dropdown, Flex, Tooltip } from 'antd';
import {
    BoldOutlined, ClearOutlined, FontColorsOutlined, ItalicOutlined,
    OrderedListOutlined, UnderlineOutlined, UnorderedListOutlined,
} from '@ant-design/icons';
import { EditorContent, useEditor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import Underline from '@tiptap/extension-underline';
import TextStyle from '@tiptap/extension-text-style';
import Color from '@tiptap/extension-color';
import { t } from '../../lib/i18n';

const css = `
.rte { border: 1px solid #d9d9d9; border-radius: 6px; background: #fff; }
.rte:focus-within { border-color: #0f6b6e; box-shadow: 0 0 0 2px rgba(15,107,110,.12); }
.rte-bar { padding: 3px 6px; border-bottom: 1px solid #eee; background: #fafafa; border-radius: 6px 6px 0 0; }
.rte .ProseMirror { padding: 6px 10px; outline: none; }
.rte .ProseMirror p { margin: 0 0 2px; }
.rte .ProseMirror ul, .rte .ProseMirror ol { margin: 2px 0; padding-left: 22px; }
`;
if (typeof document !== 'undefined' && !document.getElementById('rte-css')) {
    const s = document.createElement('style');
    s.id = 'rte-css';
    s.textContent = css;
    document.head.appendChild(s);
}

/** Older lesson plans stored plain text. Turn it into HTML ("- " lines become a bullet list). */
export function plainToHtml(v) {
    if (!v) return '';
    if (/<(p|ul|ol|li|strong|em|u|span|br)\b/i.test(v)) return v;
    const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    let html = '';
    let list = false;
    for (const raw of v.split(/\r?\n/)) {
        const m = raw.match(/^\s*[-•]\s+(.*)$/);
        if (m) {
            if (!list) { html += '<ul>'; list = true; }
            html += `<li>${esc(m[1])}</li>`;
        } else {
            if (list) { html += '</ul>'; list = false; }
            if (raw.trim()) html += `<p>${esc(raw)}</p>`;
        }
    }
    return list ? html + '</ul>' : html;
}

const Tool = ({ title, active, onClick, icon }) => (
    <Tooltip title={title}>
        <Button size="small" type={active ? 'primary' : 'text'} icon={icon}
            onMouseDown={(e) => e.preventDefault()} onClick={onClick} />
    </Tooltip>
);

const COLORS = [
    { key: 'default', label: 'Black' }, { key: '#c00000', label: 'Red' },
    { key: '#4472c4', label: 'Blue' }, { key: '#2e7d32', label: 'Green' },
];

/** Works inside <Form.Item name="..."> (value / onChange). */
export default function RichTextField({ value, onChange, minHeight = 80 }) {
    const editor = useEditor({
        extensions: [
            StarterKit.configure({ heading: false, blockquote: false, codeBlock: false, code: false, horizontalRule: false, strike: false }),
            Underline, TextStyle, Color,
        ],
        content: plainToHtml(value),
        onUpdate: ({ editor }) => onChange?.(editor.isEmpty ? '' : editor.getHTML()),
    });

    // Keep the editor in sync when the form value changes from outside (reset, reorder, remove).
    useEffect(() => {
        if (!editor) return;
        const current = editor.isEmpty ? '' : editor.getHTML();
        if ((value || '') !== current) editor.commands.setContent(plainToHtml(value), false);
    }, [value, editor]);

    if (!editor) return null;
    const run = () => editor.chain().focus();

    return (
        <div className="rte">
            <Flex className="rte-bar" gap={2} wrap>
                <Tool title={t('Bold')} icon={<BoldOutlined />} active={editor.isActive('bold')} onClick={() => run().toggleBold().run()} />
                <Tool title={t('Italic')} icon={<ItalicOutlined />} active={editor.isActive('italic')} onClick={() => run().toggleItalic().run()} />
                <Tool title={t('Underline')} icon={<UnderlineOutlined />} active={editor.isActive('underline')} onClick={() => run().toggleUnderline().run()} />
                <Tool title={t('Bullet list')} icon={<UnorderedListOutlined />} active={editor.isActive('bulletList')} onClick={() => run().toggleBulletList().run()} />
                <Tool title={t('Numbered list')} icon={<OrderedListOutlined />} active={editor.isActive('orderedList')} onClick={() => run().toggleOrderedList().run()} />
                <Dropdown trigger={['click']} menu={{
                    items: COLORS.map((c) => ({ key: c.key, label: <span style={{ color: c.key === 'default' ? undefined : c.key }}>{t(c.label)}</span> })),
                    onClick: ({ key }) => (key === 'default' ? run().unsetColor().run() : run().setColor(key).run()),
                }}>
                    <span onMouseDown={(e) => e.preventDefault()}><Button size="small" type="text" icon={<FontColorsOutlined />} /></span>
                </Dropdown>
                <Tool title={t('Clear formatting')} icon={<ClearOutlined />} onClick={() => run().clearNodes().unsetAllMarks().run()} />
            </Flex>
            <div style={{ minHeight }}><EditorContent editor={editor} /></div>
        </div>
    );
}
