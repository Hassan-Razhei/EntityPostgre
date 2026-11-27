<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = config('ai.conversations.tables.conversations', 'agent_conversations');

        Schema::table($tableName, function (Blueprint $table) {
            $table->nullableUuidMorphs('entity');
            $table->string('node_slug')->nullable()->index();

            $table->index(
                ['participant_type', 'participant_id', 'entity_type', 'entity_id', 'updated_at'],
                'agent_conversations_participant_entity_idx'
            );
        });
    }

    public function down(): void
    {
        $tableName = config('ai.conversations.tables.conversations', 'agent_conversations');

        Schema::table($tableName, function (Blueprint $table) {
            $table->dropIndex('agent_conversations_participant_entity_idx');
            $table->dropColumn(['entity_type', 'entity_id', 'node_slug']);
        });
    }
};
