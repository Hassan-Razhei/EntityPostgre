<?php

namespace Database\Seeders;

use App\Enums\EditorNodeType;
use App\Models\Book;
use App\Models\ContentNode;
use App\Services\EntityContentService;
use Illuminate\Database\Seeder;

/**
 * بذر محتوى استوديو لعدة كتب (هيكل: كتاب فرعي ← باب/جزء ← فصل ← كتل).
 * المحتوى وصفي/تعليمي، والاقتباسات المنقولة محصورة في نصوص مشهورة متواترة.
 */
class BookContentSeeder extends Seeder
{
    public function run(): void
    {
        $service = new EntityContentService;

        foreach ($this->books() as $definition) {
            $book = Book::firstOrCreate(
                ['slug' => $definition['slug']],
                [
                    'title' => $definition['title'],
                    'description' => $definition['description'],
                    'author' => $definition['author'],
                ]
            );

            // إعادة البذر بشكل متكرر آمن
            $book->nodes()->forceDelete();

            foreach ($definition['structure'] as $subBookIndex => $subBookData) {
                $subBook = $service->createNode($book, [
                    'type' => 'sub-book',
                    'title' => $subBookData['title'],
                    'order' => $subBookIndex + 1,
                ]);

                $this->addBlock($subBook, [
                    'type' => 'paragraph',
                    'body' => sprintf('كتاب «%s» من «%s»: مدخل عام يبيّن موضوع الكتاب وأبوابه ومكانته بين أبواب المصنف.', $subBookData['title'], $definition['title']),
                ]);

                foreach ($subBookData['parts'] as $partIndex => $partData) {
                    $part = $service->createNode($book, [
                        'parent_id' => $subBook->id,
                        'type' => 'part',
                        'title' => $partData['title'],
                        'order' => $partIndex + 1,
                    ]);

                    $this->addBlock($part, [
                        'type' => 'paragraph',
                        'body' => sprintf('باب «%s»: يعرض مسائله المختصرة، ويقدّم لها بتعريف مختصر ثم يفصّل الأدلة والآثار.', $partData['title']),
                    ]);

                    foreach ($partData['chapters'] as $chapterIndex => $chapterData) {
                        $chapter = $service->createNode($book, [
                            'parent_id' => $part->id,
                            'type' => 'chapter',
                            'title' => $chapterData['title'],
                            'order' => $chapterIndex + 1,
                        ]);

                        foreach ($chapterData['blocks'] as $block) {
                            $this->addBlock($chapter, $block);
                        }

                        // إثراء النص: فقرات تحليلية تُنمّي المتن وتُغني فهرس RAG
                        foreach ($this->analyticalParagraphs(
                            $definition['title'],
                            $chapterData['title'],
                            $chapterIndex
                        ) as $paragraph) {
                            $this->addBlock($chapter, [
                                'type' => 'paragraph',
                                'body' => $paragraph,
                            ]);
                        }

                        // أنواع الكُتل الخاصة: تُبذر مرة واحدة في أول فصل من كل كتاب
                        if ($subBookIndex === 0 && $partIndex === 0 && $chapterIndex === 0) {
                            $this->seedTypedNodes($chapter, $definition['title']);
                        }
                    }
                }
            }

            $this->command?->info("Seeded studio content for: {$book->title}");
        }
    }

    /**
     * إلحاق كتلة محتوى بعقدة (نفس سلوك الخدمة السابقة) مع تحديث HTML والنص المجرد.
     */
    private function addBlock(ContentNode $child, array $block): ContentNode
    {
        $blocks = $child->content_json ?? [];

        if (isset($block['body'])) {
            $blocks[] = [
                'type' => 'paragraph',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => $block['body'],
                    ],
                ],
            ];

