<?php

namespace Tests\Feature\Database;

use App\Enums\ContentNodeType;
use App\Enums\ContentStatus;
use App\Enums\EntityType;
use App\Enums\MatnNodeType;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * حارس قيود CHECK على PostgreSQL: كل قيد مرتبط بتعداد تطبيقي يجب أن يطابق قيمه،
 * وكل قيد آخر يحتوي على ARRAY[...] يجب أن يكون مذكوراً باستثناء موثق.
 */
class CheckConstraintEnumTest extends TestCase
{
    use RefreshDatabase;

    /**
     * قيود CHECK المستثناة من المطابقة مع التعدادات، مع سبب عربي موثق لكل استثناء.
     *
     * @var array<string, string>
     */
    private const EXCLUDED_CHECKS = [
        'audios.chk_audios_transcription' => 'قائمة نصية ثابتة لحالة التفريغ الصوتي بلا تعداد تطبيقي.',
        'bookables.chk_bookables_role' => 'قائمة نصية ثابتة لأدوار المساهمين في الكتب بلا تعداد تطبيقي.',
        'bookers.chk_bookers_type' => 'قائمة نصية ثابتة لأنواع المؤلفين والجهات بلا تعداد تطبيقي.',
        'comments.chk_comments_status' => 'قائمة نصية ثابتة لحالة التعليق بلا تعداد تطبيقي.',
        'content_nodes.chk_folio_side' => 'قائمة نصية ثابتة لوجه اللوحة بلا تعداد تطبيقي.',
        'content_nodes.chk_no_section_row' => 'قيد بنيوي سلبي يمنع section/qism (NOT IN) وليس تعداداً تطبيقياً.',
        'content_nodes.chk_transcription_status' => 'قائمة نصية ثابتة لحالة تفريغ عقدة المحتوى بلا تعداد تطبيقي.',
        'knowledge_links.chk_klinks_source_type' => 'قائمة نصية لأنواع morph تتجاوز EntityType (content_node وquran_ayah وmatn_node).',
        'knowledge_links.chk_klinks_target_type' => 'قائمة نصية لأنواع morph تتجاوز EntityType (content_node وquran_ayah وmatn_node).',
        'languages.chk_languages_direction' => 'قائمة نصية ثابتة لاتجاه اللغة (rtl/ltr) بلا تعداد تطبيقي.',
        'manuscripts.chk_manuscripts_completeness' => 'قائمة نصية ثابتة لاكتمال المخطوطة بلا تعداد تطبيقي.',
        'matn_nodes.chk_matn_style' => 'قائمة نصية ثابتة لأسلوب المتن بلا تعداد تطبيقي.',
        'node_redirects.chk_node_redirects_http_status' => 'قائمة عددية ثابتة لرموز HTTP وليست تعداداً نصياً.',
        'notes.chk_notes_highlight_color' => 'قائمة نصية ثابتة لألوان تظليل الملاحظة بلا تعداد تطبيقي.',
        'pending_tree_operations.chk_pending_operation' => 'قائمة نصية ثابتة لعمليات الشجرة بلا تعداد تطبيقي.',
        'pending_tree_operations.chk_pending_status' => 'قائمة نصية ثابتة لحالة عمليات الشجرة بلا تعداد تطبيقي.',
        'quran_ayahs.chk_sajdah_type' => 'قائمة نصية ثابتة لنوع السجدة بلا تعداد تطبيقي.',
        'quran_surahs.chk_quran_surahs_revelation' => 'قائمة نصية ثابتة لنوع الوحي بلا تعداد تطبيقي.',
        'versions.chk_versions_ocr' => 'قائمة نصية ثابتة لحالة OCR بلا تعداد تطبيقي.',
        'videos.chk_videos_transcription' => 'قائمة نصية ثابتة لحالة التفريغ المرئي بلا تعداد تطبيقي.',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('فحوص قيود CHECK متاحة على PostgreSQL فقط.');
        }
    }

    public function test_simple_enum_backed_check_constraints_match_their_enums(): void
    {
        foreach ($this->simpleEnumChecks() as $key => $definition) {
            $clause = $this->checkClause($definition['table'], $definition['constraint']);

            $this->assertNotNull(
                $clause,
                "القيد {$key} غير موجود في information_schema على المخطط public.",
            );

            $actual = $this->quotedArrayValues((string) $clause);

            $this->assertSame(
                $definition['expected'],
                $actual,
                "قيد {$key}: القيم المتوقعة [".implode(', ', $definition['expected']).'] '
                    .'لا تطابق القيم الفعلية ['.implode(', ', $actual).'].',
            );
        }
    }

    public function test_content_node_type_constraint_maps_each_entity_to_its_allowed_types(): void
    {
        $clause = $this->checkClause('content_nodes', 'chk_content_node_type');

        $this->assertNotNull(
            $clause,
            'القيد content_nodes.chk_content_node_type غير موجود في information_schema على المخطط public.',
        );

        $branches = array_values(array_filter(
            preg_split('/\s+OR\s+/i', (string) $clause) ?: [],
            static fn (string $branch): bool => trim($branch) !== '',
        ));

        foreach (EntityType::cases() as $entityType) {
            $branch = null;

            foreach ($branches as $candidate) {
                if (str_contains($candidate, "'{$entityType->value}'")) {
                    $branch = $candidate;

                    break;
                }
            }

            $this->assertNotNull(
                $branch,
                "قيد content_nodes.chk_content_node_type لا يحتوي على فرع لنوع الأصل '{$entityType->value}'.",
            );

            $actual = array_values(array_filter(
                $this->allQuotedValues((string) $branch),
                static fn (string $value): bool => $value !== $entityType->value,
            ));
            sort($actual);

            $expected = array_values(array_unique(ContentNodeType::allowedValuesFor($entityType)));
            sort($expected);

            $this->assertSame(
                $expected,
                $actual,
                "قيد content_nodes.chk_content_node_type، فرع '{$entityType->value}': القيم المتوقعة ["
                    .implode(', ', $expected).'] لا تطابق القيم الفعلية ['.implode(', ', $actual).'].',
            );
        }
    }

    public function test_every_array_check_constraint_is_mapped_or_documented(): void
    {
        $mappedChecks = array_keys($this->simpleEnumChecks());
        $mappedChecks[] = 'content_nodes.chk_content_node_type';

        $unmappedChecks = [];

        foreach ($this->arrayCheckConstraintKeys() as $key) {
            if (in_array($key, $mappedChecks, true)) {
                continue;
            }

            if (array_key_exists($key, self::EXCLUDED_CHECKS)) {
                continue;
            }

            $unmappedChecks[] = $key;
        }

        $this->assertSame(
            [],
            $unmappedChecks,
            'قيود CHECK التالية تحتوي على ARRAY[...] وليست ضمن القيود المرتبطة بالتعدادات '
                .'ولا ضمن الاستثناءات الموثقة: '.implode(', ', $unmappedChecks),
        );
    }

    public function test_documented_check_exclusions_have_reasons(): void
    {
        $missingReasons = [];

        foreach (self::EXCLUDED_CHECKS as $key => $reason) {
            if (trim($reason) === '') {
                $missingReasons[] = $key;
            }
        }

        $this->assertSame(
            [],
            $missingReasons,
            'قيود CHECK المستثناة التالية تفتقر إلى سبب موثق: '.implode(', ', $missingReasons),
        );
    }

    public function test_documented_check_exclusions_reference_existing_constraints(): void
    {
        $actualChecks = $this->arrayCheckConstraintKeys();

        $staleExclusions = array_values(array_diff(
            array_keys(self::EXCLUDED_CHECKS),
            $actualChecks,
        ));

        $this->assertSame(
            [],
            $staleExclusions,
            'قيود CHECK المستثناة التالية لم تعد موجودة في المخطط public: '.implode(', ', $staleExclusions),
        );
    }

    /**
     * القيود البسيطة التي يجب أن تطابق قيم تعدادات التطبيق.
     *
     * @return array<string, array{table: string, constraint: string, expected: list<string>}>
     */
    private function simpleEnumChecks(): array
    {
        return [
            'books.chk_books_status' => $this->enumCheck(
                'books',
                'chk_books_status',
                ContentStatus::forAsset('book'),
            ),
            'manuscripts.chk_manuscripts_status' => $this->enumCheck(
                'manuscripts',
                'chk_manuscripts_status',
                ContentStatus::forAsset('manuscript'),
            ),
            'audios.chk_audios_status' => $this->enumCheck(
                'audios',
                'chk_audios_status',
                ContentStatus::forAsset('audio'),
            ),
            'videos.chk_videos_status' => $this->enumCheck(
                'videos',
                'chk_videos_status',
                ContentStatus::forAsset('video'),
            ),
            'content_nodes.chk_entity_type' => $this->enumCheck(
                'content_nodes',
                'chk_entity_type',
                EntityType::cases(),
            ),
            'versions.chk_versions_type' => $this->enumCheck(
                'versions',
                'chk_versions_type',
                EntityType::cases(),
            ),
            'matn_nodes.chk_matn_node_type' => $this->enumCheck(
                'matn_nodes',
                'chk_matn_node_type',
                MatnNodeType::cases(),
            ),
            'matn_nodes.chk_matn_entity_type' => $this->enumCheck(
                'matn_nodes',
                'chk_matn_entity_type',
                [EntityType::BOOK, EntityType::MANUSCRIPT],
            ),
        ];
    }

    /**
     * @param  array<int, \BackedEnum>  $cases
     * @return array{table: string, constraint: string, expected: list<string>}
     */
    private function enumCheck(string $table, string $constraint, array $cases): array
    {
        $values = array_map(
            static fn (\BackedEnum $case): string => (string) $case->value,
            $cases,
        );

        $values = array_values(array_unique($values));
        sort($values);

        return [
            'table' => $table,
            'constraint' => $constraint,
            'expected' => $values,
        ];
    }

    private function checkClause(string $table, string $constraint): ?string
    {
        $clause = DB::table('information_schema.table_constraints as tc')
            ->join('information_schema.check_constraints as cc', function (JoinClause $join): void {
                $join->on('cc.constraint_schema', '=', 'tc.constraint_schema')
                    ->on('cc.constraint_name', '=', 'tc.constraint_name');
            })
            ->where('tc.table_schema', 'public')
            ->where('tc.table_name', $table)
            ->where('tc.constraint_type', 'CHECK')
            ->where('tc.constraint_name', $constraint)
            ->value('cc.check_clause');

        return is_string($clause) ? $clause : null;
    }

    /**
     * مفاتيح قيود CHECK في المخطط public التي تحتوي على ARRAY[...].
     *
     * نمط LIKE يطابق الصيغتين اللتين ينتجهما PostgreSQL:
     * ANY (ARRAY[...]) وANY ((ARRAY[...])::text[])، وكذلك ALL (ARRAY[...]).
     *
     * @return list<string>
     */
    private function arrayCheckConstraintKeys(): array
    {
        return DB::table('information_schema.table_constraints as tc')
            ->join('information_schema.check_constraints as cc', function (JoinClause $join): void {
                $join->on('cc.constraint_schema', '=', 'tc.constraint_schema')
                    ->on('cc.constraint_name', '=', 'tc.constraint_name');
            })
            ->where('tc.table_schema', 'public')
            ->where('tc.constraint_type', 'CHECK')
            ->where('cc.check_clause', 'like', '%ARRAY[%')
            ->orderBy('tc.table_name')
            ->orderBy('tc.constraint_name')
            ->get(['tc.table_name', 'tc.constraint_name'])
            ->map(
                static fn (object $constraint): string => $constraint->table_name.'.'.$constraint->constraint_name,
            )
            ->values()
            ->all();
    }

    /**
     * يستخرج كل القيم النصية المفردة من تعبير القيد، بلا تكرار ومرتبة.
     *
     * @return list<string>
     */
    private function allQuotedValues(string $checkClause): array
    {
        preg_match_all("/'([^']+)'/", $checkClause, $matches);

        $values = array_values(array_unique($matches[1]));
        sort($values);

        return $values;
    }

    /**
     * يستخرج القيم النصية المفردة من كل مقاطع ARRAY[...] في تعبير القيد، بلا تكرار ومرتبة.
     *
     * @return list<string>
     */
    private function quotedArrayValues(string $checkClause): array
    {
        preg_match_all('/ARRAY\[(.*?)\]/s', $checkClause, $arrays);

        $values = [];

        foreach ($arrays[1] as $arrayContents) {
            preg_match_all("/'([^']+)'/", $arrayContents, $quotedValues);

            $values = array_merge($values, $quotedValues[1]);
        }

        $values = array_values(array_unique($values));
        sort($values);

        return $values;
    }
}
