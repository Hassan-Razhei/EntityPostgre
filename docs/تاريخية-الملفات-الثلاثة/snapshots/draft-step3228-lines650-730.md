  metadata: Record<string, any>;
  order_index: number;
}
```

---

## 3.5 جدول العُقد الموحد والسيادي (`content_nodes`)
هو الجدول المركزي الذي يستوعب شجرة كافة الأصول التفسيرية (كتب، مخطوطات، صوتيات، مرئيات)، مدمجاً به الأعمدة الصريحة للخصائص الحرجة مع الانضباط الصارم بقانون عتبة التفكيك الهيكلي:

```sql
CREATE TABLE content_nodes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    
    -- الربط البوليمورفي بالأصل (Book, Manuscript, Audio, Video)
    entity_type VARCHAR(50) NOT NULL CHECK (entity_type IN ('book', 'manuscript', 'audio', 'video')),
    entity_id UUID NOT NULL,
    
    -- الشجرة الهرمية الذاتية (Self-Referencing Adjacency Tree)
    -- قيد المنع الصارم القابل للتأجيل (NO ACTION DEFERRABLE) لحماية الشجرة من الحذف الفجائي مع إتاحة الحذف النهائي بـ Statement واحدة
    parent_id UUID REFERENCES content_nodes(id) ON DELETE NO ACTION DEFERRABLE INITIALLY DEFERRED,
    
    -- المسار الهرمي المتقدم المشتق للأشجار الكبرى
    path LTREE,
    
    -- هوية العقدة ونوعها وترتيبها (منضبطة بالعتبة ومستبعد منها المسائل)
    type VARCHAR(50) NOT NULL, -- sub_book, part, bab, chapter, folio, page, segment, scene...
    title VARCHAR(500) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    "order" INTEGER DEFAULT 0,
    
    -- الأعمدة الصريحة للخصائص الحرجة (مرونة استيعاب اللوحة والصفحة المفردة للمخطوط والزمن للوسائط)
    folio_number INTEGER,
    folio_side VARCHAR(5),       -- 'a', 'b', 'recto', 'verso' (اختياري لاستيعاب الترقيم بالصفحة)
    page_number INTEGER,        -- الترقيم بالصفحة المفردة للمخطوطات الرقمية والممسوحة ضوئياً
    start_ms BIGINT,             -- التوقيت الزمني بالمللي ثانية للصوتيات والمرئيات
    end_ms BIGINT,
    
    -- المتن والمحتوى التحريري (الثالوث النصي للنسخة النشطة الحالية)
    content_html TEXT,           -- للعرض الفوري والقراءة دون معالجة
    plain_text TEXT,             -- مفهرس للبحث النصي الشامل
    content_json JSONB,          -- شجرة المحرر الذرية (Tiptap / ProseMirror AST)
    
    -- الحاويات الوثائقية الإضافية
    metadata JSONB DEFAULT '{}'::jsonb,
    
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE,
    
    -- قيود التحقق الصارمة على مستوى قاعدة البيانات (CHECK Constraints)
    CONSTRAINT chk_folio_number CHECK (folio_number IS NULL OR folio_number > 0),
    CONSTRAINT chk_page_number CHECK (page_number IS NULL OR page_number > 0),
    CONSTRAINT chk_folio_side CHECK (folio_side IS NULL OR folio_side IN ('a', 'b', 'recto', 'verso')),
    CONSTRAINT chk_time_range CHECK (start_ms IS NULL OR end_ms IS NULL OR start_ms <= end_ms)
);

CREATE INDEX idx_content_nodes_entity ON content_nodes(entity_type, entity_id);
CREATE INDEX idx_content_nodes_parent ON content_nodes(parent_id, "order");
CREATE INDEX idx_content_nodes_path_gist ON content_nodes USING GIST (path);
CREATE INDEX idx_content_nodes_type ON content_nodes(entity_type, type);
CREATE INDEX idx_content_nodes_time ON content_nodes(entity_id, start_ms) WHERE start_ms IS NOT NULL;
CREATE INDEX idx_content_nodes_folio ON content_nodes(entity_id, folio_number, folio_side) WHERE folio_number IS NOT NULL;
CREATE INDEX idx_content_nodes_json_gin ON content_nodes USING GIN (content_json);
CREATE INDEX idx_content_nodes_metadata_gin ON content_nodes USING GIN (metadata);

-- ====================================================================
-- جدول أقفال الاستوديو السريع والمحمي من انتفاخ MVCC (Ephemeral Studio Locks)
-- ====================================================================
CREATE UNLOGGED TABLE studio_locks (
    node_id UUID PRIMARY KEY,
    user_id UUID NOT NULL, -- بدون FK صريح لامتناع قيود المفاتيح الأجنبية على جداول UNLOGGED في نواة PostgreSQL
    lock_token VARCHAR(100) NOT NULL,
    locked_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    expires_at TIMESTAMP WITH TIME ZONE NOT NULL
);

CREATE INDEX idx_studio_locks_expires ON studio_locks(expires_at);

-- دالة تنظيف الأقفال المنتهية واليتيمة دورياً لجدول studio_locks
CREATE OR REPLACE FUNCTION cleanup_orphaned_locks()
