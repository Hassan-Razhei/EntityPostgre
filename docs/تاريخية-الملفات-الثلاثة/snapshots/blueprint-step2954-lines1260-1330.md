        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function renew(string $nodeId, string $token): bool
    {
        return DB::connection('pgsql::write')->table('studio_locks')
            ->where('node_id', $nodeId)
            ->where('lock_token', $token)
            ->update(['expires_at' => now()->addSeconds(45)]) > 0;
    }
}

// 2. خدمة إدارة الأقفال المحصنة مع الشفاء الذاتي (StudioLockService.php)
namespace App\Services\Studio;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StudioLockService
{
    protected string $connection = 'pgsql::write';

    public function heartbeat(string $nodeId, string $userId, string $lockToken): array
    {
        $now = Carbon::now();
        $expiresAt = $now->copy()->addSeconds(45);

        return DB::connection($this->connection)->transaction(function () use ($nodeId, $userId, $lockToken, $now, $expiresAt) {
            $lock = DB::connection($this->connection)
                ->table('studio_locks')
                ->where('node_id', $nodeId)
                ->lockForUpdate()
                ->first();

            if ($lock && $lock->lock_token === $lockToken) {
                DB::connection($this->connection)->table('studio_locks')
                    ->where('node_id', $nodeId)
                    ->update(['expires_at' => $expiresAt]);

                return ['status' => 'renewed', 'expires_at' => $expiresAt->toIso8601String()];
            }

            if ($lock && $lock->expires_at > $now && $lock->user_id !== $userId) {
                return ['status' => 'locked_by_other', 'locked_by' => $lock->user_id];
            }

            // الشفاء الذاتي بعد انهيار الخادم وتفريغ UNLOGGED Table
            DB::connection($this->connection)->table('studio_locks')->updateOrInsert(
                ['node_id' => $nodeId],
                ['user_id' => $userId, 'lock_token' => $lockToken, 'locked_at' => $now, 'expires_at' => $expiresAt]
            );

            return ['status' => 'reacquired_after_crash', 'expires_at' => $expiresAt->toIso8601String()];
        });
    }
}
```

```javascript
// 3. نبضة قلب الواجهة الأمامية وإعادة الحيازة التلقائية (studioHeartbeat.js)
export class StudioHeartbeat {
    constructor(nodeId, userId, token) {
        this.nodeId = nodeId;
        this.userId = userId;
        this.lockToken = token || crypto.randomUUID();
        this.timer = null;
    }

    start() {
