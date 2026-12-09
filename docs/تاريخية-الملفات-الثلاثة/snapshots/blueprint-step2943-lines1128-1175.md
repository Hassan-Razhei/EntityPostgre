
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
