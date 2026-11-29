<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * تشغيل المايجريشن لجدول الخزائن والأرفف المادية (shelves) - CORR:579-593.
     */
    public function up(): void
    {
        Schema::create('shelves', function (Blueprint $table) {
            $table->comment('الخزائن');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->string('name', 255)->comment('اسم الخزانة');
            $table->string('slug', 255)->unique()->comment('المعرف النصي');
            $table->string('library_name', 255)->nullable()->comment('دار الكتب');
            $table->string('hall_name', 100)->nullable()->comment('القاعة');
            $table->string('cabinet_number', 50)->nullable()->comment('رقم الدولاب');
            $table->string('shelf_number', 50)->nullable()->comment('رقم الرف');

            // الوصف والمحتوى
            $table->text('description')->nullable()->comment('الوصف');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');

            // الفهارس
            $table->index('slug', 'idx_shelves_slug');
        });
    }

    /**
     * التراجع عن المايجريشن لجدول shelves.
     */
    public function down(): void
    {
        Schema::dropIfExists('shelves');
    }
};
