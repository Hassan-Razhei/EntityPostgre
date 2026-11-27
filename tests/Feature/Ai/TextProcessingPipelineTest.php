<?php

use App\Models\Book;
use App\Models\ContentNode;
use App\Services\Ai\Text\ArabicTextChunker;
use App\Services\Ai\Text\ArabicTextNormalizer;
use App\Services\Ai\Text\ContentNodeTextExtractor;
use App\Services\Ai\Text\DocumentImportExtractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

uses(RefreshDatabase::class);

test('arabic text normalizer preserves diacritics for embedding and normalizes for search', function () {
    $normalizer = new ArabicTextNormalizer();
    $raw = "  قَالَ الإِمَامُ الشَّافِعِيُّ: الـعِلْمُ نُورٌ — صفحة ١٢٣  ";

    $forDisplay = $normalizer->cleanForDisplayOrEmbedding($raw);
    expect($forDisplay)->toContain('الإِمَامُ')
        ->and($forDisplay)->toContain('١٢٣');

    $forSearch = $normalizer->normalizeForSearch($raw);
    expect($forSearch)->toBe('قال الامام الشافعي: العلم نور — صفحه 123');
});

test('content node extractor extracts tiptap heritage nodes and hierarchy path', function () {
    $book = Book::factory()->create(['title' => 'الرسالة']);

    $part = ContentNode::create([
        'entity_type' => $book->getMorphClass(),
        'entity_id' => $book->id,
        'title' => 'المجلد الأول',
        'slug' => 'vol-1',
    ]);

    $chapter = ContentNode::create([
        'entity_type' => $book->getMorphClass(),
        'entity_id' => $book->id,
        'parent_id' => $part->id,
        'title' => 'باب البيان',
        'slug' => 'bayan',
        'content_json' => [
            'type' => 'doc',
            'content' => [
                [
                    'type' => 'heading',
                    'content' => [['type' => 'text', 'text' => 'أصل البيان']],
                ],
                [
                    'type' => 'paragraph',
                    'content' => [['type' => 'text', 'text' => 'قال الله تعالى في كتابه العزيز:']],
                ],
                [
                    'type' => 'quranicVerse',
                    'attrs' => ['text' => 'هَٰذَا بَيَانٌ لِّلنَّاسِ', 'surah' => 'آل عمران', 'ayah' => '138'],
                ],
                [
                    'type' => 'heritagePoetry',
                    'attrs' => ['sadr' => 'تعلم فليس المرء يولد عالماً', 'ajuz' => 'وليس أخو علم كمن هو جاهل', 'poet' => 'حكيم'],
                ],
            ],
        ],
    ]);

    $extractor = new ContentNodeTextExtractor();
    $text = $extractor->extract($chapter);
    $path = $extractor->buildHierarchyPath($chapter);

    expect($text)->toContain('## أصل البيان')
        ->and($text)->toContain('﴿هَٰذَا بَيَانٌ لِّلنَّاسِ﴾ [سورة آل عمران آية 138]')
        ->and($text)->toContain('[شعر (حكيم)]: تعلم فليس المرء يولد عالماً *** وليس أخو علم كمن هو جاهل')
        ->and($path)->toBe('الرسالة > المجلد الأول > باب البيان');
});

test('arabic text chunker splits long texts with safe overlap and search normalization', function () {
    $chunker = new ArabicTextChunker();

    $paragraph = str_repeat('هذا فصلٌ في أصول الفقه والاستدلال بالكتاب والسنة. ', 15);
    $longText = "{$paragraph}\n\n{$paragraph}\n\n{$paragraph}";

    $chunks = $chunker->chunk($longText, maxChars: 600, overlapChars: 120);

    expect(count($chunks))->toBeGreaterThan(2)
        ->and($chunks[0]['index'])->toBe(0)
        ->and($chunks[0]['char_length'])->toBeLessThanOrEqual(600)
        ->and($chunks[0]['estimated_tokens'])->toBeGreaterThan(0)
        ->and($chunks[0]['normalized_content'])->not->toContain('ٌ');
});

test('document import extractor reads txt and real docx files', function () {
    $tmpDir = sys_get_temp_dir();
    $txtPath = "{$tmpDir}/entity_test_doc.txt";
    $docxPath = "{$tmpDir}/entity_test_doc.docx";

    file_put_contents($txtPath, "مقدمة الكتاب\n\nالنص التجريبي الأول.");

    $phpWord = new PhpWord();
    $section = $phpWord->addSection();
    $section->addText('بسم الله الرحمن الرحيم');
    $section->addText('فصل في آداب الطلب والبحث العلمي.');
    $writer = IOFactory::createWriter($phpWord, 'Word2007');
    $writer->save($docxPath);

    $extractor = new DocumentImportExtractor();

    expect($extractor->extractFromPath($txtPath))->toContain('مقدمة الكتاب')
        ->and($extractor->extractFromPath($docxPath))->toContain('بسم الله الرحمن الرحيم')
        ->and($extractor->extractFromPath($docxPath))->toContain('فصل في آداب الطلب');

    @unlink($txtPath);
    @unlink($docxPath);
});
