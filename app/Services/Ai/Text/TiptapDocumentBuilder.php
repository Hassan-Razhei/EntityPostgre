<?php

namespace App\Services\Ai\Text;

class TiptapDocumentBuilder
{
    /**
     * Convert structured blocks from HeritageTextStructuringAgent into a Tiptap document array.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<string, mixed>
     */
    public function fromStructuredBlocks(array $blocks): array
    {
        $content = [];

        foreach ($blocks as $block) {
            $type = (string) ($block['type'] ?? 'paragraph');
            $text = trim((string) ($block['text'] ?? ''));

            if ($type === 'heading' && $text !== '') {
                $level = max(1, min((int) ($block['level'] ?? 2), 6));
                $content[] = [
                    'type' => 'heading',
                    'attrs' => ['level' => $level],
                    'content' => [['type' => 'text', 'text' => $text]],
                ];
            } elseif ($type === 'quranicVerse') {
                $verseText = $text;
                if ($verseText !== '') {
                    $content[] = [
                        'type' => 'quranicVerse',
                        'attrs' => [
                            'text' => $verseText,
                            'surah' => (string) ($block['surah'] ?? ''),
                            'ayah' => (string) ($block['ayah'] ?? ''),
                        ],
                        'content' => [['type' => 'text', 'text' => $verseText]],
                    ];
                }
            } elseif ($type === 'heritagePoetry') {
                $sadr = trim((string) ($block['sadr'] ?? ''));
                $ajuz = trim((string) ($block['ajuz'] ?? ''));
                $poet = trim((string) ($block['poet'] ?? ''));
                $fallback = $text !== '' ? $text : trim("{$sadr} *** {$ajuz}");

                if ($fallback !== '') {
                    $content[] = [
                        'type' => 'heritagePoetry',
                        'attrs' => [
                            'sadr' => $sadr,
                            'ajuz' => $ajuz,
                            'poet' => $poet,
                            'source' => '',
                        ],
                        'content' => [['type' => 'text', 'text' => $fallback]],
                    ];
                }
            } elseif ($type === 'scholarlyFootnote' && $text !== '') {
                $content[] = [
                    'type' => 'paragraph',
                    'attrs' => ['footnoteType' => 'scholarly'],
                    'content' => [['type' => 'text', 'text' => $text]],
                ];
            } elseif ($text !== '') {
                $content[] = [
                    'type' => 'paragraph',
                    'content' => [['type' => 'text', 'text' => $text]],
                ];
            }
        }

        return [
            'type' => 'doc',
            'content' => $content,
        ];
    }
}