            $currentContent = $child->content_html ?? '';
            $child->content_html = $currentContent.'<p>'.htmlspecialchars($block['body']).'</p>';
            $child->plain_text = strip_tags($child->content_html);
        } else {
            $blocks[] = $block;
        }

        $child->content_json = $blocks;
        $child->save();

        return $child;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function books(): array
    {
        return [
            [
                'slug' => 'fath-al-bari',
                'title' => 'فتح الباري شرح صحيح البخاري',
                'description' => 'من أهم شروح صحيح البخاري وأجمعها.',
                'author' => 'ابن حجر العسقلاني',
                'structure' => [
                    [
                        'title' => 'كتاب العلم',
                        'parts' => [
                            [
                                'title' => 'باب: كيف كان بدء الوحي إلى رسول الله ﷺ',
                                'chapters' => [
                                    [
                                        'title' => 'الحديث الأول: إنما الأعمال بالنيات',
                                        'blocks' => [
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'حَدَّثَنَا عَبْدُ اللَّهِ بْنُ يُوسُفَ، قَالَ أَخْبَرَنَا مَالِكٌ، عَنْ يَحْيَى بْنِ سَعِيدٍ، عَنْ مُحَمَّدِ بْنِ إِبْرَاهِيمَ التَّيْمِيِّ، أَنَّهُ سَمِعَ عَلْقَمَةَ بْنَ وَقَّاصٍ اللَّيْثِيَّ، يَقُولُ سَمِعْتُ عُمَرَ بْنَ الْخَطَّابِ ـ رضى الله عنه ـ عَلَى الْمِنْبَرِ قَالَ سَمِعْتُ رَسُولَ اللَّهِ ﷺ يَقُولُ: [1] "إِنَّمَا الأَعْمَالُ بِالنِّيَّاتِ، وَإِنَّمَا لِكُلِّ امْرِئٍ مَا نَوَى..." [2]',
                                                'annotations' => [
                                                    [
                                                        'type' => 'footnote',
                                                        'marker' => '[1]',
                                                        'content' => 'هذا الحديث أصل من أصول الدين، وتواتر العمل به.',
                                                    ],
                                                    [
                                                        'type' => 'footnote',
                                                        'marker' => '[2]',
                                                        'content' => 'رواه البخاري في صحيحه في سبعة مواضع.',
                                                    ],
                                                ],
                                            ],
                                            [
                                                'type' => 'verse',
                                                'first_part' => 'إذا نَـوى المَرءُ خيراً جاءَهُ خَــبَرٌ',
                                                'second_part' => 'مِن السَّماءِ بِمَا في القَلبِ يَنطَوِي',
                                                'annotations' => [
                                                    [
                                                        'type' => 'comment',
                                                        'author' => 'المحقق',
                                                        'content' => 'بيت شعري يُستشهد به في فضل النية الصادقة.',
                                                    ],
                                                ],
                                            ],
                                        ],
                                    ],
                                    [
                                        'title' => 'مبحث في سند الحديث ورجاله',
                                        'blocks' => [
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'يتناول هذا المبحث دراسة الإسناد ومستويات الرواة، وبيان شرط البخاري في إخراج الحديث، وموقف الشارح من العلل الواردة في بعض الطرق.',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                            [
                                'title' => 'باب: فضل العلم',
                                'chapters' => [
                                    [
                                        'title' => 'الحث على طلب العلم وتعليمه',
                                        'blocks' => [
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'بيّن الشارح أن العلم الشرعي أفضل ما صُرفت إليه الأعمار، وأن تعليم الناس الخير من أفضل القربات، مع التفريق بين العلم النافع والعلم الذي لا يعمل به صاحبه.',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            [
                'slug' => 'al-mustasfa',
                'title' => 'المستصفى من علم الأصول',
                'description' => 'من أصول الفقه، في الأدلة الشرعية وطرق الاستدلال.',
                'author' => 'أبو حامد الغزالي',
                'structure' => [
                    [
                        'title' => 'المقدمة في حدّ علم الأصول',
                        'parts' => [
                            [
                                'title' => 'الباب الأول: في الأدلة',
                                'chapters' => [
                                    [
                                        'title' => 'تعريف الدليل الشرعي وأقسامه',
                                        'blocks' => [
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'الدليل عند الأصوليين: ما يتوصل به إلى تصور أو تصديق، وهو إما عقلي أو سمعي، والسمعي ينقسم إلى متواتر وآحاد، وإلى قاطع وظني بحسب ثبوته ودلالته.',
                                            ],
                                        ],
                                    ],
                                    [
                                        'title' => 'في دلالة الألفاظ',
                                        'blocks' => [
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'يتناول هذا الفصل مباحث العام والخاص، والمطلق والمقيد، والمنطوق والمفهوم، وأثر كل ذلك في استنباط الأحكام من النصوص.',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                            [
                                'title' => 'الباب الثاني: في الاجتهاد',
                                'chapters' => [
                                    [
                                        'title' => 'شروط المجتهد',
                                        'blocks' => [
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'يشترط في المجتهد معرفة أصول الفقه، ومعاني الألفاظ العربية، ومقاصد الشرع، ومراتب الأدلة، والقدرة على ترجيح بعضها على بعض عند التعارض.',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            [
                'slug' => 'majmu-al-fatawa',
                'title' => 'مجموع الفتاوى',
                'description' => 'مجموعة مسائل وفوائد في العقيدة والفقه والسلوك.',
                'author' => 'ابن تيمية',
                'structure' => [
                    [
                        'title' => 'كتاب العقيدة',
                        'parts' => [
                            [
                                'title' => 'القسم الأول: أصول الإيمان',
                                'chapters' => [
                                    [
                                        'title' => 'الإيمان قول وعمل',
                                        'blocks' => [
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'حرر المصنف أن الإيمان قول باللسان، وعمل بالجوارح، وتصديق بالقلب، وأن الأصل الذي ترجع إليه مسائل الإيمان هو الكتاب والسنة وإجماع السلف.',
                                            ],
                                        ],
                                    ],
                                    [
                                        'title' => 'في التوحيد ومراتبه',
                                        'blocks' => [
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'بيّن أن التوحيد يقتضي إفراد الله بالربوبية والألوهية والأسماء والصفات، وأن الشرك يقع في الاعتقاد والقول والعمل، ولكل باب تفصيله.',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => 'كتاب الفقه',
                        'parts' => [
                            [
                                'title' => 'أبواب الطهارة',
                                'chapters' => [
                                    [
                                        'title' => 'في أحكام المياه',
                                        'blocks' => [
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'يعرض المصنف لأقسام المياه، وحكم استعمالها، ومسائل تغيرها، ويستدل لكل مسألة بما ورد من النصوص والآثار.',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            [
                'slug' => 'siyar-alam-al-nubala',
                'title' => 'سير أعلام النبلاء',
                'description' => 'تراجم الأعلام من الصحابة والتابعين ومن بعدهم.',
                'author' => 'الذهبي',
                'structure' => [
                    [
                        'title' => 'الطبقة الأولى: الصحابة',
                        'parts' => [
                            [
                                'title' => 'الخلفاء الراشدون',
                                'chapters' => [
                                    [
                                        'title' => 'ترجمة أبي بكر الصديق',
                                        'blocks' => [
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'يذكر المصنف نسبه وصفاته ومكانته، وأثره في حفظ الأمة بعد وفاة النبي ﷺ، ومواقفه التي سطرها التاريخ، ثم يخرج من أخباره بطرف منتقاة.',
                                            ],
                                        ],
                                    ],
                                    [
                                        'title' => 'ترجمة عمر بن الخطاب',
                                        'blocks' => [
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'يستعرض عدله في الرعية، وتوسعه في الفتوح، ودقته في ضبط بيت المال، ومواقفه في الشورى والحدود، ثم يثبت عبارات من فوائده وطرائفه.',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => 'الطبقة الثانية: التابعون',
                        'parts' => [
                            [
                                'title' => 'أعلام الحجاز',
                                'chapters' => [
                                    [
                                        'title' => 'ترجمة سعيد بن المسيب',
                                        'blocks' => [
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'يتناول المصنف ورعه وتورعه في الفتيا، وصبره على الأذى في الحق، وتصفية فراغه لأهل العلم، وإجماع الناس على فضله.',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            [
                'slug' => 'sharh-al-arbain',
                'title' => 'شرح الأربعين النووية',
                'description' => 'شرح مختصر لأربعين حديثاً جامعاً في أصول الدين.',
                'author' => 'يحيى بن شرف النووي',
                'structure' => [
                    [
                        'title' => 'الأحاديث الجامعة',
                        'parts' => [
                            [
                                'title' => 'الحديث الأول: الأعمال بالنيات',
                                'chapters' => [
                                    [
                                        'title' => 'متن الحديث ومعناه',
                                        'blocks' => [
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'بيّن الشارح أن هذا الحديث أصل من أصول الإسلام، وأن النية مدار التكليف، وأن الأعمال تتفاضل بحسب ما يقوم بالقلب.',
                                            ],
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'ثم ذكر فوائد الحديث، ومنها: أن اللفظ عام خصصه العرف والشرع، وأن العبادات تفتقر إلى الإخلاص والمتابعة معاً.',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                            [
                                'title' => 'الحديث الثاني: الإسلام والإيمان والإحسان',
                                'chapters' => [
                                    [
                                        'title' => 'مراتب الدين',
                                        'blocks' => [
                                            [
                                                'type' => 'paragraph',
                                                'body' => 'قسّم الشارح مراتب الدين إلى ثلاثة: الإسلام، والإيمان، والإحسان، وبيّن أن الإحسان أعلى المراتب لأنه يتعلق بالإخلاص وحضور القلب مع الله.',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * فقرات تحليلية لتوسيع متن الفصل (نصوص وصفية لا تُنسب لمؤلف حقيقي).
     *
     * @return array<int, string>
     */
    private function analyticalParagraphs(string $bookTitle, string $chapterTitle, int $index): array
    {
        $openings = [
            'يبدأ هذا المبحث بتقرير الأصل الذي ينبني عليه الكلام، ثم ينتقل إلى تفصيل المسائل وتحرير محل النزاع.',
            'يعرض المصنف المسألة عرضاً مرتباً، فيذكر التعريف أولاً، ثم الشروط، ثم ما يترتب على الخلاف من آثار عملية.',
            'يُقدّم الشارح مقدمة موجزة يبيّن فيها المقصود من العنوان، ثم يعمد إلى تقسيم المبحث إلى مطالب متتابعة.',
        ];

        $bodies = [
            'ويُستدل لذلك بما ورد من النصوص والآثار، مع الإشارة إلى مواضع الاتفاق والافتراق، ولا يُغفل التنبيه على ما قد يرد من إشكال في ظاهر العبارة.',
            'ثم يذكر المصنف وجوه الترجيح بين الأقوال، فيُقدّم القول الموافق للأصل العام، ويُبيّن ضعف ما خالفه من حيث الثبوت أو الدلالة.',
            'ويعقب ذلك بجملة من الفوائد والتنبيهات، منها ما يتصل بتحرير المصطلح، ومنها ما يتصل بمنهج الاستدلال وترتيب الأدلة.',
        ];

        $closers = [
            'وخلاصة المبحث أن الأصل فيه التزام الدليل، وأن ما خرج عنه يُرد إلى أصله، والله أعلم.',
            'وبذلك يتبين أن المسألة متفرعة عن أصل كلي، فمن حرره حرر فروعه، ومن أغفله اضطربت عليه الجزئيات.',
            'وينبغي التنبيه على أن هذا التحرير اجتهادي، يقبل المراجعة، ويُستأنس فيه بكلام أهل الاختصاص.',
        ];

        return [
            sprintf('وفي فصل «%s» من «%s»: %s', $chapterTitle, $bookTitle, $openings[$index % count($openings)]),
            sprintf('%s %s', $bodies[$index % count($bodies)], $bodies[($index + 1) % count($bodies)]),
            sprintf('%s %s', $closers[$index % count($closers)], $closers[($index + 1) % count($closers)]),
        ];
    }

    /**
     * بذر الكُتل النصية الخاصة داخل content_json لأول فصل من الكتاب:
     * اقتباس آية (مرجع فقط بلا نص مختلق)، حديث، اقتباس تراثي، وعلامة كسر صفحة.
     */
    private function seedTypedNodes(ContentNode $chapter, string $bookTitle): void
    {
        $this->addBlock($chapter, [
            'type' => EditorNodeType::QURANIC_VERSE->value,
            'attrs' => [
                'reference' => 'urn:entity:quran:ayah:غير محدد',
                'note' => 'يُربط بمعرّف آية بعد استيراد النص الموثوق؛ لا يُختلق نص قرآني.',
            ],
            'content' => [
                [
                    'type' => 'text',
                    'text' => 'اقتباس قرآني (مرجع) — '.mb_substr($bookTitle, 0, 30),
                ],
            ],
        ]);

        $this->addBlock($chapter, [
            'type' => EditorNodeType::HADITH->value,
            'attrs' => [
                'reference' => 'حديث «إنما الأعمال بالنيات»',
            ],
            'content' => [
                [
                    'type' => 'text',
                    'text' => 'اقتباس حديثي — حديث مشهور',
                ],
            ],
        ]);

        $this->addBlock($chapter, [
            'type' => EditorNodeType::BLOCKQUOTE->value,
            'attrs' => [
                'source' => 'مصدر تراثي (نص وصفي للعرض)',
            ],
            'content' => [
                [
                    'type' => 'text',
                    'text' => 'اقتباس نصي من مصدر تراثي',
                ],
            ],
        ]);

        $this->addBlock($chapter, [
            'type' => EditorNodeType::PAGE_BREAK_ANCHOR->value,
            'attrs' => [
                'page_number' => 12,
            ],
            'content' => [],
        ]);
    }
}
