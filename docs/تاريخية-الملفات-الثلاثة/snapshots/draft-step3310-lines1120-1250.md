                );
            END IF;
        END IF;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_sync_content_node_soft_delete
AFTER UPDATE OF deleted_at ON content_nodes
FOR EACH ROW
WHEN (OLD.deleted_at IS DISTINCT FROM NEW.deleted_at)
EXECUTE FUNCTION fn_sync_content_node_soft_delete();
```

---

## 3.6 جداول العنونة الثابتة وإعادة التوجيه (Persistent Identifiers & Redirects)
لحماية الروابط الدائمة (Permalinks) من الكسر وضمان استقرار المراجع الأكاديمية عند نقل العقد أو تعديل الـ Slugs:

```sql
CREATE TABLE node_redirects (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    old_slug VARCHAR(255) NOT NULL,
    node_id UUID NOT NULL REFERENCES content_nodes(id) ON DELETE CASCADE,
    http_status SMALLINT DEFAULT 301 CHECK (http_status IN (301, 302, 308)),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE UNIQUE INDEX uq_node_redirects_slug ON node_redirects(entity_type, entity_id, old_slug);
CREATE INDEX idx_node_redirects_target ON node_redirects(node_id);
```

---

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
    
    -- إحصائيات المراجعة ومؤشرات التحقيق
    word_count INTEGER DEFAULT 0,      -- عدد كلمات النسخة لحساب مؤشرات الفارق (Diff Metrics)
    char_count INTEGER DEFAULT 0,      -- عدد الحروف
    change_summary TEXT,               -- بيان ملخص للتغييرات التحريرية المجراة
    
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
يمثل جدولاً بيانياً موحداً فائق القوة يربط بين الأصول والعُقد وسجلات المصحف والمتون في شبكة معرفية متكاملة (Knowledge Graph)، مدعوماً بالعنونة الكونية القياسية لحل أي تعارض في الأنواع الفيزيائية للمفاتيح:

```sql
CREATE TABLE knowledge_links (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    
    -- العنونة الكونية الصريحة (Universal URN Addressing)
    source_urn VARCHAR(255) NOT NULL,   -- e.g., "urn:entity:book:sahih-bukhari", "urn:entity:quran:ayah:2:255"
    target_urn VARCHAR(255) NOT NULL,   -- e.g., "urn:entity:matn:alfiyyah:node:10"
    
    -- الطرف المصدر (مرونة استيعاب UUIDs والأرقام التسلسلية)
    source_type VARCHAR(50) NOT NULL CHECK (source_type IN ('book', 'manuscript', 'audio', 'video', 'content_node', 'quran_ayah', 'matn_node')),
    source_id VARCHAR(100) NOT NULL,
    source_block_id VARCHAR(100),       -- المعرف الذري للكتلة (anchor_id)
    
    -- الطرف الهدف (مرونة استيعاب UUIDs والأرقام التسلسلية)
    target_type VARCHAR(50) NOT NULL CHECK (target_type IN ('book', 'manuscript', 'audio', 'video', 'content_node', 'quran_ayah', 'matn_node')),
    target_id VARCHAR(100) NOT NULL,
    target_block_id VARCHAR(100),       -- المعرف الذري للكتلة (anchor_id)
    
    -- الطبيعة العلمية والدلالية للرابط
    relation_type VARCHAR(50) NOT NULL, -- cites, explains, parallels, transcribes, refutes, tafsir...
    is_bidirectional BOOLEAN DEFAULT FALSE, -- هل الرابط متماثل ثنائي الاتجاه (معارضة، نظير، موازاة)
    
    -- التوثيق والموثوقية والاعتماد العلمي
    weight NUMERIC(3, 2) DEFAULT 1.00,
    confidence NUMERIC(3, 2) DEFAULT 1.00,
    metadata JSONB DEFAULT '{}'::jsonb,  -- يحمل: timestamp_display, folio_label, notes...
    
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    verified_by UUID REFERENCES users(id) ON DELETE SET NULL, -- المحقق المعتمد لصحة الرابط
    verified_at TIMESTAMP WITH TIME ZONE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

> [!WARNING]
> **التحذير المعماري الحاسم ضد تضخم جدول الروابط:**
