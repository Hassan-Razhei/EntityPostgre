<?php

namespace App\Services\Quran;

use App\Models\QuranAyah;
use App\Models\QuranSurah;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use SimpleXMLElement;

/**
 * استيراد النص القرآني وبياناته البنيوية من ملفات Tanzil الخام.
 *
 * الملفات مصدر بذر فقط؛ بعد الاستيراد تصبح قاعدة البيانات هي المصدر.
 *
 * @phpstan-type AyahRow array{
 *     id: int,
 *     surah_id: int,
 *     ayah_number: int,
 *     juz: int,
 *     hizb: int,
 *     rub: int,
 *     page: int,
 *     manzil: int,
 *     sajdah_type: string|null,
 *     text_uthmani: string,
 *     text_imlaei: string,
 *     content_json: string,
 *     metadata: string
 * }
 */
class QuranDataImporter
{
    private const EXPECTED_SURAHS = 114;

    private const EXPECTED_AYAHS = 6236;

    private const EXPECTED_SAJDAS = 15;

    /**
     * التحقق من المصدر دون كتابة إلى قاعدة البيانات.
     *
     * @return array{surahs: int, ayahs: int, sajdahs: int}
     */
    public function check(string $sourcePath): array
    {
        return $this->prepare($sourcePath)['counts'];
    }

    /**
     * استيراد المصدر إلى quran_surahs وquran_ayahs.
     *
     * @return array{surahs: int, ayahs: int, sajdahs: int}
     */
    public function import(string $sourcePath): array
    {
        $data = $this->prepare($sourcePath);

        DB::transaction(function () use ($data): void {
            foreach (array_chunk($data['surahs'], 500) as $chunk) {
                QuranSurah::upsert(
                    $chunk,
                    ['id'],
                    ['order_index', 'name_arabic', 'name_english', 'revelation_type', 'ayahs_count'],
                );
            }

            foreach (array_chunk($data['ayahs'], 500) as $chunk) {
                QuranAyah::upsert(
                    $chunk,
                    ['id'],
                    [
                        'surah_id',
                        'ayah_number',
                        'juz',
                        'hizb',
                        'rub',
                        'page',
                        'manzil',
                        'sajdah_type',
                        'text_uthmani',
                        'text_imlaei',
                        'content_json',
                        'metadata',
                    ],
                );
            }
        });

        return $data['counts'];
    }

    /**
     * @return array{
     *     surahs: list<array{id: int, order_index: int, name_arabic: string, name_english: string, revelation_type: string, ayahs_count: int}>,
     *     ayahs: list<AyahRow>,
     *     counts: array{surahs: int, ayahs: int, sajdahs: int}
     * }
     */
    private function prepare(string $sourcePath): array
    {
        $base = rtrim($sourcePath, DIRECTORY_SEPARATOR);

        $uthmani = $this->parseTextFile($base.'/quran-uthmani.txt');
        $simple = $this->parseTextFile($base.'/quran-simple.txt');
        $metadata = $this->parseMetadata($base.'/quran-data.xml');

        $this->assertSameKeys($uthmani, $simple);

        $surahRows = [];
        $surahAyahCounts = [];

        foreach ($metadata['surahs'] as $surah) {
            $surahRows[] = [
                'id' => $surah['index'],
                'order_index' => $surah['index'],
                'name_arabic' => $surah['name_arabic'],
                'name_english' => $surah['name_english'],
                'revelation_type' => $surah['revelation_type'],
                'ayahs_count' => $surah['ayahs_count'],
            ];
        }

        $ayahRows = [];
        $sajdahCount = 0;
        $id = 1;

        foreach ($uthmani as $key => $row) {
            $surahId = $row['surah'];
            $ayahNumber = $row['ayah'];

            if (! isset($metadata['surahs'][$surahId])) {
                throw new RuntimeException("آية تشير إلى سورة غير معروفة: {$key}");
            }

            $imlaei = $simple[$key]['text'];

            if ($row['text'] === '' || $imlaei === '') {
                throw new RuntimeException("نص فارغ في الآية: {$key}");
            }

            $juz = $this->lastStart($metadata['juz_starts'], $surahId, $ayahNumber);
            $rub = $this->lastStart($metadata['quarter_starts'], $surahId, $ayahNumber);
            $manzil = $this->lastStart($metadata['manzil_starts'], $surahId, $ayahNumber);
            $page = $this->lastStart($metadata['page_starts'], $surahId, $ayahNumber);
            $sajdahType = $metadata['sajdas'][$key] ?? null;

            $this->assertRanges($key, $juz, $rub, $manzil, $page, $sajdahType);

            if ($sajdahType !== null) {
                $sajdahCount++;
            }

            $ayahRows[] = [
                'id' => $id,
                'surah_id' => $surahId,
                'ayah_number' => $ayahNumber,
                'juz' => $juz,
                'hizb' => intdiv($rub - 1, 4) + 1,
                'rub' => $rub,
                'page' => $page,
                'manzil' => $manzil,
                'sajdah_type' => $sajdahType,
                'text_uthmani' => $row['text'],
                'text_imlaei' => $imlaei,
                'content_json' => json_encode(['type' => 'doc', 'content' => []], JSON_THROW_ON_ERROR),
                'metadata' => json_encode([], JSON_THROW_ON_ERROR),
            ];

            $surahAyahCounts[$surahId] = ($surahAyahCounts[$surahId] ?? 0) + 1;
            $id++;
        }

        if ($id !== self::EXPECTED_AYAHS + 1) {
            throw new RuntimeException('عدد الآيات غير متوقع: '.($id - 1));
        }

        if ($sajdahCount !== self::EXPECTED_SAJDAS) {
            throw new RuntimeException("عدد السجدات غير متوقع: {$sajdahCount}");
        }

        foreach ($metadata['surahs'] as $surah) {
            $actual = $surahAyahCounts[$surah['index']] ?? 0;

            if ($actual !== $surah['ayahs_count']) {
                throw new RuntimeException(
                    "عدد آيات السورة {$surah['index']} غير مطابق: {$actual} بدل {$surah['ayahs_count']}",
                );
            }
        }

        return [
            'surahs' => $surahRows,
            'ayahs' => $ayahRows,
            'counts' => [
                'surahs' => count($surahRows),
                'ayahs' => count($ayahRows),
                'sajdahs' => $sajdahCount,
            ],
        ];
    }

