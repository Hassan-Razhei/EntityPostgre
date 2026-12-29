<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول المرئيات (videos) - CORR:475-542.
     */
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->comment('المرئيات');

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
            $table->uuid('base_video_id')->nullable();
            $table->string('animated_preview_path', 1000)->nullable();
            $table->integer('season_number')->nullable()->comment('رقم الموسم');
            $table->integer('episode_number')->nullable()->comment('رقم الحلقة');
            $table->string('event_name', 255)->nullable()->comment('اسم الفعالية');
            $table->date('recording_date')->nullable()->comment('تاريخ التسجيل');
            $table->integer('recording_hijri_year')->nullable()->comment('سنة التسجيل');
            $table->string('recording_location', 255)->nullable()->comment('مكان التسجيل');
            $table->string('recording_city', 100)->nullable()->comment('مدينة التسجيل');
            $table->string('recording_country', 100)->nullable()->comment('دولة التسجيل');
            $table->bigInteger('duration_ms')->default(0)->comment('المدة');
            $table->string('resolution', 20)->nullable()->comment('دقة العرض');
            $table->integer('width_pixels')->nullable()->comment('العرض');
            $table->integer('height_pixels')->nullable()->comment('الارتفاع');
            $table->decimal('frame_rate', 5, 2)->nullable()->comment('معدل الإطارات');
            $table->string('format', 20)->default('mp4')->comment('صيغة الملف');
            $table->string('video_codec', 50)->nullable()->comment('ترميز الفيديو');
            $table->string('audio_codec', 50)->nullable()->comment('ترميز الصوت');
            $table->integer('bitrate')->nullable()->comment('معدل البت');

            // الملفات
            $table->bigInteger('file_size_bytes')->default(0)->comment('حجم الملف');
            $table->char('file_checksum', 64)->nullable()->comment('بصمة الملف');
            $table->string('stream_url', 1000)->nullable()->comment('رابط البث');
            $table->string('external_id', 255)->nullable()->comment('معرّف المنصة');
            $table->string('file_path', 1000)->nullable()->comment('مسار الملف');
            $table->string('folder', 1000)->nullable();
            $table->string('cover_path', 1000)->nullable()->comment('مسار الغلاف');
            $table->string('thumbnail_path', 1000)->nullable()->comment('مسار الصورة');
            $table->integer('scenes_count')->default(0)->comment('عدد المشاهد');
            $table->integer('slides_count')->default(0)->comment('عدد الشرائح');
            $table->integer('segments_count')->default(0)->comment('عدد المقاطع');
            $table->string('transcription_status', 30)->default('not_started')->comment('حالة التفريغ');
            $table->foreignUuid('transcriber_id')->nullable()->constrained('users')->nullOnDelete()->comment('المفرّغ');

            // التواريخ
            $table->timestampTz('file_last_modified_at', 6)->nullable();
            $table->timestampTz('transcription_completed_at', 6)->nullable()->comment('اكتمال التفريغ');
            $table->foreignUuid('audio_id')->nullable()->constrained('audios')->nullOnDelete()->comment('المسار الصوتي');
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
            $table->integer('plays_count')->default(0)->comment('عدد المشاهدات');
            $table->integer('downloads_count')->default(0)->comment('عدد التنزيلات');
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index(['series_id', 'season_number', 'episode_number'], 'idx_videos_series_season_ep');
            $table->index(['content_type', 'status'], 'idx_videos_content_status');
            $table->index(['audio_id', 'status'], 'idx_videos_audio_status');
            $table->index(['book_id', 'status'], 'idx_videos_book_status');
            $table->index(['recording_hijri_year', 'status'], 'idx_videos_year_status');
            $table->index('external_id', 'idx_videos_external_id');
            $table->index('canonical_urn', 'idx_videos_canonical_urn');
            $table->index('base_video_id', 'idx_videos_base_video_id');
            $table->index('keep_priority', 'idx_videos_keep_priority');
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->foreign('base_video_id', 'videos_base_video_id_fkey')->references('id')->on('videos')->nullOnDelete();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            $statements = [
                "ALTER TABLE videos ADD CONSTRAINT chk_videos_status CHECK (status IN ('draft', 'transcribed', 'verified', 'revised', 'curriculum', 'published'));",
                "ALTER TABLE videos ADD CONSTRAINT chk_videos_transcription CHECK (transcription_status IN ('not_started', 'in_progress', 'reviewed', 'final'));",
                'CREATE INDEX IF NOT EXISTS idx_videos_metadata_gin ON videos USING GIN (metadata);',
                'CREATE INDEX IF NOT EXISTS idx_videos_is_restricted ON videos (status, id) WHERE is_restricted = true;',
                'CREATE UNIQUE INDEX uq_videos_event_copy_symbol ON videos (event_code, copy_symbol);',
            ];
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
        }
    }

    /**
     * التراجع عن المايجريشن لجدول videos.
     */
    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
