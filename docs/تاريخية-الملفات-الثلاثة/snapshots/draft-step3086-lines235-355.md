| 4 | **الأسطر (48 – 57):**<br>المبحث 1.4 [القانون الذهبي: عتبة التفكيك الهيكلي]. | إطلاق قاعدة حظر تفكيك أسطر قاعدة البيانات لما دون الفصل، دون إيراد **الاستثناء المنهجي للمتون التأسيسية (The Matn Decomposition Exception)**، مما يوهم حظر تجزئة المتن إلى جمله التأسيسية في أسطر DB. | إدراج استثناء صريح للمتون التأسيسية في سجل `matn_nodes` من التوقف عند الفصل؛ حيث يُسمح بتفكيك المتن إلى مستوى (الجملة النثرية / البيت الشعري) كأسطر فيزيائية مستقلة، لتمكين شاشات المقارنة المتزامنة للشروح وربط الحواشي. | إلحاق بند استثناء دستوري صريح في نهاية المبحث 1.4 يقر خصوصية تفكيك المتون التأسيسية ذرياً في سجلها المعياري. |

---

## 🗄️ 6. الصياغة التنفيذية المقترحة: جداول السجلات المعيارية والعقد الموحد (ضمن الجزء الثالث)
*(الصياغة التنفيذية الجاهزة للاستقرار في الدستور المعماري كأقسام تخصصية جديدة ومعدلة في الجزء الثالث)*

---

### أ) جداول سجل المصحف الشريف المعياري (The Canonical Quran Registry):

```sql
-- 1. جدول سور القرآن الكريم (114 سورة)
CREATE TABLE quran_surahs (
    id SMALLINT PRIMARY KEY,                             -- 1 إلى 114 (الترقيم التوقيفي للسورة)
    name_arabic VARCHAR(100) NOT NULL,                  -- 'الفاتحة', 'البقرة'...
    name_english VARCHAR(100) NOT NULL,                 -- 'Al-Fatihah', 'Al-Baqarah'...
    revelation_type VARCHAR(20) NOT NULL CHECK (revelation_type IN ('meccan', 'medinan')),
    ayahs_count SMALLINT NOT NULL,                      -- عدد آيات السورة
    order_index SMALLINT NOT NULL UNIQUE                -- ترتيب النزول أو الترتيب المصحفي
);

-- 2. جدول آيات القرآن الكريم (6,236 آية مرقومة ذرياً)
CREATE TABLE quran_ayahs (
    id INTEGER PRIMARY KEY,                              -- 1 إلى 6236 (الترقيم التسلسلي العالمي للآية)
    surah_id SMALLINT NOT NULL REFERENCES quran_surahs(id) ON DELETE RESTRICT,
    ayah_number SMALLINT NOT NULL,                       -- رقم الآية داخل السورة
    juz SMALLINT NOT NULL,                               -- 1 إلى 30
    hizb SMALLINT NOT NULL,                              -- 1 إلى 60
    rub SMALLINT NOT NULL,                               -- 1 إلى 240
    page SMALLINT NOT NULL,                              -- 1 إلى 604 (ترقيم مصحف المدينة النبوية)
    
    -- الرسمان المعتمدان (العثماني التوقيفي والإملائي القياسي)
    text_uthmani TEXT NOT NULL,                          -- بالرسم العثماني الكامل وضبط المصحف وعلامات الوقف
    text_imlaei TEXT NOT NULL,                           -- بالرسم الإملائي المعاصر لخدمة محركات البحث FTS والمطابقة الفورية
    
    -- وثيقة العقد البرمجي الموحد (Tiptap / ProseMirror AST)
    content_json JSONB NOT NULL,
    metadata JSONB DEFAULT '{}'::jsonb,                  -- أسباب النزول، علامات الوقف، السجدات، الفضائل
    
    CONSTRAINT uq_surah_ayah UNIQUE (surah_id, ayah_number),
    CONSTRAINT chk_juz CHECK (juz BETWEEN 1 AND 30),
    CONSTRAINT chk_hizb CHECK (hizb BETWEEN 1 AND 60),
    CONSTRAINT chk_page CHECK (page BETWEEN 1 AND 604)
);

CREATE INDEX idx_quran_ayahs_surah_ayah ON quran_ayahs(surah_id, ayah_number);
CREATE INDEX idx_quran_ayahs_juz_page ON quran_ayahs(juz, page);
CREATE INDEX idx_quran_ayahs_imlaei_trgm ON quran_ayahs USING GIN (text_imlaei gin_trgm_ops);
```

---

### ب) جدول سجل المتون التأسيسية المعتمدة (`matn_nodes`):

```sql
-- جدول المتون التأسيسية المفرزة ذرياً بجملها وأبياتها
CREATE TABLE matn_nodes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    
    -- الارتباط بالأصل المسجل (كتاب أو مخطوط محقق)
    matn_entity_type VARCHAR(50) NOT NULL CHECK (matn_entity_type IN ('book', 'manuscript')),
    matn_entity_id UUID NOT NULL,                        -- يشير للمصنف في books أو manuscripts
    
    -- الشجرة الهرمية للمتن (أبواب، فصول، ثم جمل/أبيات)
    parent_id UUID REFERENCES matn_nodes(id) ON DELETE NO ACTION DEFERRABLE INITIALLY DEFERRED,
    path LTREE,
    
    -- هوية العقدة ونمطها التراثي
    type VARCHAR(50) NOT NULL,                           -- 'sub_book', 'bab', 'fasl', 'matn_sentence', 'matn_bayt'
    matn_style VARCHAR(20) DEFAULT 'prose' CHECK (matn_style IN ('prose', 'verse')), -- نمط المتن: نثري أم منظوم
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
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE INDEX idx_matn_nodes_entity ON matn_nodes(matn_entity_type, matn_entity_id);
CREATE INDEX idx_matn_nodes_parent_order ON matn_nodes(parent_id, order_index);
CREATE INDEX idx_matn_nodes_path_gist ON matn_nodes USING GIST (path);
CREATE INDEX idx_matn_nodes_type_style ON matn_nodes(type, matn_style);
CREATE INDEX idx_matn_nodes_commentaries_gin ON matn_nodes USING GIN (commentaries);
```

---

### ج) ميثاق العقد البرمجي الموحد للعُقد (The Unified Node Contract Specification):
تلتزم كائنات `ContentNode`, `MatnNode`, و `QuranAyah` بتقديم الحقول المعيارية التالية للـ API ومحرك الاستوديو:
```typescript
interface UnifiedNodeContract {
  id: string;                     // المعرف الفريد (UUID أو معرف الآية الموحد)
  origin_table: 'content_nodes' | 'matn_nodes' | 'quran_ayahs';
  entity_type: string;            // 'book', 'manuscript', 'audio', 'video', 'quran'
  entity_id: string;              // معرف الأصل
  node_type: string;              // 'fasl', 'folio', 'page', 'matn_sentence', 'matn_bayt', 'quranic_verse'
  parent_id: string | null;
  path: string | null;            // مسار LTREE
  title: string | null;
  content_json: object;           // وثيقة Tiptap AST المتجانسة
  plain_text: string;
  metadata: Record<string, any>;
  order_index: number;
}
```

---

## 📋 7. جدول استدراك الجزء الثالث: المواصفات التنفيذية لقاعدة البيانات (الأسطر 66 – 1070)

| # | الخلل | بيان الخلل | التصحيح | الخطوة العملية |
