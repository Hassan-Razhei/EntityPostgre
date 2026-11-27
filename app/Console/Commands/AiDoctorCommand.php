<?php

namespace App\Console\Commands;

use App\Services\Ai\AiFailoverService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AiDoctorCommand extends Command
{
    protected $signature = 'ai:doctor {--json : إخراج التقرير بصيغة JSON}';

    protected $description = 'فحص جاهزية منظومة المساعد الذكي وpgvector والطوابير والمزودين للإنتاج';

    public function handle(AiFailoverService $failover): int
    {
        $checks = [];
        $hasFailure = false;

        $phpOk = version_compare(PHP_VERSION, '8.3.0', '>=');
        $checks[] = ['check' => 'php_version', 'ok' => $phpOk, 'detail' => PHP_VERSION];
        if (! $phpOk) {
            $hasFailure = true;
        }

        $driver = DB::getDriverName();
        $isPgsql = $driver === 'pgsql';
        $checks[] = ['check' => 'database_driver', 'ok' => $isPgsql, 'detail' => $driver];
        if (! $isPgsql) {
            $hasFailure = true;
        }

        $pgvectorInstalled = false;
        $hnswIndexExists = false;

        if ($isPgsql) {
            try {
                $pgvectorInstalled = DB::table('pg_extension')->where('extname', 'vector')->exists();
                $hnswIndexExists = DB::table('pg_indexes')
                    ->where('tablename', 'content_chunks')
                    ->where('indexname', 'content_chunks_embedding_hnsw_idx')
                    ->exists();
            } catch (\Throwable) {
                $pgvectorInstalled = false;
            }
        }

        $checks[] = ['check' => 'pgvector_extension', 'ok' => $pgvectorInstalled, 'detail' => $pgvectorInstalled ? 'installed' : 'missing'];
        $checks[] = ['check' => 'hnsw_index', 'ok' => $hnswIndexExists, 'detail' => $hnswIndexExists ? 'present' : 'missing'];
        if (! $pgvectorInstalled || ! $hnswIndexExists) {
            $hasFailure = true;
        }

        $requiredTables = [
            'agent_conversations',
            'agent_conversation_messages',
            'content_chunks',
            'ai_usage_logs',
            'jobs',
            'failed_jobs',
        ];

        $missingTables = array_values(array_filter($requiredTables, fn (string $t) => ! Schema::hasTable($t)));
        $tablesOk = $missingTables === [];
        $checks[] = [
            'check' => 'required_tables',
            'ok' => $tablesOk,
            'detail' => $tablesOk ? 'all 6 present' : 'missing: ' . implode(', ', $missingTables),
        ];
        if (! $tablesOk) {
            $hasFailure = true;
        }

        $queueConnection = (string) config('queue.default');
        $isProd = app()->environment('production');
        $queueOk = ! ($isProd && $queueConnection === 'sync');
        $checks[] = ['check' => 'queue_driver', 'ok' => $queueOk, 'detail' => $queueConnection];
        if (! $queueOk) {
            $hasFailure = true;
        }

        $health = $failover->getProviderHealth();
        $configuredProviders = array_values(array_map(
            fn (array $p) => $p['provider'],
            array_filter($health, fn (array $p) => (bool) $p['configured'])
        ));
        $checks[] = [
            'check' => 'configured_providers',
            'ok' => $configuredProviders !== [],
            'detail' => $configuredProviders !== [] ? implode(', ', $configuredProviders) : 'none configured',
        ];

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'status' => $hasFailure ? 'degraded' : 'ok',
                'checks' => $checks,
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

            return $hasFailure ? self::FAILURE : self::SUCCESS;
        }

        $this->table(
            ['الفحص', 'الحالة', 'التفاصيل'],
            array_map(fn (array $c) => [
                $c['check'],
                $c['ok'] ? 'OK' : 'FAIL',
                $c['detail'],
            ], $checks)
        );

        return $hasFailure ? self::FAILURE : self::SUCCESS;
    }
}