    /**
     * @return array<string, array{surah: int, ayah: int, text: string}>
     */
    private function parseTextFile(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("ملف المصدر غير موجود: {$path}");
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES);

        if ($lines === false) {
            throw new RuntimeException("تعذر قراءة ملف المصدر: {$path}");
        }

        $rows = [];

        foreach ($lines as $line) {
            $line = rtrim($line, "\r");

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $parts = explode('|', $line, 3);

            if (count($parts) !== 3) {
                throw new RuntimeException("سطر غير صالح في {$path}: {$line}");
            }

            [$surah, $ayah, $text] = $parts;

            if (! ctype_digit($surah) || ! ctype_digit($ayah)) {
                throw new RuntimeException("رقم سورة أو آية غير صالح في {$path}: {$line}");
            }

            $surah = (int) $surah;
            $ayah = (int) $ayah;

            if ($text === '') {
                throw new RuntimeException("نص فارغ في {$path}: {$surah}:{$ayah}");
            }

            $key = $surah.':'.$ayah;

            if (isset($rows[$key])) {
                throw new RuntimeException("آية مكررة في {$path}: {$key}");
            }

            $rows[$key] = [
                'surah' => $surah,
                'ayah' => $ayah,
                'text' => $text,
            ];
        }

        if (count($rows) !== self::EXPECTED_AYAHS) {
            throw new RuntimeException(
                "عدد الآيات في {$path} غير متوقع: ".count($rows),
            );
        }

