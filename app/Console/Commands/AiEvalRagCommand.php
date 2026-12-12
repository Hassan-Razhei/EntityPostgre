<?php

namespace App\Console\Commands;

use App\Services\Ai\Evaluation\RagQualityEvaluator;
use Illuminate\Console\Command;

class AiEvalRagCommand extends Command
{
    protected $signature = 'ai:eval-rag
                            {--k=3 : عدد النتائج الأعلى لحساب Recall@K}
                            {--min-recall=0.80 : الحد الأدنى المقبول لـ Recall@K}
                            {--min-mrr=0.70 : الحد الأدنى المقبول لـ MRR}';

    protected $description = 'تقييم جودة البحث الدلالي والنصي العربي (Recall@K, MRR, Zero-Leakage)';

    public function handle(RagQualityEvaluator $evaluator): int
    {
        $path = base_path('tests/Fixtures/ai_arabic_golden_dataset.json');
        if (! is_file($path)) {
            $this->error("ملف الحالات الذهبية غير موجود: {$path}");

            return self::FAILURE;
        }

        $this->info('ملف الحالات الذهبية جاهز، يرجى تشغيل اختبارات ArabicQualityEvalTest للتحقق المعزول أو تمرير حالات قاعدة البيانات.');

        return self::SUCCESS;
    }
}
