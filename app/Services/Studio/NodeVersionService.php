<?php

namespace App\Services\Studio;

use App\Models\ContentNode;
use App\Models\NodeRevision;

/**
 * قراءة سجل مراجعات عقدة المحتوى: ملخصات خفيفة، عدّ كلي، جلب مراجعة برقمها،
 * وبناء حمولة الاسترجاع. لا تنشئ هذه الخدمة مراجعات ولا تعدّل المحتوى.
 */
class NodeVersionService
{
    /**
     * آخر المراجعات تنازلياً برقم الإصدار، دون حقول المحتوى الكامل.
     *
     * @return array<int, array{
     *     version_number: int,
     *     created_at: string|null,
     *     change_summary: string|null,
     *     title: string,
     *     word_count: int,
     *     char_count: int,
     *     content_hash: string
     * }>
     */
    public function summaries(ContentNode $node, int $limit = 50): array
    {
        return NodeRevision::query()
            ->where('node_type', NodeRevisionService::NODE_TYPE)
            ->where('node_id', $node->getKey())
            ->orderByDesc('version_number')
            ->limit($limit)
            ->get()
            ->map(fn (NodeRevision $revision): array => [
                'version_number' => $revision->version_number,
                'created_at' => $revision->created_at?->toIso8601String(),
                'change_summary' => $revision->change_summary,
                'title' => $revision->title,
                'word_count' => $revision->word_count,
                'char_count' => $revision->char_count,
                'content_hash' => $revision->content_hash,
            ])
            ->all();
    }

    /**
     * العدد الكلي لمراجعات العقدة.
     */
    public function count(ContentNode $node): int
    {
        return NodeRevision::query()
            ->where('node_type', NodeRevisionService::NODE_TYPE)
            ->where('node_id', $node->getKey())
            ->count();
    }

    /**
     * جلب مراجعة واحدة برقم الإصدار المستقر.
     */
    public function find(ContentNode $node, int $versionNumber): ?NodeRevision
    {
        return NodeRevision::query()
            ->where('node_type', NodeRevisionService::NODE_TYPE)
            ->where('node_id', $node->getKey())
            ->where('version_number', $versionNumber)
            ->first();
    }

    /**
     * حمولة الحفظ اللازمة لاسترجاع محتوى المراجعة.
     *
     * @return array{content_html?: string|null, content_json: mixed, plain_text?: string|null}
     */
    public function toRestorePayload(NodeRevision $revision): array
    {
        $payload = [];

        if ($revision->content_html !== null) {
            $payload['content_html'] = $revision->content_html;
        }

        $payload['content_json'] = $revision->content_json;

        if ($revision->plain_text !== null) {
            $payload['plain_text'] = $revision->plain_text;
        }

        return $payload;
    }
}
