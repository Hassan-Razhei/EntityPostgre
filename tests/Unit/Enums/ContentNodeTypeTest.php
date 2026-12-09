<?php

use App\Enums\ContentNodeType;
use App\Enums\EditorNodeType;
use App\Enums\EntityType;

it('defines exactly the approved database row types', function () {
    expect(array_column(ContentNodeType::cases(), 'value'))->toBe([
        'sub-book',
        'volume',
        'part',
        'bab',
        'chapter',
        'folio',
        'page',
        'segment',
        'scene',
    ]);
});

it('allows exactly the approved book types', function () {
    expect(ContentNodeType::allowedValuesFor(EntityType::BOOK))
        ->toBe(['sub-book', 'volume', 'part', 'bab', 'chapter']);
});

it('allows exactly the approved manuscript types', function () {
    expect(ContentNodeType::allowedValuesFor(EntityType::MANUSCRIPT))
        ->toBe(['folio', 'page']);
});

it('allows exactly the approved audio types', function () {
    expect(ContentNodeType::allowedValuesFor(EntityType::AUDIO))
        ->toBe(['segment']);
});

it('allows exactly the approved video types', function () {
    expect(ContentNodeType::allowedValuesFor(EntityType::VIDEO))
        ->toBe(['segment', 'scene']);
});

it('removes the obsolete database types', function (string $value) {
    expect(ContentNodeType::tryFrom($value))->toBeNull();
})->with(['masalah', 'section', 'track', 'marker', 'shot']);

it('keeps JSONB editor types out of database rows', function () {
    $rowValues = array_column(ContentNodeType::cases(), 'value');
    $editorValues = array_column(EditorNodeType::cases(), 'value');

    expect(array_intersect($rowValues, $editorValues))->toBe([]);
});

it('defines the JSONB-only editor types with Arabic labels', function () {
    expect(array_column(EditorNodeType::cases(), 'value'))->toBe([
        'section',
        'qism',
        'masalah',
        'paragraph',
        'page_break_anchor',
        'quranic_verse',
        'hadith',
        'athar',
        'heritage_poetry',
        'scientific_footnote',
        'blockquote',
        'isnad_chain',
        'segment_link',
        'cross_entity_link',
        'matn',
        'sharh',
        'hashiyah',
        'taqrir',
    ]);

    foreach (EditorNodeType::cases() as $type) {
        expect($type->label())->toBeString()
            ->and(preg_match('/\p{Arabic}/u', $type->label()))->toBe(1);
    }
});

it('returns an Arabic label for every database row type', function () {
    $labels = [
        'sub-book' => 'كتاب فرعي',
        'volume' => 'مجلد',
        'part' => 'جزء',
        'bab' => 'باب',
        'chapter' => 'فصل',
        'folio' => 'ورقة',
        'page' => 'صفحة',
        'segment' => 'مقطع',
        'scene' => 'مشهد',
    ];

    foreach (ContentNodeType::cases() as $type) {
        expect($type->label())->toBe($labels[$type->value])
            ->and(preg_match('/\p{Arabic}/u', $type->label()))->toBe(1);
    }
});

it('builds a visual map from the allowed types only', function (EntityType $entityType) {
    $visualMap = ContentNodeType::getVisualMap($entityType);

    expect(array_keys($visualMap))->toBe(ContentNodeType::allowedValuesFor($entityType));

    foreach ($visualMap as $value => $config) {
        expect($config)->toHaveKeys(['tag', 'behavior', 'label'])
            ->and($config['tag'])->toBeString()->not->toBe('')
            ->and($config['behavior'])->toBeIn(['container', 'marker'])
            ->and($config['label'])->toBe(ContentNodeType::from($value)->label());
    }
})->with([
    'book' => [EntityType::BOOK],
    'manuscript' => [EntityType::MANUSCRIPT],
    'audio' => [EntityType::AUDIO],
    'video' => [EntityType::VIDEO],
]);

it('maps every allowed type to its visual tag and behavior', function (EntityType $entityType, array $expected) {
    $visualMap = ContentNodeType::getVisualMap($entityType);

    expect(array_keys($visualMap))->toBe(array_keys($expected));

    foreach ($expected as $value => [$tag, $behavior]) {
        expect($visualMap[$value]['tag'])->toBe($tag)
            ->and($visualMap[$value]['behavior'])->toBe($behavior);
    }
})->with([
    'book' => [
        EntityType::BOOK,
        [
            'sub-book' => ['h1', 'container'],
            'volume' => ['h2', 'container'],
            'part' => ['h2', 'container'],
            'bab' => ['h3', 'container'],
            'chapter' => ['h4', 'container'],
        ],
    ],
    'manuscript' => [
        EntityType::MANUSCRIPT,
        [
            'folio' => ['h4', 'marker'],
            'page' => ['h4', 'marker'],
        ],
    ],
    'audio' => [
        EntityType::AUDIO,
        [
            'segment' => ['h4', 'marker'],
        ],
    ],
    'video' => [
        EntityType::VIDEO,
        [
            'segment' => ['h4', 'marker'],
            'scene' => ['h4', 'marker'],
        ],
    ],
]);

it('does not expose section, page, or masalah in the book visual map', function () {
    $visualMap = ContentNodeType::getVisualMap(EntityType::BOOK);

    expect($visualMap)->not->toHaveKey('section')
        ->and($visualMap)->not->toHaveKey('page')
        ->and($visualMap)->not->toHaveKey('masalah')
        ->and($visualMap)->not->toHaveKey('paragraph')
        ->and($visualMap)->not->toHaveKey('qism')
        ->and($visualMap)->not->toHaveKey('page_break_anchor');
});

it('keeps the approved default type for every asset', function (EntityType $entityType, ContentNodeType $expected) {
    expect(ContentNodeType::defaultFor($entityType))->toBe($expected);
})->with([
    'book' => [EntityType::BOOK, ContentNodeType::CHAPTER],
    'manuscript' => [EntityType::MANUSCRIPT, ContentNodeType::PAGE],
    'audio' => [EntityType::AUDIO, ContentNodeType::SEGMENT],
    'video' => [EntityType::VIDEO, ContentNodeType::SCENE],
]);

it('only defaults to a type allowed for the asset', function (EntityType $entityType) {
    expect(ContentNodeType::defaultFor($entityType)->isValidFor($entityType))->toBeTrue();
})->with([
    'book' => [EntityType::BOOK],
    'manuscript' => [EntityType::MANUSCRIPT],
    'audio' => [EntityType::AUDIO],
    'video' => [EntityType::VIDEO],
]);

it('accepts every allowed type for its asset', function (EntityType $entityType) {
    foreach (ContentNodeType::allowedFor($entityType) as $type) {
        expect($type->isValidFor($entityType))->toBeTrue();
    }
})->with([
    'book' => [EntityType::BOOK],
    'manuscript' => [EntityType::MANUSCRIPT],
    'audio' => [EntityType::AUDIO],
    'video' => [EntityType::VIDEO],
]);

it('rejects a row type on an asset it does not belong to', function (string $value, EntityType $entityType) {
    expect(ContentNodeType::from($value)->isValidFor($entityType))->toBeFalse();
})->with([
    'page is not a book row' => ['page', EntityType::BOOK],
    'chapter is not a manuscript row' => ['chapter', EntityType::MANUSCRIPT],
    'scene is not an audio row' => ['scene', EntityType::AUDIO],
    'folio is not a video row' => ['folio', EntityType::VIDEO],
    'segment is not a book row' => ['segment', EntityType::BOOK],
    'volume is not a manuscript row' => ['volume', EntityType::MANUSCRIPT],
]);
