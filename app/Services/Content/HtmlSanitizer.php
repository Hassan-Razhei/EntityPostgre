<?php

namespace App\Services\Content;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer as SymfonyHtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Sanitizes stored editor HTML with Symfony's HTML Sanitizer.
 *
 * The allow-list keeps the editor's structure markers, tables, safe inline
 * styles, and data attributes while dropping executable markup and URLs.
 */
class HtmlSanitizer
{
    private const ALLOWED_ELEMENTS = [
        'p' => [],
        'br' => [],
        'hr' => [],
        'h1' => [],
        'h2' => [],
        'h3' => [],
        'h4' => [],
        'h5' => [],
        'h6' => [],
        'strong' => [],
        'b' => [],
        'em' => [],
        'i' => [],
        'u' => [],
        's' => [],
        'strike' => [],
        'del' => [],
        'ins' => [],
        'sub' => [],
        'sup' => [],
        'blockquote' => ['cite'],
        'pre' => [],
        'code' => [],
        'ul' => ['type'],
        'ol' => ['start', 'type', 'reversed'],
        'li' => [],
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'table' => ['border', 'cellpadding', 'cellspacing', 'summary'],
        'thead' => [],
        'tbody' => [],
        'tfoot' => [],
        'tr' => [],
        'th' => ['colspan', 'rowspan', 'scope'],
        'td' => ['colspan', 'rowspan'],
        'caption' => [],
        'colgroup' => ['span'],
        'col' => ['span', 'width'],
        'figure' => [],
        'figcaption' => [],
        'span' => [],
        'div' => [],
        'mark' => [],
        'small' => [],
        'time' => ['datetime'],
    ];

    private const GLOBAL_ATTRIBUTES = [
        'class', 'id', 'dir', 'lang', 'title', 'role', 'style',
    ];

    private const DATA_ATTRIBUTES = [
        'data-id',
        'data-type',
        'data-content-hash',
        'data-content-json',
        'data-segment-link',
        'data-segment-id',
        'data-start-time',
        'data-page',
        'data-folio',
        'data-footnote',
        'data-version-number',
        'data-placeholder',
        'data-drag-handle',
    ];

    private const ARIA_ATTRIBUTES = [
        'aria-atomic',
        'aria-controls',
        'aria-current',
        'aria-describedby',
        'aria-disabled',
        'aria-expanded',
        'aria-hidden',
        'aria-invalid',
        'aria-label',
        'aria-labelledby',
        'aria-live',
        'aria-modal',
        'aria-pressed',
        'aria-required',
        'aria-selected',
    ];

    private SymfonyHtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = new HtmlSanitizerConfig;

        foreach (self::ALLOWED_ELEMENTS as $element => $attributes) {
            $config = $config->allowElement($element, $attributes);
        }

        foreach (array_merge(self::GLOBAL_ATTRIBUTES, self::DATA_ATTRIBUTES, self::ARIA_ATTRIBUTES) as $attribute) {
            $config = $config->allowAttribute($attribute, '*');
        }

        $config = $config
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeMedias()
            ->withMaxInputLength(-1)
            ->withAttributeSanitizer(new SafeStyleAttributeSanitizer);

        $this->sanitizer = new SymfonyHtmlSanitizer($config);
    }

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        return $this->sanitizer->sanitize($html);
    }
}
