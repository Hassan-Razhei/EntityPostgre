CREATE INDEX idx_authorables_entity ON authorables(authorable_type, authorable_id);

-- 4. جسر ربط الأصول بالمحققين والنساخ والمترجمين مع الدور المنضبط (Bookables Pivot with Roles)
CREATE TABLE bookables (
    booker_id UUID NOT NULL REFERENCES bookers(id) ON DELETE CASCADE,
    bookable_type VARCHAR(50) NOT NULL,
    bookable_id UUID NOT NULL,
    role VARCHAR(50) NOT NULL CHECK (role IN ('investigator', 'scribe', 'translator', 'reviser', 'reader', 'commentator', 'preface_writer')),
    order_index INTEGER DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    PRIMARY KEY (booker_id, bookable_type, bookable_id, role)
);

CREATE INDEX idx_bookables_entity ON bookables(bookable_type, bookable_id, role);
```

---

## 3.3 سجل المصحف الشريف المعياري والسيادي (The Canonical Quran Registry)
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
    uuid UUID DEFAULT gen_random_uuid() UNIQUE NOT NULL, -- معرف UUID بوليمورفي سيادي للربط المتطابق مع شبكة المعرفة
    canonical_urn VARCHAR(255) GENERATED ALWAYS AS ('urn:entity:quran:ayah:' || surah_id::text || ':' || ayah_number::text) STORED UNIQUE,
    surah_id SMALLINT NOT NULL REFERENCES quran_surahs(id) ON DELETE RESTRICT,
    ayah_number SMALLINT NOT NULL,                       -- رقم الآية داخل السورة
    juz SMALLINT NOT NULL,                               -- 1 إلى 30
    hizb SMALLINT NOT NULL,                              -- 1 إلى 60
    rub SMALLINT NOT NULL,                               -- 1 إلى 240
    page SMALLINT NOT NULL,                              -- 1 إلى 604 (ترقيم مصحف المدينة النبوية)
    manzil SMALLINT CHECK (manzil BETWEEN 1 AND 7),     -- المنازل السبعة لتقسيم الختمة الأسبوعية
    sajdah_type VARCHAR(20) DEFAULT NULL CHECK (sajdah_type IS NULL OR sajdah_type IN ('recommended', 'obligatory')), -- نوع سجدة التلاوة إن وجدت
    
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
