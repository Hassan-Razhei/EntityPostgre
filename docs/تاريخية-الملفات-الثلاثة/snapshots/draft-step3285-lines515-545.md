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
