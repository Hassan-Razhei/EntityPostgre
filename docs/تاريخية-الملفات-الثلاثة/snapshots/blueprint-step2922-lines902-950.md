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
