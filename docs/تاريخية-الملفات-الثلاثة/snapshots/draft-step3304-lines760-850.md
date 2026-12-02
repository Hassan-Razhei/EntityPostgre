CREATE INDEX idx_quran_ayahs_uuid ON quran_ayahs(uuid);
CREATE INDEX idx_quran_ayahs_canonical_urn ON quran_ayahs(canonical_urn);
CREATE INDEX idx_quran_ayahs_surah_ayah ON quran_ayahs(surah_id, ayah_number);
CREATE INDEX idx_quran_ayahs_juz_page ON quran_ayahs(juz, page);
CREATE INDEX idx_quran_ayahs_imlaei_trgm ON quran_ayahs USING GIN (text_imlaei gin_trgm_ops);
```

---

## 3.3 سجل المتون التأسيسية المعتمدة ومستودع الشروح المقارنة (`matn_nodes`)
انطلاقاً من الحقيقة الوجودية: **"كل متن كتاب أو مخطوط، وليس كل كتاب أو مخطوط متناً"**؛ يُفرد للمتون سجل معياري مستقل يستوعب التفكيك الذري للمتن بجمله وأبياته، ويحمل في أحشائه مستودع الشروحات المقارنة اللحظي دون تفجير جدول الروابط:

```sql
CREATE TABLE matn_nodes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    canonical_urn VARCHAR(255) UNIQUE,                  -- المعرف الكوني الدائم للمتن أو لبيت المنظومة
    
    -- الارتباط بالأصل المحقق (كتاب أو مخطوط) وبالناظم/المؤلف
    matn_entity_type VARCHAR(50) NOT NULL CHECK (matn_entity_type IN ('book', 'manuscript')),
    matn_entity_id UUID NOT NULL,                        -- يشير للمصنف في books أو manuscripts
    author_id UUID REFERENCES authors(id) ON DELETE SET NULL, -- ناظم أو مؤلف المتن التأسيسي
    
    -- الشجرة الهرمية للمتن (أبواب، فصول، ثم جمل/أبيات)
    parent_id UUID REFERENCES matn_nodes(id) ON DELETE NO ACTION DEFERRABLE INITIALLY DEFERRED,
    path LTREE,
    
    -- هوية العقدة ونمطها التراثي والعروضي
    type VARCHAR(50) NOT NULL,                           -- 'sub_book', 'bab', 'fasl', 'matn_sentence', 'matn_bayt'
    matn_style VARCHAR(20) DEFAULT 'prose' CHECK (matn_style IN ('prose', 'verse')), -- نمط المتن: نثري أم منظوم
    bayt_number INTEGER,                                 -- الترقيم التسلسلي الصريح لبيت المنظومة (1 إلى 1002 في الألفية)
    meter VARCHAR(100),                                  -- بحر النظم (الرجز، الطويل، البسيط، الكامل...)
    rhyme VARCHAR(50),                                   -- حرف الروي والقافية (النونية، اللامية، الرائية...)
    title VARCHAR(500),
    order_index INTEGER DEFAULT 0,
    
    -- النص المعتمد للمتن (متوافق مع العقد البرمجي الموحد)
    content_json JSONB NOT NULL,                         -- وثيقة المحرر الموحدة (نثر أو قالب شعر ثنائي الشطرين)
    plain_text TEXT NOT NULL,                            -- النص المجرد لجملة أو بيت المتن مفهرس للبحث
    
    -- مستودع الشروحات المقارنة اللحظي (Comparative Commentaries Repository)
    commentaries JSONB DEFAULT '[]'::jsonb,              -- مصفوفة الشروح والحواشي المقترنة بهذه الجملة/البيت
    
    -- البيانات العروضية والتراثية الوصفية
    metadata JSONB DEFAULT '{}'::jsonb,                  -- للبحر، القافية، الروي، رقم البيت في المنظومة، فروق الروايات
    
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_matn_nodes_entity ON matn_nodes(matn_entity_type, matn_entity_id);
CREATE INDEX idx_matn_nodes_author ON matn_nodes(author_id);
CREATE INDEX idx_matn_nodes_bayt ON matn_nodes(bayt_number);
CREATE INDEX idx_matn_nodes_parent_order ON matn_nodes(parent_id, order_index);
CREATE INDEX idx_matn_nodes_path_gist ON matn_nodes USING GIST (path);
CREATE INDEX idx_matn_nodes_type_style ON matn_nodes(type, matn_style);
CREATE INDEX idx_matn_nodes_canonical_urn ON matn_nodes(canonical_urn);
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
    canonical_urn VARCHAR(255) UNIQUE,                  -- المعرف الكوني الدائم للعقدة (e.g., urn:entity:node:{id})
