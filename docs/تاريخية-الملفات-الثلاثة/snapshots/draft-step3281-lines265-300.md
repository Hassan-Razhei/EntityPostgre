>    الاعتماد على أعمدة B-Tree الصريحة وفهارس GiST المتقدمة لمسارات `LTREE` وفهارس GIN الثلاثية للبحث النصي العربي، لتحقيق زمن استجابة يتراوح بين 1 إلى 2 ميلي ثانية.
> 4. **النزاهة المرجعية وحظر الروابط الشبحية:**  
>    إحكام القيود المرجعية عبر الحذف المتأخر المنسق (`DEFERRABLE`)، والرقابة الذرية عبر المراقبين (`EntityLifecycleObserver`) والصندوق الصادر للمعالجة غير المتزامنة للأشجار الضخمة.

---

## 3.1 بنية الأصول الأربعة السيادية (Polymorphic Core Assets)
ترتبط العُقد بالأصول عبر العلاقات البوليمورفية الصلبة (`uuidMorphs`) الموجهة لجداول الأصول الحقيقية في النظام، مع الالتزام التام بالفصل بين المصنف المجرد، والنسخة المادية، والطبعات، والشجرة النصية:

```sql
-- 1. جدول الكتب (المصنف الفكري المجرد - The Work)
CREATE TABLE books (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    canonical_urn VARCHAR(255) UNIQUE,                  -- المعرف الكوني الدائم (e.g., urn:entity:book:{slug})
    title VARCHAR(500) NOT NULL,
    subtitle VARCHAR(500),
    original_title VARCHAR(500),
    slug VARCHAR(255) UNIQUE NOT NULL,
    isbn VARCHAR(20) UNIQUE,                             -- الرقم الدولي المعياري للكتاب
    author VARCHAR(255),                                -- كاش نصي سريع للعرض (الضبط الاستنادي عبر authorables)
    author_death_hijri_year INTEGER,                    -- سنة وفاة المؤلف بالهجري للترتيب والفرز الزمني التراثي الفوري
    volumes_count INTEGER DEFAULT 1,                    -- عدد مجلدات المصنف
    pages_count INTEGER DEFAULT 0,                      -- إجمالي عدد الصفحات
    status VARCHAR(30) DEFAULT 'draft' CHECK (status IN ('draft', 'transcribed', 'verified', 'revised', 'curriculum', 'scholarly', 'published')),
    original_language_id UUID REFERENCES languages(id) ON DELETE SET NULL,
    translation_language_id UUID REFERENCES languages(id) ON DELETE SET NULL,
    ddc_number VARCHAR(50),
    lc_classification VARCHAR(50),
    abstract TEXT,
    description TEXT,
    cover_path VARCHAR(1000),
    file_path VARCHAR(1000),                            -- مسار الملف الرقمي الرئيسي (PDF / EPUB)
    license_type VARCHAR(50) DEFAULT 'public_domain',
    copyright_status VARCHAR(50) DEFAULT 'unknown',
    metadata JSONB DEFAULT '{}'::jsonb,
