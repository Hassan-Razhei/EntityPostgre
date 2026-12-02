## 2.4 جدول سجل المراجعات والإصدارات التاريخية (`node_revisions`)
**حلاً حاسماً لمشكلة انتفاخ الجدول (Table Bloat):**  
يحتفظ جدول `content_nodes` **فقط بالنسخة الحية النشطة حالياً**، بينما تُعزل كافة النسخ والتعديلات التاريخية السابقة في هذا الجدول الأرشيفي المتخصص؛ فلا يتم تحميله إطلاقاً إلا عند طلب مقارنة النسخ أو الاسترجاع في الاستوديو:

> [!WARNING]
> **سياسة مكافحة انتفاخ المراجعات (Milestone-Based Versioning):**  
> يُحظر قطيعاً إنشاء مراجعة تاريخية جديدة عند كل حفظ تلقائي عابر (Debounced Auto-save).  
> تُنشأ المراجعات حصراً عند **نقاط الحفظ الكبرى (Major Milestones)**: كالحفظ اليدوي المباشر من المحقق، أو تغيير حالة العقدة التحقيقية، أو عبر إغلاق جلسة العمل.  
> كما يُلزم النظام بالتحقق من `content_hash (SHA-256)` لمنع حفظ أي نسخة مطابقة سابقة منعاً لهدر التخزين.

```sql
CREATE TABLE node_revisions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    node_id UUID NOT NULL REFERENCES content_nodes(id) ON DELETE CASCADE,
    version_number INTEGER NOT NULL,
    content_hash CHAR(64) NOT NULL,    -- تجزئة SHA-256 لمنع تكرار النسخ المتطابقة
    
    -- لقطة كاملة للنص ومحتوى المحرر في هذه النسخة
    title VARCHAR(500) NOT NULL,
    content_html TEXT,
    content_json JSONB,
    plain_text TEXT,
    
    -- بيانات التعديل والتدقيق
    reason VARCHAR(255),               -- سبب التعديل (تصحيح سقط، تحقيق لفظ، مراجعة)
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    
    CONSTRAINT uq_node_version UNIQUE(node_id, version_number)
);

CREATE INDEX idx_revisions_node ON node_revisions(node_id, version_number DESC);
CREATE INDEX idx_revisions_author ON node_revisions(created_by);
CREATE INDEX idx_revisions_hash ON node_revisions(node_id, content_hash);

-- محفز الترقيم الذري التلقائي للمراجعات لحماية uq_node_version من سباق الحفظ المتزامن (Race-Free Revision Versioning)
CREATE OR REPLACE FUNCTION trg_assign_node_revision_version()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.version_number IS NULL OR NEW.version_number <= 0 THEN
        -- قفل العقدة الأم في content_nodes ذرياً لمنع سباق الترقيم المتزامن
        PERFORM 1 FROM content_nodes WHERE id = NEW.node_id FOR UPDATE;
        
        SELECT COALESCE(MAX(version_number), 0) + 1 INTO NEW.version_number
        FROM node_revisions 
        WHERE node_id = NEW.node_id;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_auto_version_node_revisions
BEFORE INSERT ON node_revisions
FOR EACH ROW
EXECUTE FUNCTION trg_assign_node_revision_version();
```

---

## 2.5 جدول شبكة المعرفة والربط المتصالب الموحد (`knowledge_links`)
يحل هذا الجدول محل الازدواجية السابقة (`node_links` و `entity_relations`)؛ حيث يمثل جدولاً بيانيا موحداً فائق القوة يربط بين الأصول والعُقد والذرات في شبكة معرفية متكاملة (Knowledge Graph):

> [!IMPORTANT]
> **حوكمة الحواف البوليمورفية ومكافحة فخ الـ Global Scope البوليمورفي (Polymorphic Edge Lifecycle Integrity):**  
> نظراً لأن PostgreSQL لا يدعم القيود الأجنبية الصريحة (`Foreign Keys`) على الأعمدة البوليمورفية (`source_type`, `target_type`)، وتجنباً لفخ الـ Global Scope البوليمورفي (الذي يولد 10 استعلامات فرعية و Anti-Joins تدمر أداء التحليلات والشبكة البيانية)، فإن حوكمة الروابط تُحسم دستورياً عبر:  
> 1. تزويد جدول `knowledge_links` بعمود `deleted_at` مع فهرس جزئي صاروخي للروابط الحية فقط (`WHERE deleted_at IS NULL`).  
> 2. تسجيل **`EntityLifecycleObserver` موحد** على كافة نماذج الأصول الأربعة (`Book`, `Manuscript`, `Audio`, `Video`) بالإضافة إلى `ContentNode`:  
>    * في الحذف الناعم (`delete`): يضع `deleted_at` على كافة الروابط الواردة والصادرة في خطوة ذرية واحدة.  
>    * في الاسترجاع (`restore`): يسترجع الروابط الناعمة التابعة للكيان تلقائياً (`onlyTrashed()->restore()`).  
>    * في الحذف النهائي الفيزيائي (`forceDelete`): يتكفل الـ Observer بتنفيذ `forceDelete()` للروابط برمجياً لعدم وجود DB FK Cascade في العلاقات البوليمورفية، قاطعاً دابر الروابط الشبحية (Ghost Links).  
> 3. حصر الـ Global Scope لنموذج `KnowledgeLink` في قيد وحيد مباشر وسريع: `WHERE deleted_at IS NULL` ($O(1)$ B-Tree Scan).

