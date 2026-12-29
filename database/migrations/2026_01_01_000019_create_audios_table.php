<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول الصوتيات (audios) - CORR:414-472.
     */
    public function up(): void
    {
        Schema::create('audios', function (Blueprint $table) {
            $table->comment('الصوتيات');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->bigInteger('serial_number')->autoIncrement()->unique()->comment('الرقم التسلسلي');
            $table->string('canonical_urn', 255)->nullable()->unique()->comment('المعرف الكوني');
            $table->string('title', 500)->comment('اسم الملف');
            $table->string('subtitle', 500)->nullable()->comment('العنوان الفرعي');
            $table->string('slug', 255)->unique()->comment('المعرف النصي');
            $table->string('event_code', 50)->nullable()->comment('رمز الحدث');
            $table->string('copy_symbol', 20)->nullable()->comment('رمز التسجيل');
            $table->string('status', 30)->default('draft')->comment('حالة التسجيل');
            $table->boolean('is_restricted')->default(false)->comment('الكيان مقيد ويحتاج صلاحية استعراض خاصة');

            // الوصف والمحتوى
            $table->string('content_type', 50)->default('lecture')->comment('نوع المحتوى');
            $table->string('speaker', 255)->nullable()->comment('المتحدث');
            $table->foreignUuid('series_id')->nullable()->constrained('series')->nullOnDelete()->comment('السلسلة');
            $table->uuid('base_audio_id')->nullable();
            $table->integer('episode_number')->nullable()->comment('رقم الحلقة');
            $table->string('event_name', 255)->nullable()->comment('اسم الفعالية');
            $table->date('recording_date')->nullable()->comment('تاريخ التسجيل');
            $table->integer('recording_hijri_year')->nullable()->comment('سنة التسجيل');
            $table->string('recording_location', 255)->nullable()->comment('مكان التسجيل');
            $table->string('recording_city', 100)->nullable()->comment('مدينة التسجيل');
            $table->string('recording_country', 100)->nullable()->comment('دولة التسجيل');
            $table->bigInteger('duration_ms')->default(0)->comment('المدة');

            // الملفات
            $table->string('file_path', 1000)->nullable()->comment('مسار الملف');
            $table->string('folder', 1000)->nullable();
            $table->string('cover_path', 1000)->nullable()->comment('مسار الغلاف');
            $table->string('stream_url', 1000)->nullable()->comment('رابط البث');
            $table->string('external_id', 255)->nullable()->comment('معرّف المنصة');
            $table->bigInteger('file_size_bytes')->default(0)->comment('حجم الملف');
            $table->string('format', 20)->default('mp3')->comment('صيغة الملف');
            $table->integer('bitrate')->nullable()->comment('معدل البت');
            $table->integer('sample_rate')->nullable()->comment('معدل العينات');
            $table->string('channels', 20)->default('mono')->comment('عدد القنوات');
            $table->char('file_checksum', 64)->nullable()->comment('بصمة الملف');
            $table->jsonb('waveform_data')->nullable()->comment('القمم الترددية');
            $table->string('transcription_status', 30)->default('not_started')->comment('حالة التفريغ');
            $table->foreignUuid('transcriber_id')->nullable()->constrained('users')->nullOnDelete()->comment('المفرّغ');

            // التواريخ
            $table->timestampTz('file_last_modified_at', 6)->nullable();
            $table->timestampTz('transcription_completed_at', 6)->nullable()->comment('اكتمال التفريغ');
            $table->integer('segments_count')->default(0)->comment('عدد المقاطع');
            $table->foreignUuid('book_id')->nullable()->constrained('books')->nullOnDelete()->comment('المصنف المرتبط');
            $table->foreignUuid('language_id')->nullable()->constrained('languages')->nullOnDelete()->comment('اللغة');
            $table->text('abstract')->nullable()->comment('المستخلص');
            $table->text('description')->nullable()->comment('الوصف');

            // الميتاداتا
            $table->jsonb('metadata')->default('{}')->comment('البيانات الوصفية');
            $table->smallInteger('keep_priority')->default(DB::raw('1'));
            $table->string('license_type', 50)->default('public_domain')->comment('نوع الترخيص');
            $table->string('copyright_status', 50)->default('unknown')->comment('حالة حقوق');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete()->comment('المنشئ');
            $table->boolean('is_featured')->default(false)->comment('التسجيل مميز');
            $table->integer('views_count')->default(0)->comment('عدد المشاهدات');
            $table->integer('plays_count')->default(0)->comment('عدد الاستماعات');
            $table->integer('downloads_count')->default(0)->comment('عدد التنزيلات');
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index(['series_id', 'episode_number'], 'idx_audios_series_episode');
            $table->index(['content_type', 'status'], 'idx_audios_content_status');
            $table->index(['book_id', 'status'], 'idx_audios_book_status');
            $table->index(['recording_hijri_year', 'status'], 'idx_audios_year_status');
            $table->index('external_id', 'idx_audios_external_id');
            $table->index('canonical_urn', 'idx_audios_canonical_urn');
            $table->index('base_audio_id', 'idx_audios_base_audio_id');
            $table->index('keep_priority', 'idx_audios_keep_priority');
        });

        Schema::table('audios', function (Blueprint $table) {
            $table->foreign('base_audio_id', 'audios_base_audio_id_fkey')->references('id')->on('audios')->nullOnDelete();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            $statements = [
                "ALTER TABLE audios ADD CONSTRAINT chk_audios_status CHECK (status IN ('draft', 'transcribed', 'verified', 'revised', 'curriculum', 'published'));",
                "ALTER TABLE audios ADD CONSTRAINT chk_audios_transcription CHECK (transcription_status IN ('not_started', 'in_progress', 'reviewed', 'final'));",
                'CREATE INDEX IF NOT EXISTS idx_audios_metadata_gin ON audios USING GIN (metadata);',
                'CREATE INDEX IF NOT EXISTS idx_audios_is_restricted ON audios (status, id) WHERE is_restricted = true;',
                'CREATE UNIQUE INDEX uq_audios_event_copy_symbol ON audios (event_code, copy_symbol);',
            ];
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
        }
    }

    /**
     * التراجع عن المايجريشن لجدول audios.
     */
    public function down(): void
    {
        Schema::dropIfExists('audios');
    }
};
