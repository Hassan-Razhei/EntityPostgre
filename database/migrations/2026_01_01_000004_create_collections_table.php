<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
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
            $table->string('canonical_urn', 255)->nullable();
            $table->string('cover_path', 1000)->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('parent_id')->nullable();
            $table->jsonb('metadata')->default('{}');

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
            $table->index('created_by', 'idx_collections_created_by');
            $table->index('parent_id', 'idx_collections_parent_id');
            $table->unique('canonical_urn', 'collections_canonical_urn_key');
            $table->foreign('created_by', 'collections_created_by_fkey')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('collections', function (Blueprint $table) {
            $table->foreign('parent_id', 'collections_parent_id_fkey')->references('id')->on('collections')->nullOnDelete();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX IF NOT EXISTS idx_collections_metadata_gin ON collections USING GIN (metadata);');
        }
    }

    /**
     * التراجع عن المايجريشن لجدول collections.
     */
    public function down(): void
    {
        Schema::dropIfExists('collections');
    }
};
