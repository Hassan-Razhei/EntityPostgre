    metadata JSONB DEFAULT '{}'::jsonb,                  -- للبحر، القافية، الروي، رقم البيت في المنظومة، فروق الروايات
    
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE INDEX idx_matn_nodes_entity ON matn_nodes(matn_entity_type, matn_entity_id);
CREATE INDEX idx_matn_nodes_parent_order ON matn_nodes(parent_id, order_index);
CREATE INDEX idx_matn_nodes_path_gist ON matn_nodes USING GIST (path);
CREATE INDEX idx_matn_nodes_type_style ON matn_nodes(type, matn_style);
CREATE INDEX idx_matn_nodes_commentaries_gin ON matn_nodes USING GIN (commentaries);
```

---

## 3.4 ميثاق العقد البرمجي الموحد للعُقد (The Unified Node Contract Specification)
لضمان تعامل محرك الاستوديو والواجهة الأمامية (`Tiptap`, `Vue.js`) مع كافة أشكال العُقد دون ازدواجية برمجية أو تشعيب في الكود، تلتزم كائنات `ContentNode`, `MatnNode`, و `QuranAyah` بتقديم العقد البرمجي الموحد التالي:

```typescript
export interface UnifiedNodeContract {
  id: string;                     // المعرف الفريد (UUID أو معرف الآية الموحد 1-6236)
  origin_table: 'content_nodes' | 'matn_nodes' | 'quran_ayahs';
  entity_type: 'book' | 'manuscript' | 'audio' | 'video' | 'quran';
  entity_id: string;              // معرف الأصل الحامل
  node_type: string;              // 'part' | 'bab' | 'chapter' | 'folio' | 'page' | 'segment' | 'matn_sentence' | 'matn_bayt' | 'quranic_verse'
  parent_id: string | null;
  path: string | null;            // مسار LTREE المترابط
  title: string | null;
  content_json: Record<string, any>; // وثيقة Tiptap AST المتجانسة
  plain_text: string;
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
