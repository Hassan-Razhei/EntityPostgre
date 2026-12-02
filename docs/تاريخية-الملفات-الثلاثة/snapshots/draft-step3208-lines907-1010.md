## 3.7 جدول سجل المراجعات والإصدارات التاريخية (`node_revisions`)
يحتفظ جدول `content_nodes` و `matn_nodes` **فقط بالنسخة الحية النشطة حالياً**، بينما تُعزل كافة النسخ والتعديلات التاريخية السابقة في هذا الجدول الأرشيفي المتخصص لمكافحة انتفاخ قاعدة البيانات (Table Bloat):

```sql
CREATE TABLE node_revisions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    node_type VARCHAR(50) NOT NULL DEFAULT 'content_node', -- 'content_node' أو 'matn_node'
    node_id UUID NOT NULL,
    version_number INTEGER NOT NULL,
    content_hash CHAR(64) NOT NULL,    -- تجزئة SHA-256 لمنع تكرار النسخ المتطابقة
    
    -- لقطة كاملة للنص ومحتوى المحرر في هذه النسخة
    title VARCHAR(500) NOT NULL,
    content_html TEXT,
    content_json JSONB,
    plain_text TEXT,
    
    -- بيانات التعديل والتدقيق
    reason VARCHAR(255),               -- سبب التعديل (تصحيح سقط، تحقيق لفظ، مقابلة)
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    
    CONSTRAINT uq_node_version UNIQUE(node_id, version_number)
);

CREATE INDEX idx_revisions_node ON node_revisions(node_id, version_number DESC);
CREATE INDEX idx_revisions_author ON node_revisions(created_by);
CREATE INDEX idx_revisions_hash ON node_revisions(node_id, content_hash);

-- محفز الترقيم الذري التلقائي للمراجعات لحماية uq_node_version من سباق الحفظ المتزامن
CREATE OR REPLACE FUNCTION trg_assign_node_revision_version()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.version_number IS NULL OR NEW.version_number <= 0 THEN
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

## 3.8 جدول شبكة المعرفة والربط المتصالب الموحد (`knowledge_links`)
يمثل جدولاً بيانياً موحداً فائق القوة يربط بين الأصول والعُقد وسجلات المصحف والمتون في شبكة معرفية متكاملة (Knowledge Graph):

```sql
CREATE TABLE knowledge_links (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    
    -- الطرف المصدر (يشمل الأصول الأربعة، العقدة العامة، وسجلات المصحف والمتون)
    source_type VARCHAR(50) NOT NULL CHECK (source_type IN ('book', 'manuscript', 'audio', 'video', 'content_node', 'quran_ayah', 'matn_node')),
    source_id UUID NOT NULL,
    source_block_id VARCHAR(100),       -- المعرف الذري للكتلة (anchor_id)
    
    -- الطرف الهدف (يشمل الأصول الأربعة، العقدة العامة، وسجلات المصحف والمتون)
    target_type VARCHAR(50) NOT NULL CHECK (target_type IN ('book', 'manuscript', 'audio', 'video', 'content_node', 'quran_ayah', 'matn_node')),
    target_id UUID NOT NULL,
    target_block_id VARCHAR(100),       -- المعرف الذري للكتلة (anchor_id)
    
    -- الطبيعة العلمية والدلالية للرابط
    relation_type VARCHAR(50) NOT NULL, -- cites, explains, parallels, transcribes, refutes, tafsir...
    
    -- التوثيق والموثوقية
    weight NUMERIC(3, 2) DEFAULT 1.00,
    confidence NUMERIC(3, 2) DEFAULT 1.00,
    metadata JSONB DEFAULT '{}'::jsonb,  -- يحمل: timestamp_display, folio_label, notes...
    
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

> [!WARNING]
> **التحذير المعماري الحاسم ضد تضخم جدول الروابط:**  
> يُحظر قطيعاً استخدام جدول `knowledge_links` لتخزين شروحات المتون المتكررة؛ حيث تُوجّه الشروحات حصراً إلى حقل `commentaries JSONB` بجدول `matn_nodes`، درءاً لانفجار الفهارس وتدهور أداء استعلامات الشبكة المعرفية.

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
namespace App\Observers;

use App\Models\KnowledgeLink;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
