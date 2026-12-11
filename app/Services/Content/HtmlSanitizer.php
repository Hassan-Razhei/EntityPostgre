<?php

namespace App\Services\Content;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Conservative allow-list HTML sanitizer for stored editor content.
 *
 * It intentionally keeps the editor's structural markers (class + data-*)
 * and common formatting while removing executable markup and dangerous URLs.
 */
class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'hr', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'del', 'ins',
        'sub', 'sup', 'blockquote', 'pre', 'code', 'ul', 'ol', 'li',
        'a', 'img', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'caption', 'colgroup', 'col', 'figure', 'figcaption', 'span',
        'div', 'mark', 'small', 'time',
    ];

    private const DANGEROUS_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'input',
        'button', 'textarea', 'select', 'option', 'meta', 'link', 'base',
        'svg', 'math', 'template', 'noscript',
    ];

    private const GLOBAL_ATTRIBUTES = [
        'class', 'id', 'dir', 'lang', 'title', 'role',
    ];

    private const TAG_ATTRIBUTES = [
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'ol' => ['start', 'type', 'reversed'],
        'ul' => ['type'],
        'table' => ['border', 'cellpadding', 'cellspacing', 'summary'],
        'col' => ['span', 'width'],
        'colgroup' => ['span'],
        'blockquote' => ['cite'],
        'q' => ['cite'],
        'time' => ['datetime'],
        'details' => ['open'],
    ];

    private const SAFE_STYLE_PROPERTIES = [
        'text-align', 'color', 'background-color', 'font-weight',
        'font-style', 'text-decoration', 'font-size',
    ];

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $html = str_replace("\0", '', $html);
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="__sanitizer_root__">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            return '';
        }

        $root = null;

        foreach ($document->getElementsByTagName('div') as $candidate) {
            if ($candidate->getAttribute('id') === '__sanitizer_root__') {
                $root = $candidate;
                break;
            }
        }

        if (! $root instanceof DOMElement) {
            return '';
        }

        $this->sanitizeChildren($root);

        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return trim($output);
    }

    private function sanitizeChildren(DOMNode $node): void
    {
        $child = $node->firstChild;

        while ($child !== null) {
            $next = $child->nextSibling;

            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (in_array($tag, self::DANGEROUS_TAGS, true)) {
                    $node->removeChild($child);
                } else {
                    $this->sanitizeAttributes($child, $tag);
                    $this->sanitizeChildren($child);
                }
            } elseif ($child instanceof DOMComment) {
                $node->removeChild($child);
            }

            $child = $next;
        }
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $attributes = [];

        foreach ($element->attributes as $attribute) {
            $attributes[] = $attribute->name;
        }

        foreach ($attributes as $name) {
            $lower = strtolower($name);
            $value = $element->getAttribute($name);

            if (
                str_starts_with($lower, 'on')
                || in_array($lower, ['srcdoc', 'formaction', 'action', 'method', 'enctype', 'xlink:href'], true)
                || ! $this->isAllowedAttribute($lower, $tag)
            ) {
                $element->removeAttribute($name);

                continue;
            }

            if (in_array($lower, ['href', 'src'], true) && ! $this->isSafeUrl($value, $lower === 'src')) {
                $element->removeAttribute($name);

                continue;
            }

            if ($lower === 'style') {
                $style = $this->sanitizeStyle($value);

                if ($style === null) {
                    $element->removeAttribute($name);
                } else {
                    $element->setAttribute($name, $style);
                }
            }
        }
    }

    private function isAllowedAttribute(string $name, string $tag): bool
    {
        if (in_array($name, self::GLOBAL_ATTRIBUTES, true)) {
            return true;
        }

        if (str_starts_with($name, 'data-') || str_starts_with($name, 'aria-')) {
            return (bool) preg_match('/^(data|aria)-[a-z0-9_-]+$/i', $name);
        }

        if ($name === 'style') {
            return true;
        }

        return in_array($name, self::TAG_ATTRIBUTES[$tag] ?? [], true);
    }

    private function isSafeUrl(string $url, bool $allowImageData): bool
    {
        $decoded = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/[\x00-\x20]+/', '', $decoded) ?? '';

        if ($normalized === '') {
            return false;
        }

        $lower = strtolower($normalized);

        if (str_starts_with($lower, 'data:')) {
            return $allowImageData
                && (bool) preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#i', $lower);
        }

        if (preg_match('#^([a-z][a-z0-9+.-]*):#i', $lower, $matches)) {
            return in_array($matches[1], ['http', 'https', 'mailto', 'tel'], true);
        }

        // Relative URLs, anchors, and query-only URLs are allowed.
        return ! str_starts_with($lower, '//');
    }

    private function sanitizeStyle(string $style): ?string
    {
        $safe = [];

        foreach (explode(';', $style) as $declaration) {
            $parts = explode(':', $declaration, 2);

            if (count($parts) !== 2) {
                continue;
            }

            $property = strtolower(trim($parts[0]));
            $value = trim($parts[1]);

            if (! in_array($property, self::SAFE_STYLE_PROPERTIES, true) || $value === '') {
                continue;
            }

            if (preg_match('/url\s*\(|expression\s*\(|javascript:|@import|behavior\s*:/i', $value)) {
                continue;
            }

            $safe[] = $property.': '.$value;
        }

        return $safe === [] ? null : implode('; ', $safe);
    }
}
