<?php

namespace App\Ai\Agents;

use App\Ai\Concerns\AcceptsAiContext;
use App\Ai\Middleware\EnforceAiAccessMiddleware;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

#[Temperature(0.1)]
class HeritageTextStructuringAgent implements Agent, HasMiddleware, HasStructuredOutput
{
    use AcceptsAiContext, Promptable;

    public function __construct(
        protected ?User $actor = null,
        protected ?Model $entity = null,
    ) {}

    public function middleware(): array
    {
        return [
            new EnforceAiAccessMiddleware(
                user: $this->actor,
                entity: $this->entity,
                requiresStudio: true,
            ),
        ];
    }

    public function instructions(): Stringable|string
    {
        return <<<'INSTRUCTIONS'
أنت «محقق ومنسق نصوص تراثية» لمحرر Tiptap. مهمتك تقسيم النص المُرسل إلى كتل بنيوية دقيقة دون تغيير ألفاظ المتن الأصلي أو تحريف الآيات والأشعار.
استخدم الأنواع المعتمدة حصراً: heading, paragraph, quranicVerse, heritagePoetry, scholarlyFootnote.
INSTRUCTIONS;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'blocks' => $schema->array()
                ->items($schema->object([
                    'type' => $schema->string()
                        ->enum(['heading', 'paragraph', 'quranicVerse', 'heritagePoetry', 'scholarlyFootnote'])
                        ->required(),
                    'text' => $schema->string()
                        ->description('نص الكتلة الأصلي.')
                        ->required(),
                    'level' => $schema->integer()
                        ->description('مستوى العنوان (1 إلى 3) عند type=heading.')
                        ->nullable(),
                    'surah' => $schema->string()
                        ->description('اسم السورة عند type=quranicVerse إن عُرف.')
                        ->nullable(),
                    'ayah' => $schema->string()
                        ->description('رقم الآية عند type=quranicVerse إن عُرف.')
                        ->nullable(),
                    'sadr' => $schema->string()
                        ->description('الشطر الأول عند type=heritagePoetry.')
                        ->nullable(),
                    'ajuz' => $schema->string()
                        ->description('الشطر الثاني عند type=heritagePoetry.')
                        ->nullable(),
                    'poet' => $schema->string()
                        ->description('اسم الشاعر عند type=heritagePoetry إن وُجد.')
                        ->nullable(),
                ]))
                ->description('قائمة الكتل المرتبة المتوافقة مع محرر Tiptap.')
                ->required(),
        ];
    }
}
