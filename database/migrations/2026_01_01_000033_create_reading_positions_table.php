<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول مواضع القراءة (reading_positions) - CORR:1526-1550.
     */
    public function up(): void
    {
        Schema::create('reading_positions', function (Blueprint $table) {
            $table->comment('مواضع القراءة');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete()->comment('المستخدم');
            $table->string('entity_type', 50)->comment('نوع الأصل');
            $table->uuid('entity_id')->comment('معرف الأصل');
            $table->foreignUuid('node_id')->nullable()->constrained('content_nodes')->nullOnDelete()->comment('العقدة النشطة');
            $table->string('node_slug', 255)->nullable()->comment('المعرف النصي');
            $table->string('anchor_id', 100)->nullable()->comment('الموضع الذري');
            $table->integer('page_number')->nullable()->comment('الصفحة المادية');
            $table->integer('folio_number')->nullable();
            $table->string('folio_side', 2)->nullable();
            $table->integer('scroll_offset')->default(0)->comment('إزاحة التمرير');
            $table->decimal('timestamp', 10, 3)->nullable()->comment('موضع التشغيل');
            $table->bigInteger('playback_position_ms')->nullable();
            $table->string('device_info', 255)->nullable();
            $table->decimal('progress_percentage', 5, 2)->default(0.00)->comment('نسبة التقدم');

            // التواريخ
            $table->timestampTz('last_read_at', 6)->useCurrent()->comment('آخر قراءة');
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->unique(['user_id', 'entity_type', 'entity_id'], 'uq_user_entity_reading_pos');
            $table->index(['user_id', 'last_read_at'], 'idx_reading_positions_user');
            $table->index(['entity_type', 'entity_id'], 'idx_reading_positions_entity');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE reading_positions ADD CONSTRAINT chk_reading_positions_progress CHECK (progress_percentage BETWEEN 0.00 AND 100.00);');
        }
    }

    /**
     * التراجع عن المايجريشن لجدول reading_positions.
     */
    public function down(): void
    {
        Schema::dropIfExists('reading_positions');
    }
};
