<?php

namespace App\Services\Studio;

use App\Models\ContentNode;
use App\Models\NodeRevision;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * إنشاء نقاط الحفظ الكبرى في سجل node_revisions ومكافحة تكرار البصمة (ADR-005 و3.8).
 */
class NodeRevisionService
{
    public const NODE_TYPE = 'content_node';

    private const VERSION_UNIQUE_CONSTRAINT = 'uq_node_version';

    /**
     * إنشاء مراجعة كبرى للعقدة إذا اختلفت بصمة المحتوى عن آخر مراجعة محفوظة.
     *
     * يُعاد المحاولة مرة واحدة عند تصادم رقم الإصدار المتزامن، ثم يُرمى الاستثناء.
     *
     * @param  int|string|null  $userId  معرف المستخدم (UUID في هذا التطبيق مع دعم int توافقاً مع العقد).
     */
    public function createMilestone(ContentNode $node, ?string $summary, int|string|null $userId): ?NodeRevision
    {
        $attempts = 0;

        while (true) {
            try {
                return $this->persistMilestone($node, $summary, $userId);
            } catch (QueryException $exception) {
                if ($attempts >= 1 || ! $this->isVersionNumberCollision($exception)) {
                    throw $exception;
                }

                $attempts++;
            }
        }
    }

    /**
     * حفظ المراجعة داخل معاملة واحدة مع قفل صف العقدة لمنع سباق أرقام الإصدارات.
     */
    private function persistMilestone(ContentNode $node, ?string $summary, int|string|null $userId): ?NodeRevision
    {
        return DB::transaction(function () use ($node, $summary, $userId): ?NodeRevision {
            $lockedNode = ContentNode::query()
                ->whereKey($node->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $contentHash = hash('sha256', $this->resolvePlainText($lockedNode));

            $lastRevision = NodeRevision::query()
                ->where('node_type', self::NODE_TYPE)
                ->where('node_id', $lockedNode->getKey())
                ->orderByDesc('version_number')
                ->first();

            if ($lastRevision !== null && $lastRevision->content_hash === $contentHash) {
                return null;
            }

            $revision = NodeRevision::query()->create([
                'node_type' => self::NODE_TYPE,
                'node_id' => $lockedNode->getKey(),
                'version_number' => 0,
                'content_hash' => $contentHash,
                'title' => (string) $lockedNode->title,
                'content_html' => $lockedNode->content_html,
                'content_json' => $lockedNode->content_json,
                'plain_text' => $lockedNode->plain_text,
                'word_count' => (int) ($lockedNode->word_count ?? 0),
                'char_count' => (int) ($lockedNode->char_count ?? 0),
                'change_summary' => $summary,
                'created_by' => $userId,
                'created_at' => now(),
            ]);

            return $revision->refresh();
        });
    }

    /**
     * النص المعتمد في البصمة: المحتوى النصي، أو نص HTML المجرد عند غيابه.
     */
    private function resolvePlainText(ContentNode $node): string
    {
        return (string) ($node->plain_text ?? strip_tags((string) $node->content_html));
    }

    /**
     * التحقق من خرق قيد رقم الإصدار الفريد في PostgreSQL.
     */
    private function isVersionNumberCollision(QueryException $exception): bool
    {
        if ((string) ($exception->errorInfo[0] ?? $exception->getCode()) !== '23505') {
            return false;
        }

        $message = (string) ($exception->errorInfo[2] ?? $exception->getMessage());

        return str_contains($message, self::VERSION_UNIQUE_CONSTRAINT)
            || str_contains($message, 'version_number');
    }
}
