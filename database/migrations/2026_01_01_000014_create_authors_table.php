<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لسجل الأعلام والمؤلفين (authors) - CORR:642-683.
     */
    public function up(): void
    {
        Schema::create('authors', function (Blueprint $table) {
            $table->comment('الأعلام');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->bigInteger('serial_number')->autoIncrement()->unique()->comment('الرقم التسلسلي');
            $table->string('canonical_urn', 255)->nullable()->unique()->comment('المعرف الكوني');
            $table->string('full_name', 500)->comment('الاسم والنسب');
            $table->string('famous_name', 255)->comment('الاسم المشهور');
            $table->string('kunya', 100)->nullable()->comment('الكنية');
            $table->string('laqab', 100)->nullable()->comment('اللقب');
            $table->string('nisba', 255)->nullable()->comment('النسبة');
            $table->string('slug', 255)->unique()->comment('المعرف النصي');
            $table->integer('birth_hijri_year')->nullable()->comment('سنة الولادة');
            $table->integer('death_hijri_year')->nullable()->comment('سنة الوفاة');
            $table->integer('birth_gregorian_year')->nullable()->comment('سنة الولادة');
            $table->integer('death_gregorian_year')->nullable()->comment('سنة الوفاة');
            $table->smallInteger('century_hijri')->nullable()->comment('القرن الهجري');
            $table->string('madhab', 100)->nullable()->comment('المذهب الفقهي');
            $table->string('original_region', 255)->nullable()->comment('الإقليم');
            $table->text('bio')->nullable()->comment('الترجمة');
            $table->string('viaf_id', 50)->nullable()->comment('المعرف الدولي');
            $table->string('wikidata_id', 50)->nullable()->comment('المعرف العالمي');
            $table->boolean('is_verified')->default(false)->comment('الضبط الاستنادي');
            $table->boolean('is_classical')->default(true);
            $table->integer('views_count')->default(0);
            $table->uuid('created_by')->nullable();

            // الملفات
            $table->string('avatar_path', 1000)->nullable()->comment('مسار الصورة');

            // الميتاداتا
            $table->jsonb('metadata')->default('{}')->comment('البيانات الوصفية');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index('famous_name', 'idx_authors_famous_name');
            $table->index('death_hijri_year', 'idx_authors_death_hijri');
            $table->index('century_hijri', 'idx_authors_century');
            $table->index('madhab', 'idx_authors_madhab');
            $table->index('viaf_id', 'idx_authors_viaf');
            $table->index('canonical_urn', 'idx_authors_canonical_urn');
            $table->foreign('created_by', 'authors_created_by_fkey')->references('id')->on('users')->nullOnDelete();
        });

        // قيود الجداول المحورية التي سُبقت في الترتيب (authors يُنشأ في 000014)
        Schema::table('authorables', function (Blueprint $table) {
            $table->foreign('author_id')->references('id')->on('authors')->cascadeOnDelete();
        });
        Schema::table('series', function (Blueprint $table) {
            $table->foreign('author_id')->references('id')->on('authors')->nullOnDelete();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE authors ADD CONSTRAINT chk_authors_century CHECK (century_hijri IS NULL OR century_hijri BETWEEN 1 AND 15);');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_authors_metadata_gin ON authors USING GIN (metadata);');
        }
    }

    /**
     * التراجع عن المايجريشن لجدول authors.
     */
    public function down(): void
    {
        // إزالة قيود المفاتيح الأجنبية التابعة قبل حذف الجدول
        Schema::table('authorables', function (Blueprint $table) {
            $table->dropForeign(['author_id']);
        });
        Schema::table('series', function (Blueprint $table) {
            $table->dropForeign(['author_id']);
        });

        Schema::dropIfExists('authors');
    }
};
