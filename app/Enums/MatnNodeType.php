<?php

namespace App\Enums;

/**
 * أنواع عُقد المتون التأسيسية القابلة للحفظ كأسطر في جدول matn_nodes حصراً.
 *
 * المرجع: دستور قاعدة البيانات 1.4 (استثناء المتون التأسيسية) و3.4.
 */
enum MatnNodeType: string
{
    case SUB_BOOK = 'sub-book';
    case BAB = 'bab';
    case FASL = 'fasl';
    case MATN_SENTENCE = 'matn_sentence';
    case MATN_BAYT = 'matn_bayt';

    /**
     * Get Arabic label for this matn type.
     */
    public function label(): string
    {
        return match ($this) {
            self::SUB_BOOK => 'كتاب فرعي',
            self::BAB => 'باب',
            self::FASL => 'فصل',
            self::MATN_SENTENCE => 'جملة المتن',
            self::MATN_BAYT => 'بيت المتن',
        };
    }
}
