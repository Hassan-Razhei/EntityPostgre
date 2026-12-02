CREATE INDEX idx_videos_series_season_ep ON videos(series_id, season_number, episode_number);
CREATE INDEX idx_videos_content_status ON videos(content_type, status);
CREATE INDEX idx_videos_audio_status ON videos(audio_id, status);
CREATE INDEX idx_videos_book_status ON videos(book_id, status);
CREATE INDEX idx_videos_year_status ON videos(recording_hijri_year, status);
CREATE INDEX idx_videos_external_id ON videos(external_id);
CREATE INDEX idx_videos_metadata_gin ON videos USING GIN (metadata);
```

---

## 2.2 جدول العُقد الموحد والسيادي (`content_nodes`)
هو الجدول المركزي الذي يستوعب شجرة كافة الأصول، مدمجاً به الأعمدة الصريحة للخصائص الحرجة، لضمان أعلى سرعة استعلام (B-Tree 1-2ms) دون الحاجة لجداول فرعية مشتتة:

```sql
CREATE TABLE content_nodes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    
    -- الربط البوليمورفي بالأصل (Book, Manuscript, Audio, Video)
    entity_type VARCHAR(50) NOT NULL CHECK (entity_type IN ('book', 'manuscript', 'audio', 'video')),
    entity_id UUID NOT NULL,
    
    -- الشجرة الهرمية الذاتية (Self-Referencing Adjacency Tree)
    -- قيد المنع الصارم القابل للتأجيل (NO ACTION DEFERRABLE) لحماية الشجرة من الحذف الفجائي مع إتاحة الحذف النهائي بـ Statement واحدة
    parent_id UUID REFERENCES content_nodes(id) ON DELETE NO ACTION DEFERRABLE INITIALLY DEFERRED,
    
    -- المسار الهرمي المتقدم المشتق (اختياري للأشجار العميقة المليارية)
    path LTREE,
    
    -- هوية العقدة ونوعها وترتيبها
    type VARCHAR(50) NOT NULL, -- sub_book, part, bab, chapter, masalah, folio, segment, scene...
    title VARCHAR(500) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    "order" INTEGER DEFAULT 0,
    
    -- الأعمدة الصريحة للخصائص الحرجة (سرعة B-Tree والتحقق الصارم)
    folio_number INTEGER,
    folio_side VARCHAR(5),       -- 'a', 'b', 'recto', 'verso'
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
    CONSTRAINT chk_folio_side CHECK (folio_side IS NULL OR folio_side IN ('a', 'b', 'recto', 'verso')),
    CONSTRAINT chk_time_range CHECK (start_ms IS NULL OR end_ms IS NULL OR start_ms <= end_ms)
);

-- ====================================================================
-- جدول أقفال الاستوديو السريع والمحمي من انتفاخ MVCC (Ephemeral Studio Locks)
-- ====================================================================
-- جدول UNLOGGED خفيف لا يُكتب في WAL ولا يُثقل MVCC، ومصمم لنبضات القلب اللحظية (Redis L1 / Postgres Fallback)
-- تنبيه معماري دستوري: جداول UNLOGGED تُفرغ تلقائياً (TRUNCATE) عند إعادة تشغيل الخادم أو انهياره، ولا تُنسخ للـ Replicas.
-- كما يمنع محرك PostgreSQL صراحة إنشاء مفتاح أجنبي (FK) بين جدول UNLOGGED وجدول LOGGED؛ لذا يُعرّف user_id بدون قيد FK صريح.
-- يُلزم النظام بحصر القراءة والكتابة لهذا الجدول على الاتصال الكاتب الأساسي (DB::connection('pgsql::write'))،
-- وتطبيق نمط الشفاء الذاتي (Self-Healing Reacquisition) بنبضات القلب مع الجدولة الدورية لدالة تنظيف الأقفال.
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
RETURNS INTEGER AS $$
DECLARE
    v_deleted_count INTEGER;
BEGIN
    DELETE FROM studio_locks
    WHERE expires_at < NOW()
       OR NOT EXISTS (SELECT 1 FROM users WHERE id = studio_locks.user_id);
