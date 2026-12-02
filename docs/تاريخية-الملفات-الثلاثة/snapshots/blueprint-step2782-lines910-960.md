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
