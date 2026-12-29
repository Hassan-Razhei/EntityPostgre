<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لسجل المساهمين والمحققين (bookers) - CORR:685-704.
     */
    public function up(): void
    {
        Schema::create('bookers', function (Blueprint $table) {
            $table->comment('المحققون');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->bigInteger('serial_number')->autoIncrement()->unique()->comment('الرقم التسلسلي');
            $table->string('canonical_urn', 255)->nullable()->unique()->comment('المعرف الكوني');
            $table->string('name', 255)->comment('الاسم');
            $table->string('full_name', 500)->nullable()->comment('الاسم الكامل');
            $table->string('slug', 255)->unique()->comment('المعرف النصي');
            $table->string('type', 50)->default('person')->comment('نوع المساهم');
            $table->integer('death_hijri_year')->nullable()->comment('سنة الوفاة');
            $table->string('country', 100)->nullable()->comment('الدولة');
            $table->string('city', 100)->nullable();
            $table->string('era', 100)->nullable();
            $table->uuid('created_by')->nullable();
            $table->text('bio')->nullable()->comment('الترجمة');

            // الميتاداتا
            $table->jsonb('metadata')->default('{}')->comment('البيانات الوصفية');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index('slug', 'idx_bookers_slug');
            $table->index('type', 'idx_bookers_type');
            $table->foreign('created_by', 'bookers_created_by_fkey')->references('id')->on('users')->nullOnDelete();
        });

        // قيد الجدول المحوري الذي سُبق في الترتيب (bookers يُنشأ في 000015)
        Schema::table('bookables', function (Blueprint $table) {
            $table->foreign('booker_id')->references('id')->on('bookers')->cascadeOnDelete();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE bookers ADD CONSTRAINT chk_bookers_type CHECK (type IN ('person', 'organization', 'committee', 'academy'));");
            DB::statement('CREATE INDEX IF NOT EXISTS idx_bookers_metadata_gin ON bookers USING GIN (metadata);');
        }
    }

    /**
     * التراجع عن المايجريشن لجدول bookers.
     */
    public function down(): void
    {
        // إزالة قيد المفتاح الأجنبي التابع قبل حذف الجدول
        Schema::table('bookables', function (Blueprint $table) {
            $table->dropForeign(['booker_id']);
        });

        Schema::dropIfExists('bookers');
    }
};
