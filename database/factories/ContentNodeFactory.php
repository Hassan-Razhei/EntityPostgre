<?php

namespace Database\Factories;

use App\Models\ContentNode;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ContentNode>
 */
class ContentNodeFactory extends Factory
{
    protected $model = ContentNode::class;

    /**
     * الحالة الافتراضية: عقدة كتاب من نوع فصل، مع احترام قيود الفحص في المخطط.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = $this->faker->unique()->realText(20);
        $plain = $this->faker->realText(200);

        return [
            'entity_type' => 'book',
            'entity_id' => (string) Str::uuid(),
            'parent_id' => null,
            'depth' => 0,
            'is_leaf' => false,
            'type' => 'chapter',
            'title' => $title,
            'slug' => Str::slug($title).'-'.$this->faker->unique()->numberBetween(1, 999999),
            'order' => 0,
            'folio_number' => null,
            'folio_side' => null,
            'page_number' => null,
            'start_ms' => null,
            'end_ms' => null,
            'word_count' => str_word_count($plain),
            'char_count' => mb_strlen($plain),
            'reading_time_minutes' => 0,
            'content_hash' => hash('sha256', $plain),
            'content_html' => '<p>'.e($plain).'</p>',
            'plain_text' => $plain,
            'content_json' => [
                'type' => 'doc',
                'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $plain]]],
                ],
            ],
            'metadata' => [],
            'transcription_status' => 'draft',
            'is_manually_edited' => false,
            'last_editor_id' => null,
        ];
    }

    /** عقدة تابعة لكل كتاب. */
    public function forBook(): static
    {
        return $this->state(fn () => [
            'entity_type' => 'book',
            'type' => 'chapter',
            'folio_number' => null,
            'folio_side' => null,
            'page_number' => null,
        ]);
    }

    /** عقدة مخطوط: لوحة بوجه (a/b) بدلاً من صفحة. */
    public function forManuscript(): static
    {
        return $this->state(fn () => [
            'entity_type' => 'manuscript',
            'type' => 'folio',
            'folio_number' => $this->faker->numberBetween(1, 400),
            'folio_side' => $this->faker->randomElement(['a', 'b', 'recto', 'verso']),
            'page_number' => null,
        ]);
    }

    /** مقطع صوتي على خط زمني صحيح (start_ms <= end_ms). */
    public function forAudio(): static
    {
        return $this->state(function () {
            $start = $this->faker->numberBetween(0, 3_600_000);

            return [
                'entity_type' => 'audio',
                'type' => 'segment',
                'folio_number' => null,
                'folio_side' => null,
                'page_number' => null,
                'start_ms' => $start,
                'end_ms' => $start + $this->faker->numberBetween(1_000, 600_000),
            ];
        });
    }

    /** مقطع مرئي على خط زمني صحيح. */
    public function forVideo(): static
    {
        return $this->state(function () {
            $start = $this->faker->numberBetween(0, 3_600_000);

            return [
                'entity_type' => 'video',
                'type' => 'scene',
                'folio_number' => null,
                'folio_side' => null,
                'page_number' => null,
                'start_ms' => $start,
                'end_ms' => $start + $this->faker->numberBetween(1_000, 600_000),
            ];
        });
    }

    /** نوع عقدة صريح (يمنع section/qism وpage للكتاب وفق قيود المخطط). */
    public function ofType(string $type): static
    {
        return $this->state(fn () => ['type' => $type]);
    }

    // ==================== أنواع العُقَد المعجمية ====================

    /** كتاب فرعي (أعلى مستوى في شجرة الكتاب). */
    public function subBook(): static
    {
        return $this->forBook()->state(fn () => ['type' => 'sub-book']);
    }

    /** مجلد أو جزء. */
    public function part(): static
    {
        return $this->forBook()->state(fn () => ['type' => 'part']);
    }

    /** باب. */
    public function bab(): static
    {
        return $this->forBook()->state(fn () => ['type' => 'bab']);
    }

    /** فصل (الحد الأعلى لعتبة التفكيك في الكتاب). */
    public function chapter(): static
    {
        return $this->forBook()->state(fn () => ['type' => 'chapter']);
    }

    /** علامة كسر صفحة داخل شجرة الكتاب (لا سطر page). */
    public function pageBreakAnchor(): static
    {
        return $this->forBook()->state(fn () => [
            'type' => 'page_break_anchor',
            'page_number' => $this->faker->numberBetween(1, 500),
        ]);
    }

    /** عقدة اقتباس آية: تربط بمعرّف آية قائم دون اختلاق نص. */
    public function ayahQuote(?int $quranAyahId = null): static
    {
        return $this->forBook()->state(fn () => [
            'type' => 'ayah_quote',
            'metadata' => array_filter([
                'quran_ayah_id' => $quranAyahId,
                'reference' => 'urn:entity:quran:ayah:'.($quranAyahId ?? 'غير محدد'),
            ], fn ($v) => $v !== null),
        ]);
    }

    /** عقدة اقتباس نص حديثي. */
    public function hadithQuote(): static
    {
        return $this->forBook()->state(fn () => [
            'type' => 'hadith_quote',
            'metadata' => ['reference' => 'حديث مشهور — يُستكمل من المصدر'],
        ]);
    }

    /** اقتباس نصي عام من مصدر مذكور. */
    public function quote(): static
    {
        return $this->forBook()->state(fn () => [
            'type' => 'quote',
            'metadata' => ['source' => 'مصدر تجريبي'],
        ]);
    }

    /** عقدة ابن داخل عقدة أب. */
    public function childOf(ContentNode $parent): static
    {
        return $this->state(fn () => [
            'entity_type' => $parent->entity_type,
            'entity_id' => $parent->entity_id,
            'parent_id' => $parent->getKey(),
            'depth' => (int) $parent->depth + 1,
        ]);
    }

    /** ربط العقدة بأصل قائم بدل UUID عشوائي. */
    public function forEntity(\Illuminate\Database\Eloquent\Model $entity): static
    {
        return $this->state(fn () => [
            'entity_type' => $entity->getMorphClass(),
            'entity_id' => $entity->getKey(),
        ]);
    }

    /** عقدة معلّمة كمحرَّرة يدوياً. */
    public function manuallyEdited(): static
    {
        return $this->state(fn () => ['is_manually_edited' => true]);
    }

    /** عقدة محذوفة ناعماً. */
    public function trashed(): static
    {
        return $this->state(fn () => ['deleted_at' => now()]);
    }
}
