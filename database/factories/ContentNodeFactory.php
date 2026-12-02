<?php

namespace Database\Factories;

use App\Enums\ContentNodeType;
use App\Models\ContentNode;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @extends Factory<ContentNode>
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
        return $this->state(function (array $attributes) {
            return [
                'entity_type' => 'manuscript',
                'type' => 'folio',
                'folio_side' => $this->faker->randomElement(['a', 'b', 'recto', 'verso']),
                'metadata' => array_merge($attributes['metadata'] ?? [], [
                    'folio_number' => (string) $this->faker->numberBetween(1, 400),
                ]),
            ];
        });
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

    /** نوع عقدة صريح من الأنواع المعتمدة فوق العتبة فقط. */
    public function ofType(string $type): static
    {
        if (ContentNodeType::tryFrom($type) === null) {
            throw new \InvalidArgumentException("Content node type '{$type}' is not a database row type.");
        }

        return $this->state(fn () => ['type' => $type]);
    }

    // ==================== أنواع العُقَد المعجمية ====================

    /** كتاب فرعي (أعلى مستوى في شجرة الكتاب). */
    public function subBook(): static
    {
        return $this->forBook()->state(fn () => ['type' => 'sub-book']);
    }

    /** مجلد. */
    public function volume(): static
    {
        return $this->forBook()->state(fn () => ['type' => 'volume']);
    }

    /** جزء. */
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

    /** لوحة مخطوطة بوجه (a/b). */
    public function folio(): static
    {
        return $this->forManuscript()->state(fn () => [
            'type' => 'folio',
        ]);
    }

    /** صفحة مخطوطة مفردة (ترقيم بالصفحة لا باللوحة). */
    public function page(): static
    {
        return $this->state(function (array $attributes) {
            $metadata = array_merge($attributes['metadata'] ?? [], [
                'page_number' => $this->faker->numberBetween(1, 600),
            ]);
            unset($metadata['folio_number']);

            return [
                'entity_type' => 'manuscript',
                'type' => 'page',
                'folio_side' => null,
                'metadata' => $metadata,
            ];
        });
    }

    /** مقطع صوتي. */
    public function segment(): static
    {
        return $this->forAudio()->state(fn () => ['type' => 'segment']);
    }

    /** مشهد مرئي. */
    public function scene(): static
    {
        return $this->forVideo()->state(fn () => ['type' => 'scene']);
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
    public function forEntity(Model $entity): static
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
