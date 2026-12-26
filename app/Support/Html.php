<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

class Html
{
    /**
     * Clean editor HTML while preserving safe formatting.
     */
    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        if (! class_exists(DOMDocument::class)) {
            throw new \RuntimeException(
                'The PHP DOM extension is required.'
            );
        }

        $allowedTags = [
            'p', 'br', 'div', 'span',
            'strong', 'b', 'em', 'i', 'u', 's',
            'ul', 'ol', 'li',
            'h1', 'h2', 'h3', 'h4',
            'blockquote',
            'table', 'thead', 'tbody', 'tfoot',
            'tr', 'th', 'td',
            'sub', 'sup',
        ];

        $document = new DOMDocument('1.0', 'UTF-8');

        $previous = libxml_use_internal_errors(true);

        try {
            $document->loadHTML(
                '<?xml encoding="UTF-8"?>'
                .'<div id="html-clean-root">'
                .$html
                .'</div>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
            );

            $xpath = new DOMXPath($document);
            $root = $xpath->query(
                '//*[@id="html-clean-root"]'
            )->item(0);

            if (! $root instanceof DOMElement) {
                return null;
            }

            self::sanitizeChildren($root, $allowedTags);

            $result = '';

            foreach ($root->childNodes as $child) {
                $result .= $document->saveHTML($child);
            }

            return trim($result) ?: null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private static function sanitizeChildren(
        DOMNode $parent,
        array $allowedTags
    ): void {
        $children = [];

        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($child);

                continue;
            }

            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                // Remove dangerous elements and their content.
                if (in_array($tag, [
                    'script', 'style', 'iframe',
                    'object', 'embed', 'svg',
                    'math', 'form', 'input',
                    'button', 'textarea', 'select',
                    'link', 'meta', 'base',
                    'video', 'audio',
                ], true)) {
                    $parent->removeChild($child);

                    continue;
                }

                self::sanitizeChildren($child, $allowedTags);

                if (! in_array($tag, $allowedTags, true)) {
                    // Keep safe text and child elements.
                    while ($child->firstChild) {
                        $parent->insertBefore(
                            $child->firstChild,
                            $child
                        );
                    }

                    $parent->removeChild($child);

                    continue;
                }

                // Remove all attributes, including event handlers,
                // inline styles, links and external resources.
                while ($child->attributes->length > 0) {
                    $child->removeAttributeNode(
                        $child->attributes->item(0)
                    );
                }
            } elseif ($child->nodeType !== XML_TEXT_NODE) {
                $parent->removeChild($child);
            }
        }
    }
}
