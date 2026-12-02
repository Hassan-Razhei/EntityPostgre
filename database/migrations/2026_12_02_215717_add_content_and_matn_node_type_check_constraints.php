<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل المايجريشن لإضافة قيود أنواع العقد في content_nodes و matn_nodes.
     *
     * القيدان يطابقان تعدادي ContentNodeType و MatnNodeType حرفياً، ويُضافان
     * بصيغة NOT VALID أولاً ثم يُتحقق منهما بعد تدقيق خلو الجداول من الصفوف المخالفة.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            ALTER TABLE content_nodes
                ADD CONSTRAINT chk_content_node_type CHECK (
                    (entity_type = 'book' AND type IN ('sub-book', 'volume', 'part', 'bab', 'chapter'))
                    OR (entity_type = 'manuscript' AND type IN ('folio', 'page'))
                    OR (entity_type = 'audio' AND type = 'segment')
                    OR (entity_type = 'video' AND type IN ('segment', 'scene'))
                ) NOT VALID
            SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE matn_nodes
                ADD CONSTRAINT chk_matn_node_type CHECK (
                    type IN ('sub-book', 'bab', 'fasl', 'matn_sentence', 'matn_bayt')
                ) NOT VALID
            SQL);

        DB::statement('ALTER TABLE content_nodes VALIDATE CONSTRAINT chk_content_node_type;');
        DB::statement('ALTER TABLE matn_nodes VALIDATE CONSTRAINT chk_matn_node_type;');
    }

    /**
     * التراجع عن المايجريشن بحذف قيدَي نوع العقدة.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE content_nodes DROP CONSTRAINT IF EXISTS chk_content_node_type;');
        DB::statement('ALTER TABLE matn_nodes DROP CONSTRAINT IF EXISTS chk_matn_node_type;');
    }
};
