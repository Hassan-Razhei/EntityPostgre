<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * إضافة الحذف الناعم لجدول الخزائن (shelves).
     *
     * ⚠️ تنبيه معماري: الوثيقة الحاكمة (3.3، سطر 580–591) تُعرّف shelves بلا deleted_at.
     * هذه الإضافة مخالفة موثّقة للدستور، اعتُمدت بقرار المالك (2026-11-29) لتوافق
     * نموذج Shelf الذي يستخدم SoftDeletes. أي مراجعة لاحقة للدستور يجب أن تثبّتها أو تلغيها.
     */
    public function up(): void
    {
        Schema::table('shelves', function (Blueprint $table) {
            $table->timestampTz('deleted_at', 6)->nullable()->index()->comment('ختم الحذف');
        });
    }

    public function down(): void
    {
        Schema::table('shelves', function (Blueprint $table) {
            $table->dropIndex(['deleted_at']);
            $table->dropColumn('deleted_at');
        });
    }
};
