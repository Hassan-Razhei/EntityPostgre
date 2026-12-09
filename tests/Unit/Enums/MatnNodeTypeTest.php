<?php

use App\Enums\MatnNodeType;

it('defines exactly the approved matn row types', function () {
    expect(array_column(MatnNodeType::cases(), 'value'))->toBe([
        'sub-book',
        'bab',
        'fasl',
        'matn_sentence',
        'matn_bayt',
    ]);
});

it('returns an Arabic label for every matn type', function () {
    $labels = [
        'sub-book' => 'كتاب فرعي',
        'bab' => 'باب',
        'fasl' => 'فصل',
        'matn_sentence' => 'جملة المتن',
        'matn_bayt' => 'بيت المتن',
    ];

    foreach (MatnNodeType::cases() as $type) {
        expect($type->label())->toBe($labels[$type->value])
            ->and(preg_match('/\p{Arabic}/u', $type->label()))->toBe(1);
    }
});

it('keeps matn row values unique', function () {
    $values = array_column(MatnNodeType::cases(), 'value');

    expect($values)->toBe(array_unique($values));
});
