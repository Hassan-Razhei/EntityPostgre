<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * تشغيل المايجريشن لجسر ربط المساهمين بالأصول (bookables) - CORR:719-729.
     */
    public function up(): void
    {
        Schema::create('bookables', function (Blueprint $table) {
            $table->comment('جسر ربط');

            // البيانات الأساسية
            $table->foreignUuid('booker_id')->constrained('bookers')->cascadeOnDelete()->comment('المساهم');
            $table->string('bookable_type', 50)->comment('نوع الأصل');
            $table->uuid('bookable_id')->comment('معرف الأصل');
            $table->string('role', 50)->comment('دور المساهم');
            $table->integer('order_index')->default(0)->comment('ترتيب المساهم');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');

            // الفهارس
            $table->primary(['booker_id', 'bookable_type', 'bookable_id', 'role']);
            $table->index(['bookable_type', 'bookable_id', 'role'], 'idx_bookables_entity');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE bookables ADD CONSTRAINT chk_bookables_role CHECK (role IN ('contributor', 'investigator', 'scribe', 'translator', 'reviser', 'reader', 'commentator', 'preface_writer'));");
        }
    }

    /**
     * التراجع عن المايجريشن لجدول bookables.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookables');
    }
};
