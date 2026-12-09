<?php

namespace App\Ai\Tools;

use App\Models\ContentNode;
use App\Models\User;
use App\Services\Ai\AiAuditService;
use App\Services\AiAccessService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Ai\Approvals\Approval;
use Laravel\Ai\Concerns\InteractsWithApprovals;
use Laravel\Ai\Contracts\Approvable;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class UpdateContentNodeTool implements Approvable, Tool
{
    use InteractsWithApprovals;

    public function __construct(
        protected ?User $user = null,
    ) {}

    public function description(): Stringable|string
    {
        return 'تعديل نص أو عنوان فصل/لوحة/مقطع (ContentNode) في الأرشيف. يتطلب موافقة بشرية مسبقة ويحفظ نسخة تاريخية قبل التعديل.';
    }

    protected function needsApproval(Request $request): Approval|bool
    {
        $nodeId = trim((string) ($request['node_id'] ?? ''));
        /** @var ContentNode|null $node */
        $node = $nodeId !== '' ? ContentNode::query()->find($nodeId) : null;

        if ($node !== null && (bool) $node->getAttribute('is_manually_edited')) {
            return Approval::required(
                "تحذير: العقدة «{$node->title}» محررة يدوياً (is_manually_edited=true). الموافقة ستأخذ نسخة احتياطية وتستبدل المحتوى."
            );
        }

        $title = $node !== null ? $node->title : $nodeId;

        return Approval::required("تأكيد تعديل محتوى العقدة «{$title}» وحفظ التغيير في سجل التدقيق.");
    }

    public function handle(Request $request): Stringable|string
    {
        if ($this->user === null) {
            return json_encode(['error' => 'يلزم تسجيل الدخول لتنفيذ التعديلات.'], JSON_UNESCAPED_UNICODE);
        }

        $nodeId = trim((string) ($request['node_id'] ?? ''));
        $newContentHtml = (string) ($request['content_html'] ?? '');
        $newTitle = isset($request['title']) ? trim((string) $request['title']) : null;
        $reason = trim((string) ($request['reason'] ?? 'تحديث مقترح من المساعد الذكي'));

        if ($nodeId === '' || trim($newContentHtml) === '') {
            return json_encode(['error' => 'يجب تمرير node_id والمحتوى الجديد content_html.'], JSON_UNESCAPED_UNICODE);
        }

        /** @var ContentNode|null $node */
        $node = ContentNode::query()->with('entity')->find($nodeId);
        if ($node === null) {
            return json_encode(['error' => 'لم يتم العثور على العقدة المطلوبة.'], JSON_UNESCAPED_UNICODE);
        }

        /** @var Model|null $entity */
        $entity = $node->entity;
        if (! $entity instanceof Model) {
            return json_encode(['error' => 'لم يتم العثور على الكيان المرتبط بالعقدة.'], JSON_UNESCAPED_UNICODE);
        }

        $access = app(AiAccessService::class);
        if (! $access->canEditEntity($this->user, $entity)) {
            return json_encode(['error' => 'غير مصرح لك بتعديل هذه المادة الأرشيفية.'], JSON_UNESCAPED_UNICODE);
        }

        $oldSnapshot = [
            'title' => $node->title,
            'plain_text_excerpt' => Str::limit((string) $node->plain_text, 300),
            'was_manually_edited' => (bool) $node->getAttribute('is_manually_edited'),
        ];

        DB::transaction(function () use ($node, $entity, $newContentHtml, $newTitle, $reason, $oldSnapshot) {
            $node->createVersion('AI Approved Edit: ' . $reason);

            if ($newTitle !== null && $newTitle !== '') {
                $node->title = $newTitle;
            }

            $node->setAttribute('content', $newContentHtml);
            $node->setAttribute('last_editor_id', $this->user->id);
            $node->save();

            app(AiAuditService::class)->logToolExecution(
                user: $this->user,
                entity: $entity,
                activityType: 'ai_node_updated',
                description: "تعديل عقدة المحتوى «{$node->title}» بموافقة بشرية: {$reason}",
                changes: [
                    'node_id' => $node->getAttribute('id'),
                    'before' => $oldSnapshot,
                    'after' => [
                        'title' => $node->title,
                        'plain_text_excerpt' => Str::limit((string) $node->plain_text, 300),
                    ],
                ],
            );
        });

        return json_encode([
            'status' => 'updated',
            'node_id' => $node->getAttribute('id'),
            'title' => $node->title,
            'versions_count' => count($node->versions ?? []),
        ], JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'node_id' => $schema->string()->description('معرّف العقدة UUID المطلوب تعديلها.')->required(),
            'content_html' => $schema->string()->description('المحتوى الجديد بصيغة HTML منسقة.')->required(),
            'title' => $schema->string()->description('عنوان جديد اختياري للعقدة.'),
            'reason' => $schema->string()->description('سبب التعديل الموثق في سجل النسخ والتدقيق.'),
        ];
    }
}
