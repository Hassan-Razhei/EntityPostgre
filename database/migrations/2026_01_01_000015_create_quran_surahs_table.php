<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * تشغيل المايجريشن لجدول سور القرآن الكريم (quran_surahs) - CORR:739-746.
     */
    public function up(): void
    {
        Schema::create('quran_surahs', function (Blueprint $table) {
            $table->comment('السور');

            // البيانات الأساسية
            $table->smallInteger('id')->primary()->comment('رقم السورة');
            $table->string('name_arabic', 100)->comment('اسم السورة');
            $table->string('name_english', 100)->comment('اسم السورة');
            $table->string('revelation_type', 20)->comment('مكان النزول');
            $table->smallInteger('ayahs_count')->comment('عدد الآيات');
            $table->smallInteger('order_index')->unique()->comment('الترتيب المصحفي');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE quran_surahs ADD CONSTRAINT chk_quran_surahs_revelation CHECK (revelation_type IN ('meccan', 'medinan'));");
        }
    }

    /**
     * التراجع عن المايجريشن لجدول quran_surahs.
     */
    public function down(): void
    {
        Schema::dropIfExists('quran_surahs');
    }
};
