<?php

namespace App\Ai\Tools;

use App\Models\Audio;
use App\Models\Book;
use App\Models\Entity;
use App\Models\Manuscript;
use App\Models\User;
use App\Models\Video;
use App\Services\Ai\AiAuditService;
use App\Services\AiAccessService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Approvals\Approval;
use Laravel\Ai\Concerns\InteractsWithApprovals;
use Laravel\Ai\Contracts\Approvable;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class UpdateEntityStatusTool implements Approvable, Tool
{
    use InteractsWithApprovals;

    public function __construct(
        protected ?User $user = null,
    ) {}

    public function description(): Stringable|string
    {
        return 'تحديث حالة النشر أو التحقيق لكيان أرشيفي (كتاب، مخطوطة، صوت، فيديو). يتطلب موافقة بشرية مسبقة.';
    }

    protected function needsApproval(Request $request): Approval|bool
    {
        $type = (string) ($request['entity_type'] ?? '');
        $slug = (string) ($request['entity_slug'] ?? '');
        $newStatus = (string) ($request['status'] ?? '');

        return Approval::required("تأكيد تغيير حالة ({$type}: {$slug}) إلى «{$newStatus}».");
    }

    public function handle(Request $request): Stringable|string
    {
        if ($this->user === null) {
            return json_encode(['error' => 'يلزم تسجيل الدخول لتغيير حالة الكيان.'], JSON_UNESCAPED_UNICODE);
        }

        $type = strtolower(trim((string) ($request['entity_type'] ?? '')));
        $slug = trim((string) ($request['entity_slug'] ?? ''));
        $newStatus = strtolower(trim((string) ($request['status'] ?? '')));
        $reason = trim((string) ($request['reason'] ?? 'تحديث حالة الكيان عبر المساعد'));

        $config = match ($type) {
            'book' => [Book::class, ['draft', 'transcribed', 'verified', 'revised', 'curriculum', 'scholarly', 'published']],
            'manuscript' => [Manuscript::class, ['draft', 'typeset', 'collated', 'edited', 'published']],
            'audio' => [Audio::class, ['draft', 'transcribed', 'verified', 'revised', 'curriculum', 'published']],
            'video' => [Video::class, ['draft', 'transcribed', 'verified', 'revised', 'curriculum', 'published']],
            default => null,
        };

        if ($config === null || $slug === '' || ! in_array($newStatus, $config[1], true)) {
            return json_encode(['error' => 'نوع الكيان أو الحالة الجديدة غير صالحة.'], JSON_UNESCAPED_UNICODE);
        }

        /** @var Entity|null $entity */
        $entity = $config[0]::query()->where('slug', $slug)->first();
        if ($entity === null) {
            return json_encode(['error' => 'لم يتم العثور على الكيان المطلوب.'], JSON_UNESCAPED_UNICODE);
        }

        $access = app(AiAccessService::class);
        $authorized = $newStatus === 'published'
            ? $access->canPublishEntity($this->user, $entity)
            : $access->canEditEntity($this->user, $entity);

        if (! $authorized) {
            return json_encode(['error' => 'غير مصرح لك بتعيين هذه الحالة (النشر محصور برئيس التحرير والمدير العام).'], JSON_UNESCAPED_UNICODE);
        }

        $oldStatus = (string) $entity->getAttribute('status');

        DB::transaction(function () use ($entity, $newStatus, $oldStatus, $reason) {
            $entity->setAttribute('status', $newStatus);
            $entity->save();

            app(AiAuditService::class)->logToolExecution(
                user: $this->user,
                entity: $entity,
                activityType: 'ai_entity_status_changed',
                description: "تغيير حالة «{$entity->title}» من {$oldStatus} إلى {$newStatus}: {$reason}",
                changes: [
                    'before' => ['status' => $oldStatus],
                    'after' => ['status' => $newStatus],
                    'reason' => $reason,
                ],
            );
        });

        return json_encode([
            'status' => 'updated',
            'entity_slug' => $entity->slug,
            'previous_status' => $oldStatus,
            'new_status' => $newStatus,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'entity_type' => $schema->string()->description('نوع الكيان: book أو manuscript أو audio أو video.')->required(),
            'entity_slug' => $schema->string()->description('الـ slug الخاص بالكيان.')->required(),
            'status' => $schema->string()->description('الحالة الجديدة المطلوبة.')->required(),
            'reason' => $schema->string()->description('مبرر تغيير الحالة للتوثيق في سجل التدقيق.'),
        ];
    }
}
