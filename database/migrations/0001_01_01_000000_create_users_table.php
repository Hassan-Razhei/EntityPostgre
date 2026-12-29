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
        Schema::create('users', function (Blueprint $table) {
            $table->comment('المستخدمون');

            $table->uuid('id')->primary()->comment('المعرّف');
            $table->string('name')->comment('الاسم');
            $table->string('email')->unique()->comment('البريد');
            $table->string('role', 50)->default('guest')->index()->comment('الدور');
            $table->boolean('is_active')->default(true)->index()->comment('نشط');
            $table->timestampTz('email_verified_at', 6)->nullable()->comment('التحقق');
            $table->string('password')->comment('المرور');
            $table->jsonb('metadata')->default('{}')->comment('البيانات');
            $table->string('last_studio_type')->nullable()->comment('الاستوديو');
            $table->string('last_studio_slug')->nullable()->comment('الأصل');
            $table->string('last_studio_child_id')->nullable()->comment('العقدة');
            $table->rememberToken();
            $table->timestampsTz(6);
            $table->timestampTz('deleted_at', 6)->nullable();

            $table->index('created_at', 'idx_users_created_at');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX IF NOT EXISTS idx_users_metadata_gin ON users USING GIN (metadata);');
        }

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestampTz('created_at', 6)->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignUuid('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
