<?php

namespace Database\Seeders;

use App\Models\Language;
use Illuminate\Database\Seeder;

/**
 * بذر اللغات المعتمدة في المنصة (الوثيقة الحاكمة 3.2 — جدول languages).
 * يُبذر بشكل متكرر آمن عبر code.
 */
class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->languages() as $language) {
            Language::firstOrCreate(
                ['code' => $language['code']],
                [
                    'name_arabic' => $language['name_arabic'],
                    'name_native' => $language['name_native'],
                    'direction' => $language['direction'],
                    'is_active' => true,
                ]
            );
        }

        $this->command?->info('Seeded '.count($this->languages()).' languages.');
    }

    /**
     * @return array<int, array{code:string,name_arabic:string,name_native:string,direction:string}>
     */
    private function languages(): array
    {
        return [
            ['code' => 'ar', 'name_arabic' => 'العربية', 'name_native' => 'العربية', 'direction' => 'rtl'],
            ['code' => 'en', 'name_arabic' => 'الإنجليزية', 'name_native' => 'English', 'direction' => 'ltr'],
            ['code' => 'fr', 'name_arabic' => 'الفرنسية', 'name_native' => 'Français', 'direction' => 'ltr'],
            ['code' => 'de', 'name_arabic' => 'الألمانية', 'name_native' => 'Deutsch', 'direction' => 'ltr'],
            ['code' => 'es', 'name_arabic' => 'الإسبانية', 'name_native' => 'Español', 'direction' => 'ltr'],
            ['code' => 'it', 'name_arabic' => 'الإيطالية', 'name_native' => 'Italiano', 'direction' => 'ltr'],
            ['code' => 'tr', 'name_arabic' => 'التركية', 'name_native' => 'Türkçe', 'direction' => 'ltr'],
            ['code' => 'fa', 'name_arabic' => 'الفارسية', 'name_native' => 'فارسی', 'direction' => 'rtl'],
            ['code' => 'ur', 'name_arabic' => 'الأردية', 'name_native' => 'اردو', 'direction' => 'rtl'],
            ['code' => 'ku', 'name_arabic' => 'الكردية', 'name_native' => 'کوردی', 'direction' => 'rtl'],
            ['code' => 'he', 'name_arabic' => 'العبرية', 'name_native' => 'עברית', 'direction' => 'rtl'],
            ['code' => 'ms', 'name_arabic' => 'الملايوية', 'name_native' => 'Bahasa Melayu', 'direction' => 'ltr'],
            ['code' => 'id', 'name_arabic' => 'الإندونيسية', 'name_native' => 'Bahasa Indonesia', 'direction' => 'ltr'],
            ['code' => 'ru', 'name_arabic' => 'الروسية', 'name_native' => 'Русский', 'direction' => 'ltr'],
            ['code' => 'zh', 'name_arabic' => 'الصينية', 'name_native' => '中文', 'direction' => 'ltr'],
        ];
    }
}
