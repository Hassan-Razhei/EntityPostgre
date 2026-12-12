<?php

namespace Database\Seeders;

use App\Models\QuranAyah;
use App\Models\QuranSurah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * بذر السجل المعياري للقرآن الكريم (الوثيقة الحاكمة 3.1).
 *
 * - بيانات السور (114 سورة: الاسم، الترتيب، النوع، عدد الآيات) حقائق ثابتة تُبذر هنا.
 * - نصوص الآيات **لا تُختلَق**: تُستورد من ملف موثوق فقط:
 *   database/data/quran_ayahs.json  بالشكل:
 *   [{ "surah":1, "ayah":1, "juz":1, "hizb":1, "rub":1, "page":1,
 *      "uthmani":"...", "imlaei":"..." }, ...]
 *   وعند غيابه يُتخطّى الاستيراد مع تحذير صريح.
 */
class QuranSeeder extends Seeder
{
    private const AYAHS_FILE = 'database/data/quran_ayahs.json';

    public function run(): void
    {
        $surahs = $this->surahs();

        // حماية من خطأ إدخال: مجموع آيات المصحف 6236
        $total = array_sum(array_column($surahs, 'ayahs_count'));
        if ($total !== 6236) {
            $this->command?->error("مجموع الآيات غير صحيح: {$total} (المتوقع 6236). أُوقف البذر.");

            return;
        }

        foreach ($surahs as $surah) {
            QuranSurah::updateOrCreate(
                ['id' => $surah['order_index']],
                [
                    'order_index' => $surah['order_index'],
                    'name_arabic' => $surah['name_arabic'],
                    'name_english' => $surah['name_english'],
                    'revelation_type' => $surah['revelation_type'],
                    'ayahs_count' => $surah['ayahs_count'],
                ]
            );
        }

        $this->command?->info('Seeded 114 surahs (6236 ayahs in total).');

        $this->importAyahs();
    }

    private function importAyahs(): void
    {
        $path = base_path(self::AYAHS_FILE);

        if (! is_file($path)) {
            $this->command?->warn(
                'نصوص الآيات لم تُبذر: الملف '.self::AYAHS_FILE.' غير موجود. '
                .'يلزم مصدر موثوق للرسمين العثماني والإملائي (لا يُختلَق نص قرآني).'
            );

            return;
        }

        $rows = json_decode((string) file_get_contents($path), true);
        if (! is_array($rows)) {
            $this->command?->error('ملف الآيات غير صالح (JSON).');

            return;
        }

        $surahIds = QuranSurah::pluck('id', 'order_index');
        $imported = 0;

        DB::transaction(function () use ($rows, $surahIds, &$imported) {
            foreach ($rows as $row) {
                $surahId = $surahIds[$row['surah'] ?? 0] ?? null;
                if (! $surahId) {
                    continue;
                }

                QuranAyah::updateOrCreate(
                    ['surah_id' => $surahId, 'ayah_number' => (int) $row['ayah']],
                    [
                        'juz' => (int) ($row['juz'] ?? 1),
                        'hizb' => (int) ($row['hizb'] ?? 1),
                        'rub' => (int) ($row['rub'] ?? 1),
                        'page' => (int) ($row['page'] ?? 1),
                        'manzil' => $row['manzil'] ?? null,
                        'sajdah_type' => $row['sajdah'] ?? null,
                        'text_uthmani' => (string) $row['uthmani'],
                        'text_imlaei' => (string) ($row['imlaei'] ?? $row['uthmani']),
                        'content_json' => ['type' => 'doc', 'content' => []],
                        'metadata' => [],
                    ]
                );

                $imported++;
            }
        });

        $this->command?->info("Imported {$imported} ayahs from the trusted dataset.");
    }

