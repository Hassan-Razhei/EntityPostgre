<?php

namespace App\Services\Studio;

use App\Exceptions\StudioLockConflictException;
use App\Models\DocumentLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * إدارة أقفال تحرير المستند الكامل (Full View).
 */
class DocumentLockService
{
    public const TTL_SECONDS = 45;

    public const HEARTBEAT_SECONDS = 30;

    /**
     * @return array{lock_token: string, expires_at: string, heartbeat_interval: int, scope: string, entity_type: string, entity_id: string}
     *
     * @throws StudioLockConflictException
     */
    public function acquire(string $entityType, string $entityId, string $userId): array
    {
        return DB::transaction(function () use ($entityType, $entityId, $userId): array {
            $now = now();
            $lock = $this->findLockForUpdate($entityType, $entityId);

            if ($lock === null) {
                $token = Str::random(64);
                $expiresAt = $now->copy()->addSeconds(self::TTL_SECONDS);

                $inserted = DocumentLock::query()->insertOrIgnore([
                    'entity_type' => $entityType,
                    'entity_id' => $entityId,
                    'user_id' => $userId,
                    'lock_token' => $token,
                    'locked_at' => $this->databaseTimestamp($now),
                    'expires_at' => $this->databaseTimestamp($expiresAt),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if ($inserted === 1) {
                    return $this->lockPayload($token, $expiresAt, $entityType, $entityId);
                }

                $lock = $this->findLockForUpdate($entityType, $entityId);

                if ($lock === null) {
                    throw new StudioLockConflictException(message: 'تعذر حجز قفل المستند بسبب تعارض متزامن؛ أعد المحاولة.');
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

                $lock->update([
                    'expires_at' => $this->databaseTimestamp($expiresAt),
                ]);

                return $this->lockPayload($lock->lock_token, $expiresAt, $entityType, $entityId);
            }

            $token = Str::random(64);
            $expiresAt = $now->copy()->addSeconds(self::TTL_SECONDS);

            $lock->update([
                'user_id' => $userId,
                'lock_token' => $token,
                'locked_at' => $this->databaseTimestamp($now),
                'expires_at' => $this->databaseTimestamp($expiresAt),
            ]);

            return $this->lockPayload($token, $expiresAt, $entityType, $entityId);
        });
    }

    /**
     * @return array{lock_token: string, expires_at: string, heartbeat_interval: int, scope: string, entity_type: string, entity_id: string}
     *
     * @throws StudioLockConflictException
     */
    public function heartbeat(string $entityType, string $entityId, string $userId, string $lockToken): array
    {
        return DB::transaction(function () use ($entityType, $entityId, $userId, $lockToken): array {
            $lock = $this->findLockForUpdate($entityType, $entityId);

            if ($lock === null || ! $this->isHeldBy($lock, $userId, $lockToken) || ! $lock->expires_at->isFuture()) {
                throw $this->conflict($lock);
            }

            $expiresAt = now()->addSeconds(self::TTL_SECONDS);

            $lock->update([
                'expires_at' => $this->databaseTimestamp($expiresAt),
            ]);

            return $this->lockPayload($lock->lock_token, $expiresAt, $entityType, $entityId);
        });
    }

    /**
     * @throws StudioLockConflictException
     */
    public function release(string $entityType, string $entityId, string $userId, string $lockToken): void
    {
        DB::transaction(function () use ($entityType, $entityId, $userId, $lockToken): void {
            $lock = $this->findLockForUpdate($entityType, $entityId);

            if ($lock === null || ! $this->isHeldBy($lock, $userId, $lockToken)) {
                throw $this->conflict($lock);
            }

            $lock->delete();
        });
    }

    /**
     * @throws StudioLockConflictException
     */
    public function assertHeld(string $entityType, string $entityId, string $userId, string $lockToken): void
    {
        DB::transaction(function () use ($entityType, $entityId, $userId, $lockToken): void {
            $lock = $this->findLockForUpdate($entityType, $entityId);

            if ($lock === null || ! $this->isHeldBy($lock, $userId, $lockToken) || ! $lock->expires_at->isFuture()) {
                throw $this->conflict($lock);
            }
        });
    }

    public function cleanup(): int
    {
        return DocumentLock::query()
            ->where('expires_at', '<', DB::raw('CURRENT_TIMESTAMP'))
            ->orWhereNotIn('user_id', DB::table('users')->select('id'))
            ->delete();
    }

    private function findLockForUpdate(string $entityType, string $entityId): ?DocumentLock
    {
        return DocumentLock::query()
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->lockForUpdate()
            ->first();
    }

    private function isHeldBy(DocumentLock $lock, string $userId, string $lockToken): bool
    {
        return $lock->user_id === $userId
            && hash_equals($lock->lock_token, $lockToken);
    }

    private function databaseTimestamp(\DateTimeInterface $value): string
    {
        return $value->format('Y-m-d H:i:sP');
    }

    private function conflict(?DocumentLock $lock): StudioLockConflictException
    {
        return new StudioLockConflictException(
            message: 'المستند محجوز لمستخدم آخر أو انتهت صلاحية القفل.',
            lockedBy: $lock?->user_id,
            expiresAt: $lock?->expires_at?->toIso8601String(),
        );
    }

    /**
     * @return array{lock_token: string, expires_at: string, heartbeat_interval: int, scope: string, entity_type: string, entity_id: string}
     */
    private function lockPayload(string $lockToken, \DateTimeInterface $expiresAt, string $entityType, string $entityId): array
    {
        return [
            'lock_token' => $lockToken,
            'expires_at' => $expiresAt->format(DATE_ATOM),
            'heartbeat_interval' => self::HEARTBEAT_SECONDS,
            'scope' => 'document',
            'entity_type' => $entityType,
            'entity_id' => $entityId,
        ];
    }
}