```sql
CREATE TABLE knowledge_links (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    
    -- الطرف المصدر (يمكن أن يكون أصلاً، أو عقدة، أو فقرة محددة)
    source_type VARCHAR(50) NOT NULL,   -- 'book', 'manuscript', 'audio', 'video', 'content_node'
    source_id UUID NOT NULL,
    source_block_id VARCHAR(100),       -- المعرف الذري للكتلة (anchor_id)
    
    -- الطرف الهدف (يمكن أن يكون أصلاً، أو عقدة، أو فقرة، أو توقيتاً)
    target_type VARCHAR(50) NOT NULL,   -- 'book', 'manuscript', 'audio', 'video', 'content_node'
    target_id UUID NOT NULL,
    target_block_id VARCHAR(100),       -- المعرف الذري للكتلة (anchor_id)
    
    -- الطبيعة العلمية والدلالية للرابط
    relation_type VARCHAR(50) NOT NULL, -- cites, commentary, explains, parallels, transcribes, refutes...
    
    -- التوثيق والموثوقية
    weight NUMERIC(3, 2) DEFAULT 1.00,
    confidence NUMERIC(3, 2) DEFAULT 1.00,
    metadata JSONB DEFAULT '{}'::jsonb,  -- يحمل: timestamp_display, folio_label, notes...
    
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

-- فهارس الاستعلام والتفرد المحمية من تصادم الحذف الناعم (Postgres 15+ Partial Unique Index)
-- تنبيه معماري: استُبدل قيد الجدول بفهرس تفرد جزئي (WHERE deleted_at IS NULL) لتمكين إعادة ربط الكيانات 
-- بعد حذف الروابط السابقة ناعماً دون الوقوع في استثناء كسر التفرد (Unique Violation)
CREATE UNIQUE INDEX uq_knowledge_link_active ON knowledge_links (
    source_type, source_id, source_block_id, 
    target_type, target_id, target_block_id, 
    relation_type
) NULLS NOT DISTINCT 
WHERE deleted_at IS NULL;

CREATE INDEX idx_klinks_source ON knowledge_links(source_type, source_id, source_block_id);
CREATE INDEX idx_klinks_target ON knowledge_links(target_type, target_id, target_block_id);
CREATE INDEX idx_klinks_relation ON knowledge_links(relation_type);
```

```php
// مراقب دورة حياة الكيانات والروابط البوليمورفية (EntityLifecycleObserver.php)
// إلزام دستوري: يجب تفعيل Relation::enforceMorphMap([...]) في AppServiceProvider لمنع تضارب أسماء الفئات مع قيود CHECK
namespace App\Observers;

use App\Models\KnowledgeLink;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

class EntityLifecycleObserver
{
    public function deleted(Model $entity): void
    {
        $entityClass = $entity->getMorphClass();
        $entityId = $entity->getKey();

        $linksQuery = KnowledgeLink::where(function ($q) use ($entityClass, $entityId) {
            $q->where('source_type', $entityClass)->where('source_id', $entityId);
        })->orWhere(function ($q) use ($entityClass, $entityId) {
            $q->where('target_type', $entityClass)->where('target_id', $entityId);
        });

        // حسم أيتام الحذف النهائي لغياب الـ DB Foreign Keys في العلاقات البوليمورفية
        if (method_exists($entity, 'isForceDeleting') && $entity->isForceDeleting()) {
            $linksQuery->forceDelete();
        } else {
            $linksQuery->delete();
        }
    }

    public function restored(Model $entity): void
    {
        $entityClass = $entity->getMorphClass();
        $entityId = $entity->getKey();

        // حماية من فخ استرجاع الرابط نصف الميت (Half-Dead Link Restoration Trap):
        // التحقق من أن الطرف المقابل غير محذوف قبل استرجاع الرابط، منعاً لظهور حواف تشير لكيانات ميتة
        $trashedLinks = KnowledgeLink::onlyTrashed()
            ->where(function ($q) use ($entityClass, $entityId) {
                $q->where('source_type', $entityClass)->where('source_id', $entityId);
            })->orWhere(function ($q) use ($entityClass, $entityId) {
                $q->where('target_type', $entityClass)->where('target_id', $entityId);
            })->get();

        foreach ($trashedLinks as $link) {
            $oppositeType = ($link->source_type === $entityClass && $link->source_id === $entityId) 
                ? $link->target_type : $link->source_type;
            $oppositeId = ($link->source_type === $entityClass && $link->source_id === $entityId) 
                ? $link->target_id : $link->source_id;

            $oppositeModel = Relation::getMorphedModel($oppositeType);
            if ($oppositeModel && $oppositeModel::where('id', $oppositeId)->exists()) {
                $link->restore();
            }
        }
    }
}
```

---

## 2.6 جداول التفاعل والتعليق والوسم المستقل

> [!IMPORTANT]
