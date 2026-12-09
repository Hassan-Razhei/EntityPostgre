<?php

namespace Tests\Feature\ContentNodes;

use App\Enums\ContentNodeType;
use App\Enums\EditorNodeType;
use App\Enums\MatnNodeType;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MatnNodeTypeConstraintTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * الأنواع المسموحة كأسطر في matn_nodes وفق MatnNodeType.
     *
     * @var list<string>
     */
    private const VALID_TYPES = ['sub-book', 'bab', 'fasl', 'matn_sentence', 'matn_bayt'];

    /**
     * كل نوع صحيح يجب أن يُقبل، والقائمة يجب أن تطابق التعداد حرفياً.
     */
    public function test_accepts_every_valid_matn_node_type(): void
    {
        $this->assertSame(
            self::VALID_TYPES,
            array_map(fn (MatnNodeType $type) => $type->value, MatnNodeType::cases()),
            'قائمة MatnNodeType لا تطابق قيد chk_matn_node_type.'
        );

        $insertedIds = [];

        foreach (self::VALID_TYPES as $type) {
            $id = (string) Str::uuid();

            DB::table('matn_nodes')->insert([
                'id' => $id,
                'matn_entity_type' => 'book',
                'matn_entity_id' => (string) Str::uuid(),
                'type' => $type,
                'content_json' => json_encode(['type' => 'doc', 'content' => []], JSON_THROW_ON_ERROR),
                'plain_text' => "نص {$type}",
            ]);

            $insertedIds[] = $id;
        }

        $this->assertSame(5, count($insertedIds));
        $this->assertSame(
            count($insertedIds),
            DB::table('matn_nodes')->whereIn('id', $insertedIds)->count()
        );
    }

    /**
     * كل نوع خارج قائمة المتون يجب أن يرفضه قيد chk_matn_node_type.
     *
     * يُستخدم Savepoint عبر DB::transaction المتداخل كي لا تُفسد المعاملة عند رفض CHECK.
     */
    public function test_rejects_every_invalid_matn_node_type(): void
    {
        $invalidTypes = array_values(array_unique(array_merge(
            array_map(fn (ContentNodeType $type) => $type->value, ContentNodeType::cases()),
            array_map(fn (EditorNodeType $type) => $type->value, EditorNodeType::cases()),
            ['ayah', 'sentence', 'bayt'],
        )));

        $invalidTypes = array_values(array_diff($invalidTypes, self::VALID_TYPES));

        $attemptedIds = [];

        foreach ($invalidTypes as $type) {
            $attemptedId = (string) Str::uuid();
            $attemptedIds[] = $attemptedId;

            try {
                DB::transaction(function () use ($attemptedId, $type): void {
                    DB::table('matn_nodes')->insert([
                        'id' => $attemptedId,
                        'matn_entity_type' => 'book',
                        'matn_entity_id' => (string) Str::uuid(),
                        'type' => $type,
                        'content_json' => json_encode(['type' => 'doc', 'content' => []], JSON_THROW_ON_ERROR),
                        'plain_text' => "نص مرفوض {$type}",
                    ]);
                });
            } catch (QueryException $exception) {
                $this->assertSame(
                    '23514',
                    (string) $exception->getCode(),
                    "نوع الرفض غير متوقع للنوع {$type}: {$exception->getMessage()}"
                );
                $this->assertStringContainsString(
                    'chk_matn_node_type',
                    $exception->getMessage(),
                    "لم يُرفض النوع {$type} بقيد chk_matn_node_type."
                );

                continue;
            }

            $this->fail("قُبل النوع غير الصحيح {$type} في matn_nodes.");
        }

        $this->assertSame(0, DB::table('matn_nodes')->whereIn('id', $attemptedIds)->count());
    }
}
