<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * تشغيل المايجريشن لجدول السلاسل العلمية (series) - CORR:1418-1434.
     */
    public function up(): void
    {
        Schema::create('series', function (Blueprint $table) {
            $table->comment('السلاسل');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->bigInteger('serial_number')->autoIncrement()->unique()->comment('الرقم التسلسلي');
            $table->string('title', 255)->comment('عنوان السلسلة');
            $table->string('slug', 255)->nullable()->unique()->comment('المعرف النصي');

            // الوصف والمحتوى
            $table->text('description')->nullable()->comment('الوصف');
            $table->foreignUuid('author_id')->nullable()->constrained('authors')->nullOnDelete()->comment('عالم السلسلة');
            $table->integer('items_count')->default(0)->comment('عدد الأجزاء');
            $table->integer('order_column')->default(0)->comment('ترتيب السلسلة');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index('author_id', 'idx_series_author');
            $table->index('slug', 'idx_series_slug');
        });
    }

    /**
     * التراجع عن المايجريشن لجدول series.
     */
    public function down(): void
    {
        Schema::dropIfExists('series');
    }
};
