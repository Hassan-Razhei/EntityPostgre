<?php

namespace App\Enums;

/**
 * أنواع عُقد المحرر التي تعيش داخل content_json (JSONB) حصراً.
 *
 * لا تُستخدم كقيم للعمود content_nodes.type ولا كأسطر في قاعدة البيانات.
 * المرجع: دستور قاعدة البيانات 1.4، 2.1(ب)–2.4، و3.6.
 */
enum EditorNodeType: string
{
    case SECTION = 'section';
    case QISM = 'qism';
    case MASALAH = 'masalah';
    case PARAGRAPH = 'paragraph';
    case PAGE_BREAK_ANCHOR = 'page_break_anchor';
    case QURANIC_VERSE = 'quranic_verse';
    case HADITH = 'hadith';
    case ATHAR = 'athar';
    case HERITAGE_POETRY = 'heritage_poetry';
    case SCIENTIFIC_FOOTNOTE = 'scientific_footnote';
    case BLOCKQUOTE = 'blockquote';
    case ISNAD_CHAIN = 'isnad_chain';
    case SEGMENT_LINK = 'segment_link';
    case CROSS_ENTITY_LINK = 'cross_entity_link';
    case MATN = 'matn';
    case SHARH = 'sharh';
    case HASHIYAH = 'hashiyah';
    case TAQRIR = 'taqrir';

    /**
     * Get Arabic label for this editor node type.
     */
    public function label(): string
    {
        return match ($this) {
            self::SECTION => 'قسم',
            self::QISM => 'قسم تنظيمي',
            self::MASALAH => 'مسألة',
            self::PARAGRAPH => 'فقرة',
            self::PAGE_BREAK_ANCHOR => 'فاصل صفحة',
            self::QURANIC_VERSE => 'آية قرآنية',
            self::HADITH => 'حديث نبوي',
            self::ATHAR => 'أثر سلفي',
            self::HERITAGE_POETRY => 'شعر تراثي',
            self::SCIENTIFIC_FOOTNOTE => 'حاشية علمية',
            self::BLOCKQUOTE => 'اقتباس تراثي',
            self::ISNAD_CHAIN => 'سلسلة إسناد',
            self::SEGMENT_LINK => 'رابط مقطع زمني',
            self::CROSS_ENTITY_LINK => 'رابط متصالب',
            self::MATN => 'متن تأسيسي',
            self::SHARH => 'شرح',
            self::HASHIYAH => 'حاشية',
            self::TAQRIR => 'تقرير',
        };
    }
}
