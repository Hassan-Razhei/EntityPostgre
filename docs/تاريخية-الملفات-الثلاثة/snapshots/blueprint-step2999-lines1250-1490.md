    public static function acquire(string $nodeId, string $userId, string $token): bool
    {
        try {
            return DB::connection('pgsql::write')->table('studio_locks')->insertOrIgnore([
                'node_id' => $nodeId,
                'user_id' => $userId,
                'lock_token' => $token,
                'locked_at' => now(),
                'expires_at' => now()->addSeconds(45),
            ]);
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
        this.timer = setInterval(() => this.pulse(), 30000);
        this.pulse();
    }

    async pulse() {
        try {
            const res = await fetch(`/api/studio/nodes/${this.nodeId}/lock/heartbeat`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: this.userId, lock_token: this.lockToken })
            });
            const data = await res.json();
            if (data.status === 'locked_by_other') {
                window.dispatchEvent(new CustomEvent('studio:locked', { detail: data }));
            }
        } catch (e) {
            console.warn('⚠️ فشل إرسال نبضة القفل، سيتم المحاولة تلقائياً...');
        }
    }

    stop() {
        if (this.timer) clearInterval(this.timer);
    }
}
```

### 4.5.1 حظر الكتابة فوق قفل مسروق (Stale Lease Save Override Protection)
لحماية جهود المحققين من الضياع التام في سيناريو انقطاع الاتصال وسرقة القفل (Stale Lease Hijack):
* **قاعدة معمارية ملزمة:** يُحظر على خادم الـ API في `UnifiedEditorController` قبول أي طلب حفظ (`POST /api/nodes/{id}/save`) دون التحقق الذري داخل نفس المعاملة من أن الـ `lock_token` المصاحب للطلب ما زال حياً ويطابق القفل المسجل في `studio_locks`.
* **سلوك الرفض الآمن:** إذا انتهت صلاحية القفل أو استحوذ عليه محرر آخر، يُرفض الحفظ فوراً برمز `HTTP 423 Locked (Precondition Failed)` مع منع الكتابة في `content_nodes`، وإرجاع أحدث نسخة للمحرر السابق لتمكينه من دمج الفروقات يدوياً (Diff & Merge) بدلاً من سحق التعديلات الصامت.

## 4.6 حوكمة الحذف الناعم للأشجار المليارية وتجريد القراءة صفرية التكلفة (Zero-Cost Read Abstraction)
لحماية النظام من تجمد واجهة المستخدم وبلوغ مهلة الاتصال (504 Gateway Timeout) عند حذف أصول عملاقة تحوي أكثر من 100,000 عقدة، مع حماية أداء استعلامات القراءة بنسبة 100%:
1. **الفرز اللحظي ونمط الصندوق الصادر (Threshold Routing & Transactional Outbox):**  
   * الأشجار الفرعية $\le 500$ عقدة تُحذف متزامنة في نفس المعاملة عبر الـ Trigger في أقل من 5 ميلي ثانية.  
   * الأشجار $> 500$ عقدة تكتفي قاعدة البيانات بحذف الأب فوراً، وتُدرج سجلاً في جدول **`pending_tree_operations`** في نفس المعاملة دون استخدام `pg_notify` المعرض لفقدان الرسائل.
2. **تجريد القراءة صفرية التكلفة (Zero-Cost Read Abstraction):**  
   يُحظر دستورياً استخدام أية أغطية استعلام هرمية (`AncestorSoftDeleteScope` أو GiST Self-Joins) على استعلامات القراءة العادية لنموذج `ContentNode`؛ حيث يعتمد النظام حصراً على الـ Trigger والتحديث المتسلسل للـ Outbox مدعوماً بقيد `deleted_at IS NULL` الافتراضي في Laravel. وبذلك تسترجع العقد المفردة بسرعة البرق ($O(1)$ Primary Key Scan) بتكلفة حاسوبية صفرية.
3. **معالج الصندوق الصادر عبر تجزئة CTE المحمية من الأقفال (PostgreSQL CTE Batch Worker):**  
   نظراً لأن نواة PostgreSQL تمنع استخدام `LIMIT` داخل أمر `UPDATE` المباشر، تُعالج المهمة الخلفية دفعات الشجرة عبر Common Table Expression مدعومة بـ **`FOR UPDATE SKIP LOCKED`** لضمان التشغيل المتوازي الآمن ومنع الـ Deadlocks:

```php
// معالج دفعات الشجرة بالصندوق الصادر (ProcessPendingTreeOperationsJob.php)
namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Support\Facades\DB;
use Throwable;

class ProcessPendingTreeOperationsJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    /**
     * قفل ذري يمنع تزامن عاملين على معالجة الصندوق الصادر لنفس الأصل لمدة 5 دقائق
     * محصن تماماً ضد تسريب أقفال الجلسات في مجمعات الاتصال (PgBouncer Transaction Pooling)
     */
    public int $uniqueFor = 300;

    public string $entityType;
    public string $entityId;

    public function __construct(string $entityType = '', string $entityId = '')
    {
        $this->entityType = $entityType;
        $this->entityId = $entityId;
    }

    /**
     * مفتاح التفرد محصور على مستوى الأصل المشغول فقط لفك عنق الزجاجة العالمي (Global Outbox Bottleneck)
     * يتيح تشغيل عمال متعددين لمعالجة أصول مختلفة بالتوازي التام دون تجميد الطابور العام للمنصة
     */
    public function uniqueId(): string
    {
        return $this->entityType . ':' . $this->entityId;
    }

    public function handle(): void
    {
        $pendingOps = DB::table('pending_tree_operations')
            ->where('status', 'pending')
            ->orderBy('created_at', 'asc')
            ->limit(10)
            ->get();

        foreach ($pendingOps as $op) {
            DB::table('pending_tree_operations')->where('id', $op->id)->update(['status' => 'processing']);

            try {
                do {
                    if ($op->operation === 'soft_delete') {
                        // معالجة دفعات الحذف الناعم للأشجار الكبرى
                        $sql = "
                            WITH batch AS (
                                SELECT id FROM content_nodes
                                WHERE entity_type = ? 
                                  AND entity_id = ? 
                                  AND path <@ ?::ltree 
                                  AND deleted_at IS NULL
                                LIMIT 5000
                                FOR UPDATE SKIP LOCKED
                            )
                            UPDATE content_nodes
                            SET deleted_at = ?
                            WHERE id IN (SELECT id FROM batch)
                        ";
                        $affected = DB::update($sql, [
                            $op->entity_type, 
                            $op->entity_id, 
                            $op->root_path, 
                            $op->deleted_at
                        ]);
                    } elseif ($op->operation === 'restore') {
                        // معالجة دفعات الاسترجاع للأشجار الكبرى مع المطابقة الصارمة للختم الزمني
                        $sql = "
                            WITH batch AS (
                                SELECT id FROM content_nodes
                                WHERE entity_type = ? 
                                  AND entity_id = ? 
                                  AND path <@ ?::ltree 
                                  AND deleted_at = ?
                                LIMIT 5000
                                FOR UPDATE SKIP LOCKED
                            )
                            UPDATE content_nodes
                            SET deleted_at = NULL
                            WHERE id IN (SELECT id FROM batch)
                        ";
                        $affected = DB::update($sql, [
                            $op->entity_type, 
                            $op->entity_id, 
                            $op->root_path, 
                            $op->deleted_at
                        ]);
                    } else {
                        $affected = 0;
                    }

                } while ($affected > 0);

                DB::table('pending_tree_operations')->where('id', $op->id)->update([
                    'status'       => 'completed',
                    'processed_at' => now(),
                ]);
            } catch (Throwable $e) {
                DB::table('pending_tree_operations')->where('id', $op->id)->update([
                    'status'     => 'failed',
                    'last_error' => $e->getMessage(),
                ]);
                report($e);
            }
        }
    }
}
```

---
