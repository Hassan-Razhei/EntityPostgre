<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AiHealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $isPgsql = DB::getDriverName() === 'pgsql';
        $pgvector = false;
        $hnsw = false;

        if ($isPgsql) {
            try {
                $pgvector = DB::table('pg_extension')->where('extname', 'vector')->exists();
                $hnsw = DB::table('pg_indexes')
                    ->where('tablename', 'content_chunks')
                    ->where('indexname', 'content_chunks_embedding_hnsw_idx')
                    ->exists();
            } catch (\Throwable) {
                $pgvector = false;
            }
        }

        $tablesReady = Schema::hasTable('agent_conversations')
            && Schema::hasTable('content_chunks')
            && Schema::hasTable('ai_usage_logs');

        $healthy = $isPgsql && $pgvector && $hnsw && $tablesReady;

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'pgvector' => $pgvector,
            'hnsw_index' => $hnsw,
            'tables_ready' => $tablesReady,
        ], $healthy ? 200 : 503);
    }
}
