<?php

namespace App\Services\Ai\Text;

use App\Models\ContentNode;
use Illuminate\Database\Eloquent\Model;

class ContentNodeTextExtractor
{
    public function __construct(
        protected ArabicTextNormalizer $normalizer = new ArabicTextNormalizer,
    ) {}

    /**
     * Extract clean readable text from ContentNode (prioritizing Tiptap JSON tree).
     */
    public function extract(ContentNode $node): string
    {
        if (is_array($node->content_json) && $node->content_json !== []) {
            $fromJson = $this->extractFromTiptap($node->content_json);
            if ($fromJson !== '') {
                return $this->normalizer->cleanForDisplayOrEmbedding($fromJson);
            }
        }

        if (is_string($node->content_html) && trim($node->content_html) !== '') {
            $html = preg_replace('/<\/(p|div|h[1-6]|li|blockquote|tr)>/i', "\n", $node->content_html) ?? $node->content_html;
            $html = preg_replace('/<br\s*\/?>/i', "\n", $html) ?? $html;

            return $this->normalizer->cleanForDisplayOrEmbedding(strip_tags($html));
        }

        return $this->normalizer->cleanForDisplayOrEmbedding((string) ($node->plain_text ?? ''));
    }

    /**
     * Build hierarchical breadcrumb path (e.g. "Book Title > Part 1 > Chapter 2").
     */
    public function buildHierarchyPath(ContentNode $node, int $maxDepth = 10): string
    {
        $segments = [];
        $visited = [];
        $current = $node;
        $depth = 0;

        while ($current !== null && $depth < $maxDepth) {
            if (in_array($current->id, $visited, true)) {
                break;
            }
            $visited[] = $current->id;

            if (filled($current->title)) {
                array_unshift($segments, trim((string) $current->title));
            }

            $current = $current->parent_id ? $current->parent : null;
            $depth++;
        }

        $entity = $node->entity;
        $entityTitle = $entity instanceof Model ? $entity->getAttribute('title') : null;
        if (filled($entityTitle)) {
            array_unshift($segments, trim((string) $entityTitle));
        }

        return implode(' > ', $segments);
    }

    /**
     * Recursively convert Tiptap JSON nodes (including heritage extensions) into structured plain text.
     */
    protected function extractFromTiptap(array $node): string
    {
        // Support array of root blocks (e.g. content_blocks)
        if (array_is_list($node)) {
            $parts = array_map(fn ($item) => is_array($item) ? $this->extractFromTiptap($item) : '', $node);

            return implode("\n\n", array_filter($parts, fn ($p) => $p !== ''));
        }

        $type = $node['type'] ?? '';
        $attrs = is_array($node['attrs'] ?? null) ? $node['attrs'] : [];

        if ($type === 'text') {
            return (string) ($node['text'] ?? '');
        }

        if ($type === 'hardBreak') {
            return "\n";
        }

        if ($type === 'quranicVerse') {
            $verseText = trim((string) ($attrs['text'] ?? $this->extractChildrenInline($node)));
            $ref = trim(implode(' ', array_filter([
                ! empty($attrs['surah']) ? "سورة {$attrs['surah']}" : null,
                ! empty($attrs['ayah']) ? "آية {$attrs['ayah']}" : null,
            ])));

            return $ref !== ''
                ? "﴿{$verseText}﴾ [{$ref}]"
                : "﴿{$verseText}﴾";
        }

        if ($type === 'heritagePoetry') {
            $sadr = trim((string) ($attrs['sadr'] ?? ''));
            $ajuz = trim((string) ($attrs['ajuz'] ?? ''));
            $inline = $this->extractChildrenInline($node);
            $verse = ($sadr !== '' || $ajuz !== '')
                ? trim("{$sadr} *** {$ajuz}")
                : $inline;
            $poet = ! empty($attrs['poet']) ? " ({$attrs['poet']})" : '';

            return $verse !== '' ? "[شعر{$poet}]: {$verse}" : '';
        }

        $childrenText = '';
        if (! empty($node['content']) && is_array($node['content'])) {
            $isBlockContainer = in_array($type, ['doc', 'bulletList', 'orderedList', 'blockquote'], true);
            $separator = $isBlockContainer ? "\n\n" : '';

            $pieces = [];
            foreach ($node['content'] as $child) {
                if (! is_array($child)) {
                    continue;
                }
                $extracted = $this->extractFromTiptap($child);
                if ($extracted !== '') {
                    $pieces[] = $extracted;
                }
            }

            $childrenText = implode($separator, $pieces);
        }

        return match ($type) {
            'heading' => $childrenText !== '' ? "## {$childrenText}" : '',
            'listItem' => $childrenText !== '' ? "- {$childrenText}" : '',
            default => $childrenText,
        };
    }

    protected function extractChildrenInline(array $node): string
    {
        if (empty($node['content']) || ! is_array($node['content'])) {
            return '';
        }

        $parts = [];
        foreach ($node['content'] as $child) {
            if (is_array($child)) {
                $parts[] = $this->extractFromTiptap($child);
            }
        }

        return trim(implode('', $parts));
    }
}
