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
