<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لشجرة التصنيفات (categories) - CORR:1349-1399.
     */
    public function up(): void
    {
        $isPgsql = Schema::getConnection()->getDriverName() === 'pgsql';

        if ($isPgsql) {
            // امتدادات Postgres المشتركة: ltree لمسارات الشجرة و pg_trgm لفهارس البحث النصي.
            DB::statement('CREATE EXTENSION IF NOT EXISTS ltree;');
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm;');
        }

        Schema::create('categories', function (Blueprint $table) use ($isPgsql) {
            $table->comment('شجرة التصنيف');

            // البيانات الأساسية
            $table->uuid('id')->primary()->comment('المعرّف');
            $table->bigInteger('serial_number')->autoIncrement()->unique()->comment('المعرّف التسلسلي');
            $table->string('name', 255)->comment('الاسم');
            $table->string('slug', 255)->unique()->comment('المعرف النصي');

            // الوصف والمحتوى
            $table->text('description')->nullable()->comment('الوصف');
            $table->uuid('parent_id')->nullable()->comment('التصنيف الأب');
            if (! $isPgsql) {
                $table->text('path')->nullable()->comment('المسار الطوبولوجي');
            }
            $table->smallInteger('depth')->default(0)->comment('عمق التصنيف');
            $table->integer('order_index')->default(0)->comment('ترتيب الظهور');
            $table->string('icon', 100)->nullable()->comment('أيقونة التصنيف');
            $table->string('color', 50)->nullable()->comment('شفرة اللون');

            // التواريخ
            $table->timestampTz('created_at', 6)->useCurrent()->comment('تاريخ الإنشاء');
            $table->timestampTz('updated_at', 6)->useCurrent()->comment('تاريخ التحديث');
            $table->timestampTz('deleted_at', 6)->nullable()->comment('ختم الحذف');

            // الفهارس
            $table->index('parent_id', 'idx_categories_parent');
            $table->index(['parent_id', 'order_index'], 'idx_categories_order');
            $table->index('deleted_at', 'idx_categories_deleted_at');
        });

        Schema::table('categories', function (Blueprint $table) {
            // قيد ذاتي بعد اكتمال PRIMARY KEY (Postgres يرفض FK قبل PK داخل نفس create)
            $table->foreign('parent_id')->references('id')->on('categories')->cascadeOnDelete();
        });

        if ($isPgsql) {
            $statements = [
                'ALTER TABLE categories ADD COLUMN path LTREE;',
                "COMMENT ON COLUMN categories.path IS 'المسار الطوبولوجي';",
                'CREATE INDEX IF NOT EXISTS idx_categories_path_gist ON categories USING GIST (path);',
            ];
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
            DB::statement(<<<'SQL'
CREATE OR REPLACE FUNCTION trg_sync_category_path()
RETURNS TRIGGER AS $$
DECLARE
    parent_path LTREE;
    clean_slug TEXT;
BEGIN
    clean_slug := replace(replace(NEW.slug, '-', '_'), '.', '_');
    IF NEW.parent_id IS NULL THEN
        NEW.path := text2ltree(clean_slug);
        NEW.depth := 0;
    ELSE
        SELECT path, depth INTO parent_path, NEW.depth FROM categories WHERE id = NEW.parent_id;
        IF parent_path IS NOT NULL THEN
            NEW.path := parent_path || text2ltree(clean_slug);
            NEW.depth := COALESCE(NEW.depth, 0) + 1;
        ELSE
            NEW.path := text2ltree(clean_slug);
            NEW.depth := 0;
        END IF;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;
SQL);
            DB::statement('DROP TRIGGER IF EXISTS trg_categories_path_before ON categories;');
            DB::statement(<<<'SQL'
CREATE TRIGGER trg_categories_path_before
BEFORE INSERT OR UPDATE OF parent_id, slug ON categories
FOR EACH ROW
EXECUTE FUNCTION trg_sync_category_path();
SQL);
        }
    }

    /**
     * التراجع عن المايجريشن لجدول categories.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('DROP TRIGGER IF EXISTS trg_categories_path_before ON categories;');
            DB::statement('DROP FUNCTION IF EXISTS trg_sync_category_path();');
        }
        Schema::dropIfExists('categories');
    }
};
