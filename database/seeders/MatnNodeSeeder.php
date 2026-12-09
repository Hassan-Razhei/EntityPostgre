<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\MatnNode;
use Illuminate\Database\Seeder;

/**
 * بذر متن تأسيسي واحد كامل (متن الآجرومية) وفق الوثيقة الحاكمة:
 * «كل متن كتاب أو مخطوط، وليس كل كتاب أو مخطوط متناً» — فيُسجَّل المتن كتاباً،
 * ثم تُفرز جمله في matn_nodes مع شروحها في commentaries (ADR-016).
 */
class MatnNodeSeeder extends Seeder
{
    public function run(): void
    {
        $author = Author::firstOrCreate(
            ['full_name' => 'ابن آجرّوم'],
            ['famous_name' => 'ابن آجرّوم', 'madhab' => 'مالكي', 'century_hijri' => 8]
        );

        $book = Book::firstOrCreate(
            ['slug' => 'matn-al-ajurrumiyya'],
            [
                'title' => 'متن الآجرومية',
                'description' => 'متن مختصر في النحو، وهو أصل تُبنى عليه الشروح والحواشي.',
                'author' => 'ابن آجرّوم',
            ]
        );

        // بذر متكرر آمن لهذا المتن
        MatnNode::where('matn_entity_type', 'book')
            ->where('matn_entity_id', $book->id)
            ->forceDelete();

        $bab = MatnNode::create([
            'matn_entity_type' => 'book',
            'matn_entity_id' => $book->id,
            'author_id' => $author->id,
            'type' => 'fasl',
            'matn_style' => 'prose',
            'title' => 'باب أقسام الكلام',
            'order_index' => 1,
            'content_json' => ['type' => 'doc', 'content' => []],
            'plain_text' => 'باب أقسام الكلام',
        ]);

        $sentences = [
            [
                'text' => 'الكلامُ هو اللفظُ المركّبُ المفيدُ بالوضعِ، وأقسامُه ثلاثةٌ: اسمٌ وفعلٌ وحرفٌ جاءَ لمعنًى.',
                'commentaries' => [
                    [
                        'author' => 'شارح أول',
                        'work' => 'شرح تجريبي',
                        'content' => 'بيانُ معنى التركيب والإفادة، وأن الحرف لا يدل على معنى في نفسه بل في غيره.',
                    ],
                    [
                        'author' => 'شارح ثانٍ',
                        'work' => 'حاشية تجريبية',
                        'content' => 'تنبيهٌ على أن اللفظ المفرد لا يُسمى كلاماً عند النحاة.',
                    ],
                ],
            ],
            [
                'text' => 'الاسمُ يُعرَفُ بالخفضِ والتنوينِ ودخولِ حرفِ الخفضِ عليه، وبالإسنادِ إليه.',
                'commentaries' => [
                    [
                        'author' => 'شارح أول',
                        'work' => 'شرح تجريبي',
                        'content' => 'هذه علاماتٌ يميّز بها الاسم عن أخويه، وقد تُجتمع فيه أو تفترق.',
                    ],
                ],
            ],
            [
                'text' => 'الفعلُ يُعرَفُ بقدْ وسينٍ وسوفَ وتاءِ التأنيثِ الساكنةِ.',
                'commentaries' => [],
            ],
        ];

        foreach ($sentences as $index => $sentence) {
            MatnNode::create([
                'matn_entity_type' => 'book',
                'matn_entity_id' => $book->id,
                'author_id' => $author->id,
                'parent_id' => $bab->id,
                'type' => 'matn_sentence',
                'matn_style' => 'prose',
                'order_index' => $index + 1,
                'content_json' => [
                    'type' => 'doc',
                    'content' => [
                        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $sentence['text']]]],
                    ],
                ],
                'plain_text' => $sentence['text'],
                'commentaries' => $sentence['commentaries'],
                'metadata' => ['source' => 'matn-al-ajurrumiyya'],
            ]);
        }

        // مثال على متن منظوم (بيت واحد) في أصل آخر لبيان النمط الشعري
        $poetryBook = Book::firstOrCreate(
            ['slug' => 'matn-manzum-tajribi'],
            [
                'title' => 'متن منظوم تجريبي',
                'description' => 'متن منظوم لأغراض العرض في الاستوديو (لا يُنسب لمؤلف حقيقي).',
                'author' => 'غير منسوب',
            ]
        );

        MatnNode::where('matn_entity_type', 'book')
            ->where('matn_entity_id', $poetryBook->id)
            ->forceDelete();

        MatnNode::create([
            'matn_entity_type' => 'book',
            'matn_entity_id' => $poetryBook->id,
            'type' => 'matn_bayt',
            'matn_style' => 'verse',
            'bayt_number' => 1,
            'meter' => 'الرجز',
            'rhyme' => 'اللام',
            'order_index' => 1,
            'content_json' => [
                'type' => 'doc',
                'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'بيتٌ تجريبيٌّ للعرضِ في الاستوديو … يُبيّن نمطَ النظمِ في جدولِ المتونِ']]],
                ],
            ],
            'plain_text' => 'بيتٌ تجريبيٌّ للعرضِ في الاستوديو … يُبيّن نمطَ النظمِ في جدولِ المتونِ',
            'commentaries' => [
                [
                    'author' => 'شارح تجريبي',
                    'work' => 'حاشية',
                    'content' => 'يوضح هذا البيت كيف تُخزَّن الأبيات المنظومة بترقيم صريح وبيانات عروضية.',
                ],
            ],
            'metadata' => ['style' => 'verse', 'note' => 'بيانات عرض فقط'],
        ]);

        $this->command?->info(
            'Seeded matn nodes: '.MatnNode::whereIn('matn_entity_id', [$book->id, $poetryBook->id])->count()
        );
    }
}
