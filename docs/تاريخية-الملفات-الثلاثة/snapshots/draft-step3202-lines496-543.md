
---

## 3.2 سجل المصحف الشريف المعياري والسيادي (The Canonical Quran Registry)
المصحف الشريف هو الأصل المعصوم السيادي في الطبقة الأولى، وتُعامل آياته كمرجعية رقمية حاكمة مطلقة ترتبط بها سائر تفاسير وعلوم الأمة:

```sql
-- 1. جدول سور القرآن الكريم (114 سورة)
CREATE TABLE quran_surahs (
    id SMALLINT PRIMARY KEY,                             -- 1 إلى 114 (الترقيم التوقيفي للسورة)
    name_arabic VARCHAR(100) NOT NULL,                  -- 'الفاتحة', 'البقرة'...
    name_english VARCHAR(100) NOT NULL,                 -- 'Al-Fatihah', 'Al-Baqarah'...
    revelation_type VARCHAR(20) NOT NULL CHECK (revelation_type IN ('meccan', 'medinan')),
    ayahs_count SMALLINT NOT NULL,                      -- عدد آيات السورة
    order_index SMALLINT NOT NULL UNIQUE                -- الترتيب المصحفي التوقيفي
);

-- 2. جدول آيات القرآن الكريم (6,236 آية مرقومة ذرياً)
CREATE TABLE quran_ayahs (
    id INTEGER PRIMARY KEY,                              -- 1 إلى 6236 (الترقيم التسلسلي العالمي التوقيفي للآية)
    surah_id SMALLINT NOT NULL REFERENCES quran_surahs(id) ON DELETE RESTRICT,
    ayah_number SMALLINT NOT NULL,                       -- رقم الآية داخل السورة
    juz SMALLINT NOT NULL,                               -- 1 إلى 30
    hizb SMALLINT NOT NULL,                              -- 1 إلى 60
    rub SMALLINT NOT NULL,                               -- 1 إلى 240
    page SMALLINT NOT NULL,                              -- 1 إلى 604 (ترقيم مصحف المدينة النبوية)
    
    -- الرسمان المعتمدان (العثماني التوقيفي والإملائي القياسي)
    text_uthmani TEXT NOT NULL,                          -- بالرسم العثماني التوقيفي وضبط المصحف وعلامات الوقف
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
