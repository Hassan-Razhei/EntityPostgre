<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول دور النشر وخزائن المخطوطات (publishers) - CORR:557-577.
     */
    public function up(): void
    {
        Schema::create('publishers', function (Blueprint $table) {
            $table->comment('دور النشر');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->bigInteger('serial_number')->autoIncrement()->unique()->comment('الرقم التسلسلي');
            $table->string('canonical_urn', 255)->nullable()->unique()->comment('المعرف الكوني');
            $table->string('name', 255)->comment('اسم الدار');
            $table->string('slug', 255)->unique()->comment('المعرف النصي');
            $table->string('country_code', 3)->nullable()->comment('كود الدولة');
            $table->string('city', 100)->nullable()->comment('المدينة');
            $table->text('address')->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->uuid('created_by')->nullable();
            $table->foreign('created_by', 'publishers_created_by_fkey')->references('id')->on('users')->nullOnDelete();

            // الملفات
            $table->string('website_url', 500)->nullable()->comment('الموقع الإلكتروني');
            $table->integer('establishment_year')->nullable()->comment('سنة التأسيس');
            $table->boolean('is_academic')->default(false)->comment('دار نشر');
            $table->string('logo_path', 1000)->nullable()->comment('مسار الشعار');

            // الميتاداتا
            $table->jsonb('metadata')->default('{}')->comment('البيانات الوصفية');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index('slug', 'idx_publishers_slug');
            $table->index('country_code', 'idx_publishers_country');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX IF NOT EXISTS idx_publishers_metadata_gin ON publishers USING GIN (metadata);');
        }
    }

    /**
     * التراجع عن المايجريشن لجدول publishers.
     */
    public function down(): void
    {
        Schema::dropIfExists('publishers');
    }
};
