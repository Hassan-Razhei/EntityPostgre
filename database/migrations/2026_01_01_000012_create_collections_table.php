<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * تشغيل المايجريشن لجدول المجموعات المختارة (collections) - CORR:1437-1452.
     */
    public function up(): void
    {
        Schema::create('collections', function (Blueprint $table) {
            $table->comment('المجموعات المختارة');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->bigInteger('serial_number')->autoIncrement()->unique()->comment('الرقم التسلسلي');
            $table->foreignUuid('user_id')->nullable()->constrained('users')->cascadeOnDelete()->comment('الباحث');
            $table->string('name', 255)->comment('اسم المجموعة');
            $table->string('slug', 255)->nullable()->comment('المعرف النصي');

            // الوصف والمحتوى
            $table->text('description')->nullable()->comment('الوصف');
            $table->boolean('is_public')->default(false)->comment('نوع المجموعة');
            $table->integer('items_count')->default(0)->comment('عدد المواد');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index(['user_id', 'is_public'], 'idx_collections_user');
            $table->index('slug', 'idx_collections_slug');
        });
    }

    /**
     * التراجع عن المايجريشن لجدول collections.
     */
    public function down(): void
    {
        Schema::dropIfExists('collections');
    }
};
