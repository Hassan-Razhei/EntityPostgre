<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لجسر ربط الكتب بالموضوعات (book_topic) - CORR:1511-1516.
     */
    public function up(): void
    {
        Schema::create('book_topic', function (Blueprint $table) {
            $table->comment('جسر ربط');

            // البيانات الأساسية
            $table->foreignUuid('book_id')->constrained('books')->cascadeOnDelete()->comment('المصنف');
            $table->foreignUuid('topic_id')->constrained('topics')->cascadeOnDelete()->comment('الموضوع');
            $table->timestampTz('created_at', 6)->default(DB::raw('now()'));

            // الفهارس
            $table->primary(['book_id', 'topic_id']);
            $table->index('topic_id', 'idx_book_topic_topic');
        });
    }

    /**
     * التراجع عن المايجريشن لجدول book_topic.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_topic');
    }
};
