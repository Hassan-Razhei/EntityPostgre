<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجدول الصندوق الصادر لعمليات الشجرة الضخمة (pending_tree_operations).
     */
    public function up(): void
    {
        $isPgsql = Schema::getConnection()->getDriverName() === 'pgsql';

        Schema::create('pending_tree_operations', function (Blueprint $table) use ($isPgsql) {
            $table->comment('الصندوق الصادر');

            // البيانات الأساسية
            $table->bigIncrements('id')->comment('المعرّف التسلسلي');
            $table->string('entity_type', 50)->comment('نوع الأصل');
            $table->uuid('entity_id')->comment('معرف الأصل');
            if (! $isPgsql) {
                $table->text('root_path')->comment('مسار الجذر');
            }
            $table->string('operation', 30)->comment('نوع العملية');
            $table->uuid('created_by')->nullable();
            $table->jsonb('payload')->nullable();
            $table->foreign('created_by', 'pending_tree_operations_created_by_fkey')->references('id')->on('users')->nullOnDelete();

            // التواريخ
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');
            $table->string('status', 20)->default('pending')->comment('حالة المعالجة');
            $table->integer('attempts')->default(0)->comment('عدد المحاولات');
            $table->text('last_error')->nullable()->comment('آخر خطأ');
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإدراج');
            $table->timestampTz('processed_at', 6)->nullable()->comment('اكتمال المعالجة');
        });

        if ($isPgsql) {
            $statements = [
                'ALTER TABLE pending_tree_operations ADD COLUMN root_path LTREE NOT NULL;',
                "COMMENT ON COLUMN pending_tree_operations.root_path IS 'مسار الجذر';",
                "ALTER TABLE pending_tree_operations ADD CONSTRAINT chk_pending_operation CHECK (operation IN ('soft_delete', 'restore', 'hard_delete'));",
                "ALTER TABLE pending_tree_operations ADD CONSTRAINT chk_pending_status CHECK (status IN ('pending', 'processing', 'completed', 'failed'));",
                "CREATE INDEX IF NOT EXISTS idx_pending_tree_ops ON pending_tree_operations(status, created_at) WHERE status = 'pending';",
            ];
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
        }
    }

    /**
     * التراجع عن المايجريشن لجدول pending_tree_operations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pending_tree_operations');
    }
};
