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

#[Temperature(0.2)]
class EntityCatalogingAgent implements Agent, HasMiddleware, HasStructuredOutput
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
                requiresCuration: true,
            ),
        ];
    }

    public function instructions(): Stringable|string
    {
        return <<<'INSTRUCTIONS'
أنت «مفهرس أرشيف تراثي خبير». مهمتك تحليل عنوان المادة ومقدمتها أو نصها المُرسل، واستخراج بيانات فهرسة دقيقة باللغة العربية الفصحى وفق البنية المطلوبة فقط.
لا تختلق مذهباً أو قرناً غير مستند إلى النص؛ ضع null عندما لا تتوفر قرينة واضحة.
INSTRUCTIONS;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'summary' => $schema->string()
                ->description('ملخص علمي موجز للمادة من 2 إلى 4 جمل بالعربية الفصحى.')
                ->required(),
            'suggested_categories' => $schema->array()
                ->items($schema->string())
                ->description('التصنيفات العلمية الرئيسية المقترحة.')
                ->required(),
            'suggested_topics' => $schema->array()
                ->items($schema->string())
                ->description('الموضوعات الفرعية الدقيقة للمادة.')
                ->required(),
            'suggested_tags' => $schema->array()
                ->items($schema->string())
                ->description('وسوم بحثية مفتاحية مختصرة.')
                ->required(),
            'detected_madhab' => $schema->string()
                ->description('المذهب الفقهي أو العقدي إن ظهر بوضوح في النص.')
                ->nullable(),
            'detected_century' => $schema->string()
                ->description('القرن الهجري أو الميلادي إن ورد أو أمكن استنتاجه بدقة.')
                ->nullable(),
            'confidence' => $schema->string()
                ->enum(['high', 'medium', 'low'])
                ->description('مستوى الثقة في دقة الفهرسة.')
                ->required(),
        ];
    }
}