    /**
     * أسماء السور وترتيبها ونوعها وعدد آياتها.
     *
     * @return array<int, array<string, mixed>>
     */
    private function surahs(): array
    {
        $raw = [
            [1, 'الفاتحة', 'Al-Fatihah', 'meccan', 7],
            [2, 'البقرة', 'Al-Baqarah', 'medinan', 286],
            [3, 'آل عمران', 'Aal-Imran', 'medinan', 200],
            [4, 'النساء', 'An-Nisa', 'medinan', 176],
            [5, 'المائدة', 'Al-Maidah', 'medinan', 120],
            [6, 'الأنعام', 'Al-Anam', 'meccan', 165],
            [7, 'الأعراف', 'Al-Araf', 'meccan', 206],
            [8, 'الأنفال', 'Al-Anfal', 'medinan', 75],
            [9, 'التوبة', 'At-Tawbah', 'medinan', 129],
            [10, 'يونس', 'Yunus', 'meccan', 109],
            [11, 'هود', 'Hud', 'meccan', 123],
            [12, 'يوسف', 'Yusuf', 'meccan', 111],
            [13, 'الرعد', 'Ar-Rad', 'medinan', 43],
            [14, 'إبراهيم', 'Ibrahim', 'meccan', 52],
            [15, 'الحجر', 'Al-Hijr', 'meccan', 99],
            [16, 'النحل', 'An-Nahl', 'meccan', 128],
            [17, 'الإسراء', 'Al-Isra', 'meccan', 111],
            [18, 'الكهف', 'Al-Kahf', 'meccan', 110],
            [19, 'مريم', 'Maryam', 'meccan', 98],
            [20, 'طه', 'Ta-Ha', 'meccan', 135],
            [21, 'الأنبياء', 'Al-Anbiya', 'meccan', 112],
            [22, 'الحج', 'Al-Hajj', 'medinan', 78],
            [23, 'المؤمنون', 'Al-Muminun', 'meccan', 118],
            [24, 'النور', 'An-Nur', 'medinan', 64],
            [25, 'الفرقان', 'Al-Furqan', 'meccan', 77],
            [26, 'الشعراء', 'Ash-Shuara', 'meccan', 227],
            [27, 'النمل', 'An-Naml', 'meccan', 93],
            [28, 'القصص', 'Al-Qasas', 'meccan', 88],
            [29, 'العنكبوت', 'Al-Ankabut', 'meccan', 69],
            [30, 'الروم', 'Ar-Rum', 'meccan', 60],
            [31, 'لقمان', 'Luqman', 'meccan', 34],
            [32, 'السجدة', 'As-Sajdah', 'meccan', 30],
            [33, 'الأحزاب', 'Al-Ahzab', 'medinan', 73],
            [34, 'سبأ', 'Saba', 'meccan', 54],
            [35, 'فاطر', 'Fatir', 'meccan', 45],
            [36, 'يس', 'Ya-Sin', 'meccan', 83],
            [37, 'الصافات', 'As-Saffat', 'meccan', 182],
            [38, 'ص', 'Sad', 'meccan', 88],
            [39, 'الزمر', 'Az-Zumar', 'meccan', 75],
            [40, 'غافر', 'Ghafir', 'meccan', 85],
            [41, 'فصلت', 'Fussilat', 'meccan', 54],
            [42, 'الشورى', 'Ash-Shura', 'meccan', 53],
            [43, 'الزخرف', 'Az-Zukhruf', 'meccan', 89],
            [44, 'الدخان', 'Ad-Dukhan', 'meccan', 59],
            [45, 'الجاثية', 'Al-Jathiyah', 'meccan', 37],
            [46, 'الأحقاف', 'Al-Ahqaf', 'meccan', 35],
            [47, 'محمد', 'Muhammad', 'medinan', 38],
            [48, 'الفتح', 'Al-Fath', 'medinan', 29],
            [49, 'الحجرات', 'Al-Hujurat', 'medinan', 18],
            [50, 'ق', 'Qaf', 'meccan', 45],
            [51, 'الذاريات', 'Adh-Dhariyat', 'meccan', 60],
            [52, 'الطور', 'At-Tur', 'meccan', 49],
            [53, 'النجم', 'An-Najm', 'meccan', 62],
            [54, 'القمر', 'Al-Qamar', 'meccan', 55],
            [55, 'الرحمن', 'Ar-Rahman', 'medinan', 78],
            [56, 'الواقعة', 'Al-Waqiah', 'meccan', 96],
            [57, 'الحديد', 'Al-Hadid', 'medinan', 29],
            [58, 'المجادلة', 'Al-Mujadila', 'medinan', 22],
            [59, 'الحشر', 'Al-Hashr', 'medinan', 24],
            [60, 'الممتحنة', 'Al-Mumtahanah', 'medinan', 13],
            [61, 'الصف', 'As-Saff', 'medinan', 14],
            [62, 'الجمعة', 'Al-Jumuah', 'medinan', 11],
            [63, 'المنافقون', 'Al-Munafiqun', 'medinan', 11],
            [64, 'التغابن', 'At-Taghabun', 'medinan', 18],
            [65, 'الطلاق', 'At-Talaq', 'medinan', 12],
            [66, 'التحريم', 'At-Tahrim', 'medinan', 12],
            [67, 'الملك', 'Al-Mulk', 'meccan', 30],
            [68, 'القلم', 'Al-Qalam', 'meccan', 52],
            [69, 'الحاقة', 'Al-Haqqah', 'meccan', 52],
            [70, 'المعارج', 'Al-Maarij', 'meccan', 44],
            [71, 'نوح', 'Nuh', 'meccan', 28],
            [72, 'الجن', 'Al-Jinn', 'meccan', 28],
            [73, 'المزمل', 'Al-Muzzammil', 'meccan', 20],
            [74, 'المدثر', 'Al-Muddaththir', 'meccan', 56],
            [75, 'القيامة', 'Al-Qiyamah', 'meccan', 40],
            [76, 'الإنسان', 'Al-Insan', 'medinan', 31],
            [77, 'المرسلات', 'Al-Mursalat', 'meccan', 50],
            [78, 'النبأ', 'An-Naba', 'meccan', 40],
            [79, 'النازعات', 'An-Naziat', 'meccan', 46],
            [80, 'عبس', 'Abasa', 'meccan', 42],
            [81, 'التكوير', 'At-Takwir', 'meccan', 29],
            [82, 'الانفطار', 'Al-Infitar', 'meccan', 19],
            [83, 'المطففين', 'Al-Mutaffifin', 'meccan', 36],
            [84, 'الانشقاق', 'Al-Inshiqaq', 'meccan', 25],
            [85, 'البروج', 'Al-Buruj', 'meccan', 22],
            [86, 'الطارق', 'At-Tariq', 'meccan', 17],
            [87, 'الأعلى', 'Al-Ala', 'meccan', 19],
            [88, 'الغاشية', 'Al-Ghashiyah', 'meccan', 26],
            [89, 'الفجر', 'Al-Fajr', 'meccan', 30],
            [90, 'البلد', 'Al-Balad', 'meccan', 20],
            [91, 'الشمس', 'Ash-Shams', 'meccan', 15],
            [92, 'الليل', 'Al-Layl', 'meccan', 21],
            [93, 'الضحى', 'Ad-Duha', 'meccan', 11],
            [94, 'الشرح', 'Ash-Sharh', 'meccan', 8],
            [95, 'التين', 'At-Tin', 'meccan', 8],
            [96, 'العلق', 'Al-Alaq', 'meccan', 19],
            [97, 'القدر', 'Al-Qadr', 'meccan', 5],
            [98, 'البينة', 'Al-Bayyinah', 'medinan', 8],
            [99, 'الزلزلة', 'Az-Zalzalah', 'medinan', 8],
            [100, 'العاديات', 'Al-Adiyat', 'meccan', 11],
            [101, 'القارعة', 'Al-Qariah', 'meccan', 11],
            [102, 'التكاثر', 'At-Takathur', 'meccan', 8],
            [103, 'العصر', 'Al-Asr', 'meccan', 3],
            [104, 'الهمزة', 'Al-Humazah', 'meccan', 9],
            [105, 'الفيل', 'Al-Fil', 'meccan', 5],
            [106, 'قريش', 'Quraysh', 'meccan', 4],
            [107, 'الماعون', 'Al-Maun', 'meccan', 7],
            [108, 'الكوثر', 'Al-Kawthar', 'meccan', 3],
            [109, 'الكافرون', 'Al-Kafirun', 'meccan', 6],
            [110, 'النصر', 'An-Nasr', 'medinan', 3],
            [111, 'المسد', 'Al-Masad', 'meccan', 5],
            [112, 'الإخلاص', 'Al-Ikhlas', 'meccan', 4],
            [113, 'الفلق', 'Al-Falaq', 'meccan', 5],
            [114, 'الناس', 'An-Nas', 'meccan', 6],
        ];

        return array_map(fn (array $s) => [
            'order_index' => $s[0],
            'name_arabic' => $s[1],
            'name_english' => $s[2],
            'revelation_type' => $s[3],
            'ayahs_count' => $s[4],
        ], $raw);
    }
}
