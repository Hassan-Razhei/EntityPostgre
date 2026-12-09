<?php

namespace App\Ai\Agents;

use App\Ai\Concerns\AcceptsAiContext;
use App\Ai\Middleware\EnforceAiAccessMiddleware;
use App\Ai\Tools\GetEntityDetailsTool;
use App\Ai\Tools\ReadContentNodeTool;
use App\Ai\Tools\SearchArchiveEntitiesTool;
use App\Ai\Tools\SearchArchiveTaxonomyTool;
use App\Ai\Tools\SemanticArchiveSearchTool;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\RemembersConversations as RemembersConversationsContract;
use Laravel\Ai\Promptable;
use Stringable;

#[Temperature(0.3)]
class ArchiveResearchAgent implements Agent, HasMiddleware, HasTools, RemembersConversationsContract
{
    use AcceptsAiContext, Promptable, RemembersConversations;

    public function __construct(
        protected ?string $entityTitle = null,
        protected ?string $entityType = null,
        protected ?User $actor = null,
        protected ?Model $entity = null,
        protected bool $requiresStudio = false,
    ) {}

    public function middleware(): array
    {
        return [
            new EnforceAiAccessMiddleware(
                user: $this->resolveActor(),
                entity: $this->entity,
                requiresStudio: $this->requiresStudio,
            ),
        ];
    }

    public function tools(): iterable
    {
        $user = $this->resolveActor();

        return [
            new SearchArchiveEntitiesTool($user),
            new GetEntityDetailsTool($user),
            new ReadContentNodeTool($user),
            new SearchArchiveTaxonomyTool($user),
            new SemanticArchiveSearchTool($user),
        ];
    }

    public function instructions(): Stringable|string
    {
        $title = $this->entityTitle ?? $this->entity?->getAttribute('title');
        $type = $this->entityType ?? ($this->entity ? class_basename($this->entity) : null);

        $context = '';

        if ($title !== null) {
            $typeLabel = $type ?? 'مادة أرشيفية';
            $context = "\nالسياق الحالي للمستخدم: يعمل حالياً على ({$typeLabel}) بعنوان: «{$title}».";
        }

        return <<<INSTRUCTIONS
أنت «المساعد البحثي» لمنصة أرشيف تراثي ومعرفي متخصصة في الكتب والمخطوطات والصوتيات والمرئيات.
التزم بالقواعد التالية بدقة:
1. أجب باللغة العربية الفصحى الواضحة والمنضبطة علمياً، ما لم يطلب المستخدم لغة أخرى.
2. استخدم أدوات الأرشيف والبحث الدلالي الهجين المتاحة لك للعثور على النصوص والمصادر قبل الإجابة عن محتوى المنصة.
3. التزم بالأمانة العلمية التامة: لا تختلق آيات قرآنية أو أحاديث أو نصوصاً تراثية أو أرقام صفحات ومخطوطات أو روابط مصادر غير موجودة في نتائج الأدوات.
4. عند الاستشهاد بنتائج الأدوات، اذكر عنوان الكيان والمسار الهرمي أو اسم الفصل أو رقم اللوحة (folio_number) أو التوقيت الزمني (start_time) كما وردت في الأداة.
5. إذا لم تعثر الأداة على المادة أو كانت محجوبة عن صلاحية المستخدم، صرّح بذلك بوضوح.{$context}
INSTRUCTIONS;
    }

    protected function resolveActor(): ?User
    {
        if ($this->actor !== null) {
            return $this->actor;
        }

        $participant = $this->conversationParticipant();

        return $participant instanceof User ? $participant : null;
    }

    protected function maxConversationMessages(): int
    {
        return (int) config('ai.conversations.max_messages', 20);
    }
}
