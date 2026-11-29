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
