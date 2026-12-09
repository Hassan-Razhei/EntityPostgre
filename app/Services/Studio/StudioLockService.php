<?php

namespace App\Services\Studio;

use App\Exceptions\StudioLockConflictException;
use App\Models\StudioLock;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * إدارة أقفال تحرير الاستوديو المؤقتة في جدول studio_locks (ADR-009 و ADR-013).
 */
class StudioLockService
{
    public const TTL_SECONDS = 45;

    public const HEARTBEAT_SECONDS = 30;

    /**
     * حجز قفل لعقدة، أو تمديد قفل المستخدم نفسه، أو رفض قفل مستخدم آخر.
     *
     * @return array{lock_token: string, expires_at: string, heartbeat_interval: int}
     *
     * @throws StudioLockConflictException
     */
    public function acquire(string $nodeId, string $userId): array
    {
        return DB::transaction(function () use ($nodeId, $userId): array {
            $now = now();
            $lock = $this->findLockForUpdate($nodeId);

            if ($lock === null) {
                $token = Str::random(64);
                $expiresAt = $now->copy()->addSeconds(self::TTL_SECONDS);

                $inserted = StudioLock::query()->insertOrIgnore([
                    'node_id' => $nodeId,
                    'user_id' => $userId,
                    'lock_token' => $token,
                    'locked_at' => $this->databaseTimestamp($now),
                    'expires_at' => $this->databaseTimestamp($expiresAt),
                ]);

                if ($inserted === 1) {
                    return $this->lockPayload($token, $expiresAt);
                }

                // سباق إدراج: حُجز الصف بين القراءة والإدراج، فأعد قراءته تحت القفل.
                $lock = $this->findLockForUpdate($nodeId);

                if ($lock === null) {
                    throw new RuntimeException('تعذر حجز قفل الاستوديو بسبب تعارض متزامن؛ أعد المحاولة.');
                }
            }

            if ($lock->expires_at->isFuture()) {
                if ($lock->user_id !== $userId) {
                    throw new StudioLockConflictException(
                        lockedBy: $lock->user_id,
                        expiresAt: $lock->expires_at->toIso8601String(),
                    );
                }

                $expiresAt = $now->copy()->addSeconds(self::TTL_SECONDS);

                StudioLock::query()->whereKey($nodeId)->update([
                    'expires_at' => $this->databaseTimestamp($expiresAt),
                ]);

                return $this->lockPayload($lock->lock_token, $expiresAt);
            }

            // قفل منتهٍ: استبداله بقفل جديد ورمز جديد.
            $token = Str::random(64);
            $expiresAt = $now->copy()->addSeconds(self::TTL_SECONDS);

            StudioLock::query()->whereKey($nodeId)->update([
                'user_id' => $userId,
                'lock_token' => $token,
                'locked_at' => $this->databaseTimestamp($now),
                'expires_at' => $this->databaseTimestamp($expiresAt),
            ]);

            return $this->lockPayload($token, $expiresAt);
        });
    }

    /**
     * تجديد قفل نشط يطابق العقدة والمستخدم والرمز.
     *
     * @return array{lock_token: string, expires_at: string, heartbeat_interval: int}
     *
     * @throws StudioLockConflictException
     */
    public function heartbeat(string $nodeId, string $userId, string $lockToken): array
    {
        return DB::transaction(function () use ($nodeId, $userId, $lockToken): array {
            $lock = $this->findLockForUpdate($nodeId);

            if ($lock === null || ! $this->isHeldBy($lock, $userId, $lockToken) || ! $lock->expires_at->isFuture()) {
                throw $this->conflict($lock);
            }

            $expiresAt = now()->addSeconds(self::TTL_SECONDS);

            StudioLock::query()->whereKey($nodeId)->update([
                'expires_at' => $this->databaseTimestamp($expiresAt),
            ]);

            return $this->lockPayload($lock->lock_token, $expiresAt);
        });
    }

    /**
     * تحرير قفل يطابق العقدة والمستخدم والرمز.
     *
     * @throws StudioLockConflictException
     */
    public function release(string $nodeId, string $userId, string $lockToken): bool
    {
        return DB::transaction(function () use ($nodeId, $userId, $lockToken): bool {
            $lock = $this->findLockForUpdate($nodeId);

            if ($lock === null || ! $this->isHeldBy($lock, $userId, $lockToken)) {
                throw $this->conflict($lock);
            }

            StudioLock::query()->whereKey($nodeId)->delete();

            return true;
        });
    }

    /**
     * التحقق الذري من حيازة قفل نشط (يُستدعى لاحقاً داخل معاملة الحفظ).
     *
     * @throws StudioLockConflictException
     */
    public function assertHeld(string $nodeId, string $userId, string $lockToken): void
    {
        DB::transaction(function () use ($nodeId, $userId, $lockToken): void {
            $lock = $this->findLockForUpdate($nodeId);

            if ($lock === null || ! $this->isHeldBy($lock, $userId, $lockToken) || ! $lock->expires_at->isFuture()) {
                throw $this->conflict($lock);
            }
        });
    }

    /**
     * حذف الأقفال المنتهية وأقفال المستخدمين غير الموجودين.
     */
    public function cleanup(): int
    {
        $result = DB::selectOne('SELECT cleanup_orphaned_locks() AS deleted_count');

        return (int) ($result->deleted_count ?? 0);
    }

    private function findLockForUpdate(string $nodeId): ?StudioLock
    {
        return StudioLock::query()->whereKey($nodeId)->lockForUpdate()->first();
    }

    private function isHeldBy(StudioLock $lock, string $userId, string $lockToken): bool
    {
        return $lock->user_id === $userId
            && hash_equals($lock->lock_token, $lockToken);
    }

    private function conflict(?StudioLock $lock): StudioLockConflictException
    {
        return new StudioLockConflictException(
            lockedBy: $lock?->user_id,
            expiresAt: $lock?->expires_at?->toIso8601String(),
        );
    }

    private function databaseTimestamp(CarbonInterface $value): string
    {
        return $value->format('Y-m-d H:i:sP');
    }

    /**
     * @return array{lock_token: string, expires_at: string, heartbeat_interval: int}
     */
    private function lockPayload(string $lockToken, CarbonInterface $expiresAt): array
    {
        return [
            'lock_token' => $lockToken,
            'expires_at' => $expiresAt->toIso8601String(),
            'heartbeat_interval' => self::HEARTBEAT_SECONDS,
        ];
    }
}
