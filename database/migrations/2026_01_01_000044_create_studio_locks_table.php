<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * تشغيل المايجريشن لجدول أقفال الاستوديو التحريري السريع (studio_locks) - الوثيقة الحاكمة (ADR-013).
     * التثبيت: UNLOGGED + node_id مفتاحاً، بلا عمود node_type وبلا FKs؛ التمييز في طبقة الخدمة بالنطاق.
     */
    public function up(): void
    {
        Schema::create('studio_locks', function (Blueprint $table) {
            $table->comment('أقفال التحرير');

            // البيانات الأساسية
            $table->uuid('node_id')->primary()->comment('معرف العقدة');
            $table->uuid('user_id')->comment('حائز القفل');
            $table->string('lock_token', 100)->comment('رمز القفل');

            // التواريخ
            $table->timestampTz('locked_at', 6)->useCurrent()->comment('حيازة القفل');
            $table->timestampTz('expires_at', 6)->comment('انتهاء صلاحية');

            // الفهارس
            $table->index('expires_at', 'idx_studio_locks_expires');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            $statements = [
                'ALTER TABLE studio_locks SET UNLOGGED;',
                <<<'SQL'
                CREATE OR REPLACE FUNCTION cleanup_orphaned_locks()
                RETURNS INTEGER AS $$
                DECLARE
                    v_deleted_count INTEGER;
                BEGIN
                    DELETE FROM studio_locks
                    WHERE expires_at < NOW()
                       OR NOT EXISTS (SELECT 1 FROM users WHERE id = studio_locks.user_id);
                    GET DIAGNOSTICS v_deleted_count = ROW_COUNT;
                    RETURN v_deleted_count;
                END;
                $$ LANGUAGE plpgsql
                SQL,
            ];
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
        }
    }

    /**
     * التراجع عن المايجريشن لجدول studio_locks.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('DROP FUNCTION IF EXISTS cleanup_orphaned_locks();');
        }
        Schema::dropIfExists('studio_locks');
    }
};
