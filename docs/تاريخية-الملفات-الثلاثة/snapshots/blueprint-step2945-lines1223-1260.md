## 4.5 بروتوكول التزامن وعزل أقفال الاستوديو (Studio Concurrency & Ephemeral Locking)
لحماية غرف العمليات المشتركة من الكتابة المتزامنة المتضاربة (Race Conditions) وتجنب تدمير أداء قاعدة البيانات بانتفاخ MVCC:
1. **العزل التام عن جدول المحتوى (Zero-MVCC Churn):** يُحظر حظراً باتاً تخزين نبضات القفل في جدول `content_nodes`. يُدار القفل حصراً عبر **Redis** كطبقة أولى فائقة السرعة (`SET content_node:{id}:lock {user_id} EX 45 NX`)، مع الاعتماد على جدول `studio_locks` من نوع **`UNLOGGED TABLE`** في PostgreSQL كـ Fallback لا يُكتب في سجلات الـ WAL ولا يُثقل محرك الـ Autovacuum.
2. **النبضات الحية وتجديد القفل والشفاء الذاتي (Self-Healing Heartbeat Lease):**  
   يجدد المحرر قفله كل 30 ثانية تلقائياً، وينتهي القفل تلقائياً بعد 45 ثانية من انقطاع الاتصال دون الحاجة لتدخل يدوي.  
   وفي حال إعادة تشغيل خادم قاعدة البيانات أو انهياره وتفريغ جدول `UNLOGGED` تلقائياً، يقوم خادم التطبيق بإعادة حيازة القفل بشفافية تامة (`reacquired_after_crash`) دون مقاطعة كتابة المحقق أو تشويش واجهته.

```php
// 1. نموذج قفل الاستوديو الموجه للكاتب الأساسي (StudioLock.php)
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StudioLock extends Model
{
    protected $connection = 'pgsql::write'; // حظر القراءة من الـ Replicas حظراً باتاً
    protected $table = 'studio_locks';
    protected $primaryKey = 'node_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'node_id', 'user_id', 'lock_token', 'locked_at', 'expires_at'
    ];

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
