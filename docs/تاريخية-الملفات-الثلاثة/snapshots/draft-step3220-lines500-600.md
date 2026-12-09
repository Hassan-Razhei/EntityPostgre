    transcription_completed_at TIMESTAMP WITH TIME ZONE,
    audio_id UUID REFERENCES audios(id) ON DELETE SET NULL,
    book_id UUID REFERENCES books(id) ON DELETE SET NULL,
    language_id UUID REFERENCES languages(id) ON DELETE SET NULL,
    abstract TEXT,
    description TEXT,
    metadata JSONB DEFAULT '{}'::jsonb,
    license_type VARCHAR(50) DEFAULT 'public_domain',
    copyright_status VARCHAR(50) DEFAULT 'unknown',
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    is_featured BOOLEAN DEFAULT FALSE,
    views_count INTEGER DEFAULT 0,
    plays_count INTEGER DEFAULT 0,
    downloads_count INTEGER DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_videos_series_season_ep ON videos(series_id, season_number, episode_number);
CREATE INDEX idx_videos_content_status ON videos(content_type, status);
CREATE INDEX idx_videos_audio_status ON videos(audio_id, status);
CREATE INDEX idx_videos_book_status ON videos(book_id, status);
CREATE INDEX idx_videos_year_status ON videos(recording_hijri_year, status);
CREATE INDEX idx_videos_external_id ON videos(external_id);
CREATE INDEX idx_videos_canonical_urn ON videos(canonical_urn);
CREATE INDEX idx_videos_metadata_gin ON videos USING GIN (metadata);
```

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

## 3.3 سجل المتون التأسيسية المعتمدة ومستودع الشروح المقارنة (`matn_nodes`)
انطلاقاً من الحقيقة الوجودية: **"كل متن كتاب أو مخطوط، وليس كل كتاب أو مخطوط متناً"**؛ يُفرد للمتون سجل معياري مستقل يستوعب التفكيك الذري للمتن بجمله وأبياته، ويحمل في أحشائه مستودع الشروحات المقارنة اللحظي دون تفجير جدول الروابط:

```sql
CREATE TABLE matn_nodes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    
    -- الارتباط بالأصل المحقق (كتاب أو مخطوط)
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
