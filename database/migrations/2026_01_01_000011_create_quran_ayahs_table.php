<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول آيات القرآن الكريم (quran_ayahs).
     */
    public function up(): void
    {
        $isPgsql = Schema::getConnection()->getDriverName() === 'pgsql';

        Schema::create('quran_ayahs', function (Blueprint $table) use ($isPgsql) {
            $table->comment('الآيات');

            // البيانات الأساسية
            $table->integer('id')->primary()->comment('رقم الآية');
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique()->comment('معرّف UUID');
            if (! $isPgsql) {
                $table->string('canonical_urn', 255)->unique()->comment('المعرف الكوني');
            }
            $table->smallInteger('surah_id')->comment('السورة');
            $table->foreign('surah_id')->references('id')->on('quran_surahs')->restrictOnDelete();
            $table->smallInteger('ayah_number')->comment('رقم الآية');
            $table->smallInteger('juz')->comment('الجزء');
            $table->smallInteger('hizb')->comment('الحزب');
            $table->smallInteger('rub')->comment('الربع');
            $table->smallInteger('page')->comment('صفحة المصحف');
            $table->smallInteger('manzil')->nullable()->comment('المنازل');
            $table->string('sajdah_type', 20)->nullable()->comment('سجدة التلاوة');

            // الوصف والمحتوى
            $table->text('text_uthmani')->comment('الرسم العثماني');
            $table->text('text_imlaei')->comment('الرسم الإملائي');
            $table->jsonb('content_json')->comment('وثيقة المحرر');

            // الميتاداتا
            $table->jsonb('metadata')->default('{}')->comment('أسباب النزول');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
        });

        if ($isPgsql) {
            $statements = [
                <<<'SQL'
                ALTER TABLE quran_ayahs ADD COLUMN canonical_urn VARCHAR(255)
                    GENERATED ALWAYS AS ('urn:entity:quran:ayah:' || surah_id::text || ':' || ayah_number::text) STORED
                SQL,
                "COMMENT ON COLUMN quran_ayahs.canonical_urn IS 'المعرف الكوني';",
                'CREATE UNIQUE INDEX IF NOT EXISTS idx_quran_ayahs_canonical_urn ON quran_ayahs(canonical_urn);',
                'ALTER TABLE quran_ayahs ADD CONSTRAINT uq_surah_ayah UNIQUE (surah_id, ayah_number);',
                'ALTER TABLE quran_ayahs ADD CONSTRAINT chk_juz CHECK (juz BETWEEN 1 AND 30);',
                'ALTER TABLE quran_ayahs ADD CONSTRAINT chk_hizb CHECK (hizb BETWEEN 1 AND 60);',
                'ALTER TABLE quran_ayahs ADD CONSTRAINT chk_page CHECK (page BETWEEN 1 AND 604);',
                'ALTER TABLE quran_ayahs ADD CONSTRAINT chk_manzil CHECK (manzil IS NULL OR manzil BETWEEN 1 AND 7);',
                "ALTER TABLE quran_ayahs ADD CONSTRAINT chk_sajdah_type CHECK (sajdah_type IS NULL OR sajdah_type IN ('recommended', 'obligatory'));",
                'CREATE INDEX IF NOT EXISTS idx_quran_ayahs_uuid ON quran_ayahs(uuid);',
                'CREATE INDEX IF NOT EXISTS idx_quran_ayahs_surah_ayah ON quran_ayahs(surah_id, ayah_number);',
                'CREATE INDEX IF NOT EXISTS idx_quran_ayahs_juz_page ON quran_ayahs(juz, page);',
                'CREATE INDEX IF NOT EXISTS idx_quran_ayahs_imlaei_trgm ON quran_ayahs USING GIN (text_imlaei gin_trgm_ops);',
            ];
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
        }
    }

    /**
     * التراجع عن المايجريشن لجدول quran_ayahs.
     */
    public function down(): void
    {
        Schema::dropIfExists('quran_ayahs');
    }
};
