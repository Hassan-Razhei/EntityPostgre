<?php

namespace Database\Seeders;

use App\Models\AiUsageLog;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * بذر سجلات استهلاك المساعد الذكي (لوحة القياسات والتكلفة).
 * البيانات تجريبية واضحة (ليست استهلاكاً حقيقياً)؛ ولا يعمل إلا إذا كان الجدول فارغاً
 * حتى تبقى إعادة البذر بلا تراكم.
 */
class AiUsageLogSeeder extends Seeder
{
    /** بذرة ثابتة لضمان تكرارية النتيجة بين التشغيلات. */
    private const RANDOM_SEED = 20261130;

    public function run(): void
    {
        mt_srand(self::RANDOM_SEED);

        if (AiUsageLog::query()->exists()) {
            $this->command?->info('AI usage logs already present; seeder skipped.');

            return;
        }

        $users = User::query()->whereIn('role', ['super_admin', 'editor', 'chief_editor', 'cataloger', 'researcher'])
            ->pluck('id');

        if ($users->isEmpty()) {
            $this->command?->warn('تعذّر بذر سجلات الاستهلاك: لا مستخدمين.');

            return;
        }

        $created = 0;

        // توزيع على آخر 30 يوماً
        for ($day = 29; $day >= 0; $day--) {
            $date = now()->subDays($day)->startOfDay()->addHours(mt_rand(8, 20));
            $perDay = mt_rand(3, 12);

            for ($i = 0; $i < $perDay; $i++) {
                $factory = AiUsageLog::factory()->state([
                    'user_id' => $users->values()[mt_rand(0, $users->count() - 1)],
                    'created_at' => $date->copy()->addMinutes(mt_rand(0, 600)),
                ]);

                if (mt_rand(1, 100) <= 20) {
                    $factory = $factory->embedding();
                }

                $factory->create();
                $created++;
            }
        }

        $this->command?->info("Seeded {$created} AI usage logs across 30 days.");
    }
}