        return $rows;
    }

    /**
     * @return array{
     *     surahs: array<int, array{index: int, ayahs_count: int, name_arabic: string, name_english: string, revelation_type: string}>,
     *     juz_starts: list<array{index: int, surah: int, ayah: int}>,
     *     quarter_starts: list<array{index: int, surah: int, ayah: int}>,
     *     manzil_starts: list<array{index: int, surah: int, ayah: int}>,
     *     page_starts: list<array{index: int, surah: int, ayah: int}>,
     *     sajdas: array<string, string>
     * }
     */
    private function parseMetadata(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("ملف البيانات غير موجود: {$path}");
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_file($path);
        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $xml instanceof SimpleXMLElement) {
            $message = $errors === [] ? 'ملف XML غير صالح.' : trim($errors[0]->message);

            throw new RuntimeException("تعذر قراءة {$path}: {$message}");
        }

        $surahs = [];

        foreach ($xml->suras->sura as $sura) {
            $index = (int) $sura['index'];
            $type = strtolower((string) $sura['type']);

            if (! in_array($type, ['meccan', 'medinan'], true)) {
                throw new RuntimeException("نوع نزول غير معروف للسورة {$index}: {$type}");
            }

            $surahs[$index] = [
                'index' => $index,
                'ayahs_count' => (int) $sura['ayas'],
                'name_arabic' => (string) $sura['name'],
                'name_english' => (string) $sura['tname'],
                'revelation_type' => $type,
            ];
        }

        $juzStarts = $this->parseStarts($xml->juzs->juz);
        $quarterStarts = $this->parseStarts($xml->hizbs->quarter);
        $manzilStarts = $this->parseStarts($xml->manzils->manzil);
        $pageStarts = $this->parseStarts($xml->pages->page);

        $sajdas = [];

        foreach ($xml->sajdas->sajda as $sajda) {
            $key = (int) $sajda['sura'].':'.(int) $sajda['aya'];
            $type = (string) $sajda['type'];

            if (! in_array($type, ['recommended', 'obligatory'], true)) {
                throw new RuntimeException("نوع سجدة غير معروف: {$type}");
            }

            $sajdas[$key] = $type;
        }

        if (count($surahs) !== self::EXPECTED_SURAHS) {
            throw new RuntimeException('عدد السور غير متوقع: '.count($surahs));
        }

        if (count($juzStarts) !== 30) {
            throw new RuntimeException('عدد الأجزاء غير متوقع: '.count($juzStarts));
        }

        if (count($quarterStarts) !== 240) {
            throw new RuntimeException('عدد أرباع الأحزاب غير متوقع: '.count($quarterStarts));
        }

        if (count($manzilStarts) !== 7) {
            throw new RuntimeException('عدد المنازل غير متوقع: '.count($manzilStarts));
        }

        if (count($pageStarts) !== 604) {
            throw new RuntimeException('عدد الصفحات غير متوقع: '.count($pageStarts));
        }

        if (count($sajdas) !== self::EXPECTED_SAJDAS) {
            throw new RuntimeException('عدد السجدات غير متوقع: '.count($sajdas));
        }

        $totalAyahs = array_sum(array_column($surahs, 'ayahs_count'));

        if ($totalAyahs !== self::EXPECTED_AYAHS) {
            throw new RuntimeException("مجموع الآيات غير متوقع: {$totalAyahs}");
        }

        return [
            'surahs' => $surahs,
            'juz_starts' => $juzStarts,
            'quarter_starts' => $quarterStarts,
            'manzil_starts' => $manzilStarts,
            'page_starts' => $pageStarts,
            'sajdas' => $sajdas,
        ];
    }

    /**
     * @return list<array{index: int, surah: int, ayah: int}>
     */
    private function parseStarts(SimpleXMLElement $nodes): array
    {
        $starts = [];

        foreach ($nodes as $node) {
            $starts[] = [
                'index' => (int) $node['index'],
                'surah' => (int) $node['sura'],
                'ayah' => (int) $node['aya'],
            ];
        }

        usort($starts, static function (array $left, array $right): int {
            return ($left['surah'] <=> $right['surah']) ?: ($left['ayah'] <=> $right['ayah']);
        });

        return $starts;
    }

    /**
     * @param  array<string, array{surah: int, ayah: int, text: string}>  $uthmani
     * @param  array<string, array{surah: int, ayah: int, text: string}>  $simple
     */
    private function assertSameKeys(array $uthmani, array $simple): void
    {
        if (array_keys($uthmani) !== array_keys($simple)) {
            $missing = array_diff(array_keys($uthmani), array_keys($simple));
            $extra = array_diff(array_keys($simple), array_keys($uthmani));

            throw new RuntimeException(
                'مفاتيح النصين غير متطابقة. ناقص: '.implode(',', $missing)
                .' زائد: '.implode(',', $extra),
            );
        }
    }

    /**
     * @param  list<array{index: int, surah: int, ayah: int}>  $starts
     */
    private function lastStart(array $starts, int $surah, int $ayah): int
    {
        $value = 1;

        foreach ($starts as $start) {
            if (
                $start['surah'] < $surah
                || ($start['surah'] === $surah && $start['ayah'] <= $ayah)
            ) {
                $value = $start['index'];

                continue;
            }

            break;
        }

        return $value;
    }

    private function assertRanges(
        string $key,
        int $juz,
        int $rub,
        int $manzil,
        int $page,
        ?string $sajdahType,
    ): void {
        if ($juz < 1 || $juz > 30) {
            throw new RuntimeException("juz خارج النطاق في {$key}: {$juz}");
        }

        if ($rub < 1 || $rub > 240) {
            throw new RuntimeException("rub خارج النطاق في {$key}: {$rub}");
        }

        if ($manzil < 1 || $manzil > 7) {
            throw new RuntimeException("manzil خارج النطاق في {$key}: {$manzil}");
        }

        if ($page < 1 || $page > 604) {
            throw new RuntimeException("page خارج النطاق في {$key}: {$page}");
        }

        if ($sajdahType !== null && ! in_array($sajdahType, ['recommended', 'obligatory'], true)) {
            throw new RuntimeException("sajdah_type غير معروف في {$key}: {$sajdahType}");
        }
    }
}
