<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول اللغات المعيارية (languages) - CORR:544-555.
     */
    public function up(): void
    {
        Schema::create('languages', function (Blueprint $table) {
            $table->comment('اللغات');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->string('code', 10)->unique()->comment('كود اللغة');
            $table->string('name_arabic', 100)->comment('الاسم بالعربية');
            $table->string('name_native', 100)->comment('الاسم الأصلي');
            $table->string('name_en', 100)->nullable();
            $table->string('direction', 3)->default('rtl')->comment('اتجاه الكتابة');
            $table->boolean('is_active')->default(true)->comment('حالة التفعيل');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->default(DB::raw('now()'));

            // الفهارس
            $table->index('code', 'idx_languages_code');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE languages ADD CONSTRAINT chk_languages_direction CHECK (direction IN ('rtl', 'ltr'));");
        }
    }

    /**
     * التراجع عن المايجريشن لجدول languages.
     */
    public function down(): void
    {
        Schema::dropIfExists('languages');
    }
};
