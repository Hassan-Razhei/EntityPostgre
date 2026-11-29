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
    public function run(): void
    {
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
            $date = now()->subDays($day)->startOfDay()->addHours(random_int(8, 20));
            $perDay = random_int(3, 12);

            for ($i = 0; $i < $perDay; $i++) {
                $factory = AiUsageLog::factory()->state([
                    'user_id' => $users->random(),
                    'created_at' => $date->copy()->addMinutes(random_int(0, 600)),
                ]);

                if (random_int(1, 100) <= 20) {
                    $factory = $factory->embedding();
                }

                $factory->create();
                $created++;
            }
        }

        $this->command?->info("Seeded {$created} AI usage logs across 30 days.");
    }
}
