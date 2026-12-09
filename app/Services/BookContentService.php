<?php

namespace App\Services;

use App\Enums\ContentNodeType;
use App\Enums\EntityType;
use App\Helpers\SlugHelper;
use App\Models\Book;
use App\Models\ContentNode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookContentService
{
    /**
     * @throws ValidationException
     */
    public function addChild(Book $book, array $data): ContentNode
    {
        $type = $data['type'] ?? ContentNodeType::CHAPTER->value;
        $allowedTypes = ContentNodeType::allowedValuesFor(EntityType::BOOK);

        if (! in_array($type, $allowedTypes, true)) {
            throw ValidationException::withMessages([
                'type' => "Content type '{$type}' is not allowed for 'book'. Allowed: ".implode(', ', $allowedTypes),
            ]);
        }

        $order = $data['order'] ?? (($book->nodes()->max('order') ?? 0) + 1);
        $content = $data['content'] ?? null;
        $contentHtml = $data['content_html'] ?? $content;

        return $book->nodes()->create([
            'parent_id' => $data['parent_id'] ?? null,
            'type' => $type,
            'title' => $data['title'],
            'slug' => $data['slug'] ?? (SlugHelper::generate($data['title']) ?: Str::uuid()->toString()),
            'order' => $order,
            'content_html' => $contentHtml,
            'plain_text' => $contentHtml ? strip_tags($contentHtml) : null,
            'content_json' => $data['content_blocks'] ?? [],
            'metadata' => $data['metadata'] ?? [],
        ]);
    }

    /**
     * Get the full hierarchy of a book (Titles only for sidebar).
     */
    public function getHierarchy(Book $book): Collection
    {
        return $book->nodes()
            ->orderBy('order')
            ->get(['id', 'parent_id', 'type', 'title', 'order', 'depth', 'is_leaf', 'path']);
    }

    /**
     * Add a block to a specific child unit.
     */
    public function addBlock(ContentNode $child, array $block): ContentNode
    {
        $blocks = $child->content_json ?? [];

        if (isset($block['body'])) {
            $blocks[] = [
                'type' => 'paragraph',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => $block['body'],
                    ],
                ],
            ];

            $currentContent = $child->content_html ?? '';
            $child->content_html = $currentContent.'<p>'.htmlspecialchars($block['body']).'</p>';
            $child->plain_text = strip_tags($child->content_html);
        } else {
            $blocks[] = $block;
        }

        $child->content_json = $blocks;
        $child->save();

        return $child;
    }

    /**
     * Batch reorder and move content items through the atomic tree function.
     *
     * يحافظ على الأب الحالي إذا غاب parent_id، وعلى الترتيب الحالي إذا غاب order.
     *
     * @param  array<int, array{id?: string, order?: int|string|null, parent_id?: string|null}>  $items
     *
     * @throws ValidationException
     */
    public function updateOrder(Book $book, array $items): void
    {
        DB::transaction(function () use ($book, $items): void {
            foreach ($items as $index => $item) {
                $node = $book->nodes()->whereKey($item['id'] ?? null)->first();

                if ($node === null) {
                    throw ValidationException::withMessages([
                        "items.{$index}.id" => 'The content node does not belong to this book.',
                    ]);
                }

                $parentId = array_key_exists('parent_id', $item)
                    ? $item['parent_id']
                    : $node->parent_id;

                $order = array_key_exists('order', $item) && $item['order'] !== null
                    ? (int) $item['order']
                    : (int) $node->order;

                DB::select(
                    'SELECT move_content_node(?::uuid, ?::uuid, ?::integer)',
                    [$node->id, $parentId, $order],
                );
            }
        });
    }
}
