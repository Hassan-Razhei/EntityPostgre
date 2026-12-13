<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * إنشاء امتدادات PostgreSQL المشتركة قبل أي جدول يعتمد عليها.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS ltree;');
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm;');
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector;');
    }

    /**
     * لا نحذف الامتدادات المشتركة عند التراجع؛ قد تعتمد عليها مخططات أخرى.
     */
    public function down(): void
    {
        //
    }
};
