# 🎼 الجزء الرابع: الاستوديو ومحرك التجزئة الجراحية (Studio Pipeline)

## 4.1 بيئة العمل التفاعلية الحية (`Technologies/Studio`)
الاستوديو ليس محرر نصوص بسيط، بل هو غرفة العمليات المتزامنة التي تجمع بين:
1. **المحرر الموحد (`Technologies/Editor`):** بيئة Tiptap المخصصة لعلوم التراث.
2. **مشغل الوسائط (`Technologies/Player`):** نافذة عائمة متزامنة للصوت والفيديو تقفز للتوقيتات فوراً.
3. **عارض المخطوطات (`Technologies/Manuscripter`):** عارض `DetailViewer` الفائق المزود بتقنيات Pan & Zoom والمقارنة بين النسخ (`CompareView`).

## 4.2 محرك التجميع والتجزئة الجراحية (Smart Aggregator & Splitter)
لحفظ تجربة المستخدم الانسيابية دون المساس بانضباط قاعدة البيانات:
1. **العرض المجمع (Full View Aggregation):** يقوم النظام بجمع نصوص فصول الكتاب أو أوراق المخطوط في مساحة قراءة متصلة واحدة، مع حقن عقد هيكلية واضحة داخل شجرة الـ AST:  
   `node: { type: 'structureMarker', attrs: { id: 'UUID', type: 'chapter', startTime: '...' } }`
2. **التجزئة الجراحية التلقائية عبر اجتياز الشجرة (AST Tree Traversal on Save):**  
   عند ضغط زر الحفظ (`Ctrl+S` أو الحفظ المعتمد)، يستلم `UnifiedEditorController` وثيقة Tiptap JSON كاملة. يقوم محرك `EntityContentService` بـ **اجتياز شجرة الكائنات برمجياً (Recursive AST Traversal)** بدلاً من هشاشة التعبيرات النمطية (`Regex`). يُقسّم المحرك الشجرة عند كل عقدة `structureMarker`، مستخرجاً الحقول النصية والميتاداتا بدقة جراحية لا تخطئ، ويعيد توزيعها كسطور مفهرسة في `content_nodes`.
3. **الفصل الدلالي متكامل الأطراف عند انشطار الفقرات (Semantic Multi-Anchor Splitter):**  
   تُحظر العشوائية في ترحيل الروابط؛ حيث تمتلك طبقة التطبيق الذكاء الدلالي لفحص علامات الـ AST. عند انشطار فقرة، تحدد الخدمة أي النصفين يحتوي على الرابط المعرفي أو التعليق الذري، وترحّلهما في معاملة ذرية موحدة تمنع يتيم التعليقات والروابط:

```php
// خدمة التجزئة الدلالية المتكاملة للروابط والتعليقات (EntityContentService.php)
namespace App\Services;

use App\Models\BlockLineage;
use App\Models\Comment;
use App\Models\KnowledgeLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EntityContentService
{
    public function splitBlock(
        string $entityType, 
        string $entityId, 
        string $originalBlockId, 
        array $firstHalfAst, 
        array $secondHalfAst
    ): void {
        $firstBlockId = (string) Str::uuid();
        $secondBlockId = (string) Str::uuid();

        // فحص الـ AST لاستخراج المعرفات الواقعة في كل نصف
        $linksInSecondHalf = $this->extractLinkIdsFromAst($secondHalfAst);
        $commentsInSecondHalf = $this->extractCommentIdsFromAst($secondHalfAst);

        DB::transaction(function () use (
            $entityType, $entityId, $originalBlockId, 
            $firstBlockId, $secondBlockId, 
            $linksInSecondHalf, $commentsInSecondHalf
        ) {
            // 1. تسجيل أنساب الكتل للجهتين
            BlockLineage::create([
                'entity_type'  => $entityType,
                'entity_id'    => $entityId,
                'old_block_id' => $originalBlockId,
                'new_block_id' => $firstBlockId,
                'action'       => 'split',
            ]);

            BlockLineage::create([
                'entity_type'  => $entityType,
                'entity_id'    => $entityId,
                'old_block_id' => $originalBlockId,
                'new_block_id' => $secondBlockId,
                'action'       => 'split',
            ]);

            // 2. ترحيل الروابط المعرفية للنصف الصحيح دلالياً
            if (!empty($linksInSecondHalf)) {
                KnowledgeLink::whereIn('id', $linksInSecondHalf)
                    ->update(['source_block_id' => $secondBlockId]);
            }

            // 3. ترحيل التعليقات الذرية للنصف الصحيح لحمايتها من اليُتم
            if (!empty($commentsInSecondHalf)) {
                Comment::where('entity_type', $entityType)
                    ->where('entity_id', $entityId)
                    ->where('anchor_id', $originalBlockId)
                    ->whereIn('id', $commentsInSecondHalf)
                    ->update(['anchor_id' => $secondBlockId]);
            }
        });
    }
}
```

## 4.3 نمط الإسقاط البياني المحدث للروابط (Materialized Graph Projection)
حلاً لمعادلة (سلاسة القراءة مقابل سرعة الاستعلامات البيانية):
* **أثناء التحرير والقراءة:** يعيش الرابط كعلامة تدفقية داخل الـ JSON (`<span data-segment-link data-id="...">`).
* **لحظة الحفظ (Save Hook):** يقوم الخادم باجتياز شجرة AST واستخراج كافة الروابط المتصالبة والأختام الزمنية، وإسقاطها فوراً في جدول **`knowledge_links`**.
* **النتيجة:** القارئ ينقر على الرابط في سياق الجملة، والباحث ومحرك الـ Knowledge Graph يستعلم عن الروابط والمسارات والمراجع المكسورة بـ B-Tree Index في **1 ميلي ثانية فقط**!

## 4.4 إدارة الوسائط والمشتقات الشبكية (Media & Derivatives Architecture)
لضمان الأداء الفائق على شبكات CDN والتوافق مع المشغلات العالمية:
1. **الصوتيات:** توليد ملفات HLS AAC للتدفق التكيفي، وحساب مصفوفة القمم الصوتية (`waveform_data`) لمرة واحدة عند الرفع.
2. **المرئيات:** توليد تدفق HLS بمستويات جودة متعددة (1080p, 720p, 480p) مع ملف الـ Master Playlist (`.m3u8`)، واستخراج لقطات الشرائح المصغرة بصيغة WebP خفيفة.
3. **المخطوطات:** توليد أهرامات صور عالية الدقة بتنسيق Deep Zoom / PTIF لتغذية خادم بروتوكول IIIF وعارض `Manuscripter`.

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
