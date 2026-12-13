<?php

namespace Tests\Feature\Database;

use Tests\TestCase;

/**
 * حارس تسمية ملفات الترحيل: نمط الطابع الزمني، وعدم تكراره، ولاحقة الاسم بحسب محتوى الملف.
 */
class MigrationNamingTest extends TestCase
{
    /**
     * النمط المعتمد لأسماء ملفات الترحيل.
     */
    private const FILENAME_PATTERN = '/^\d{4}_\d{2}_\d{2}_\d{6}_[a-z0-9_]+\.php$/';

    /**
     * الطابع الزمني الذي يميّز كل ترحيل (YYYY_MM_DD_HHMMSS).
     */
    private const TIMESTAMP_PATTERN = '/^(\d{4}_\d{2}_\d{2}_\d{6})_/';

    /**
     * نمط ملفات الترحيل التي تنشئ كياناً جديداً (create_*).
     */
    private const CREATE_MIGRATION_PATTERN = '/^\d{4}_\d{2}_\d{2}_\d{6}_create_/';

    /**
     * اللواحق المسموحة لملفات الترحيل التي لا تنشئ جداول.
     *
     * @var list<string>
     */
    private const NON_TABLE_SUFFIXES = [
        '_extensions.php',
        '_functions.php',
        '_worker_function.php',
    ];

    public function test_migration_filenames_follow_the_expected_pattern(): void
    {
        $migrations = $this->migrationFilenames();

        $this->assertNotEmpty(
            $migrations,
            'لم يتم العثور على أي ملفات ترحيل في database/migrations.',
        );

        $invalid = array_values(array_filter(
            $migrations,
            static fn (string $filename): bool => preg_match(self::FILENAME_PATTERN, $filename) !== 1,
        ));

        $this->assertSame(
            [],
            $invalid,
            'ملفات الترحيل التالية لا تتبع نمط التسمية YYYY_MM_DD_HHMMSS_<الاسم>.php: '.implode(', ', $invalid),
        );
    }

    public function test_migration_timestamps_are_unique(): void
    {
        $migrationsByTimestamp = [];

        foreach ($this->migrationFilenames() as $filename) {
            if (preg_match(self::TIMESTAMP_PATTERN, $filename, $matches) !== 1) {
                continue;
            }

            $migrationsByTimestamp[$matches[1]][] = $filename;
        }

        $duplicates = array_filter(
            $migrationsByTimestamp,
            static fn (array $filenames): bool => count($filenames) > 1,
        );

        $duplicateDetails = [];

        foreach ($duplicates as $timestamp => $filenames) {
            $duplicateDetails[] = $timestamp.' => '.implode(', ', $filenames);
        }

        $this->assertSame(
            [],
            $duplicateDetails,
            'ملفات الترحيل التالية تشترك في الطابع الزمني نفسه (YYYY_MM_DD_HHMMSS): '
                .implode(' | ', $duplicateDetails),
        );
    }

    public function test_migrations_that_create_tables_end_with_the_table_suffix(): void
    {
        $invalid = [];

        foreach ($this->migrationFilenames() as $filename) {
            if (! str_contains($this->migrationContents($filename), 'Schema::create(')) {
                continue;
            }

            if (! str_ends_with($filename, '_table.php')) {
                $invalid[] = $filename;
            }
        }

        $this->assertSame(
            [],
            $invalid,
            'ملفات الترحيل التالية تحتوي على Schema::create ويجب أن ينتهي اسم كل منها بـ _table.php: '
                .implode(', ', $invalid),
        );
    }

    public function test_create_migrations_without_table_creation_end_with_an_allowed_suffix(): void
    {
        $invalid = [];

        foreach ($this->migrationFilenames() as $filename) {
            if (preg_match(self::CREATE_MIGRATION_PATTERN, $filename) !== 1) {
                continue;
            }

            if (str_contains($this->migrationContents($filename), 'Schema::create(')) {
                continue;
            }

            $hasAllowedSuffix = false;

            foreach (self::NON_TABLE_SUFFIXES as $suffix) {
                if (str_ends_with($filename, $suffix)) {
                    $hasAllowedSuffix = true;

                    break;
                }
            }

            if (! $hasAllowedSuffix) {
                $invalid[] = $filename;
            }
        }

        $this->assertSame(
            [],
            $invalid,
            'ملفات الترحيل التالية تبدأ بـ create_ ولا تحتوي على Schema::create ويجب أن ينتهي اسم كل منها بأحد اللواحق ['
                .implode(', ', self::NON_TABLE_SUFFIXES).']: '.implode(', ', $invalid),
        );
    }

    /**
     * أسماء ملفات الترحيل مرتبة كما يعيدها glob.
     *
     * @return list<string>
     */
    private function migrationFilenames(): array
    {
        $paths = glob(database_path('migrations/*.php')) ?: [];

        return array_map(
            static fn (string $path): string => basename($path),
            $paths,
        );
    }

    private function migrationContents(string $filename): string
    {
        return (string) file_get_contents(database_path('migrations/'.$filename));
    }
}
