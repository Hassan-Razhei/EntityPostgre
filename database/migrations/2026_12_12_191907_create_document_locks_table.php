<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('document_locks', function (Blueprint $table) {
            $table->comment('أقفال تحرير المستند الكامل (Full View)');

            $table->id();
            $table->string('entity_type', 32)->comment('book|manuscript|audio|video');
            $table->uuid('entity_id')->comment('معرف الكيان');
            $table->uuid('user_id')->comment('حائز القفل');
            $table->string('lock_token', 100)->comment('رمز القفل');
            $table->timestampTz('locked_at', 6)->useCurrent()->comment('حيازة القفل');
            $table->timestampTz('expires_at', 6)->comment('انتهاء صلاحية');
            $table->timestamps();

            $table->unique(['entity_type', 'entity_id'], 'uniq_document_locks_entity');
            $table->index('expires_at', 'idx_document_locks_expires');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE document_locks SET UNLOGGED;');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_locks');
    }
};
