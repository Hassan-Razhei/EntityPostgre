
## 3.1 بنية الأصول الأربعة السيادية (Polymorphic Core Assets)
ترتبط العُقد بالأصول عبر العلاقات البوليمورفية الصلبة (`uuidMorphs`) الموجهة لجداول الأصول الحقيقية في النظام، مع الالتزام التام بالفصل بين المصنف المجرد، والنسخة المادية، والطبعات، والشجرة النصية:

```sql
-- 1. جدول الكتب (المصنف الفكري المجرد - The Work)
CREATE TABLE books (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    title VARCHAR(500) NOT NULL,
    subtitle VARCHAR(500),
    original_title VARCHAR(500),
    slug VARCHAR(255) UNIQUE NOT NULL,
    author VARCHAR(255), -- كاش نصي سريع للعرض (الضبط الاستنادي عبر authorables)
    status VARCHAR(30) DEFAULT 'draft' CHECK (status IN ('draft', 'transcribed', 'verified', 'revised', 'curriculum', 'scholarly', 'published')),
    original_language_id UUID REFERENCES languages(id) ON DELETE SET NULL,
    translation_language_id UUID REFERENCES languages(id) ON DELETE SET NULL,
    ddc_number VARCHAR(50),
    lc_classification VARCHAR(50),
    abstract TEXT,
    description TEXT,
    cover_path VARCHAR(1000),
    license_type VARCHAR(50) DEFAULT 'public_domain',
    copyright_status VARCHAR(50) DEFAULT 'unknown',
    metadata JSONB DEFAULT '{}'::jsonb,
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    reviewed_by UUID REFERENCES users(id) ON DELETE SET NULL,
    reviewed_at TIMESTAMP WITH TIME ZONE,
    is_featured BOOLEAN DEFAULT FALSE,
    views_count INTEGER DEFAULT 0,
    citations_count INTEGER DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_books_status_featured ON books(status, is_featured);
CREATE INDEX idx_books_language_status ON books(original_language_id, status);
CREATE INDEX idx_books_created_at ON books(created_at);
CREATE INDEX idx_books_metadata_gin ON books USING GIN (metadata);

-- 2. جدول المخطوطات (النسخة الخطية المادية والكوديكولوجية - Codicological Asset)
CREATE TABLE manuscripts (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    title VARCHAR(500) NOT NULL,
    original_title VARCHAR(500),
    slug VARCHAR(255) UNIQUE NOT NULL,
    status VARCHAR(30) DEFAULT 'draft' CHECK (status IN ('draft', 'typeset', 'collated', 'edited', 'published')),
    code VARCHAR(50), -- الرمز التحقيقي للنسخة في المقابلة (أ، ظ، ك)
    parts VARCHAR(255),
    book_id UUID REFERENCES books(id) ON DELETE SET NULL,
    base_manuscript_id UUID REFERENCES manuscripts(id) ON DELETE SET NULL,
    is_autograph BOOLEAN DEFAULT FALSE,
    scribe VARCHAR(255), -- كاش نصي سريع (الضبط الاستنادي عبر bookables)
    copy_date VARCHAR(255),
    copy_hijri_year INTEGER,
    copy_gregorian_year INTEGER,
    century INTEGER,
    script_type VARCHAR(100),
    material_type VARCHAR(100),
    folios_count INTEGER,
    pages_count INTEGER DEFAULT 0,
    quires_count INTEGER,
    lines_per_page INTEGER,
    width_cm NUMERIC(5, 2),
    height_cm NUMERIC(5, 2),
    binding_type VARCHAR(100),
    physical_condition VARCHAR(255),
    has_tashkeel BOOLEAN DEFAULT FALSE,
    has_gold_illumination BOOLEAN DEFAULT FALSE,
    has_marginalia BOOLEAN DEFAULT FALSE,
    incipit TEXT,
    explicit TEXT,
    colophon TEXT,
    repository VARCHAR(255),
    shelf_mark VARCHAR(100),
    collection_name VARCHAR(255),
    country VARCHAR(100),
    city VARCHAR(100),
    iiif_manifest_url VARCHAR(1000),
    cover_path VARCHAR(1000),
    file_path VARCHAR(1000),
    images_count INTEGER DEFAULT 0,
    codicological_records JSONB DEFAULT '{}'::jsonb,
    metadata JSONB DEFAULT '{}'::jsonb,
    language_id UUID REFERENCES languages(id) ON DELETE SET NULL,
    description TEXT,
    notes TEXT,
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    collated_by UUID REFERENCES users(id) ON DELETE SET NULL,
    is_verified BOOLEAN DEFAULT FALSE,
    views_count INTEGER DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_manuscripts_repo_shelf ON manuscripts(repository, shelf_mark);
CREATE INDEX idx_manuscripts_century_script ON manuscripts(century, script_type);
CREATE INDEX idx_manuscripts_year_status ON manuscripts(copy_hijri_year, status);
CREATE INDEX idx_manuscripts_book_status ON manuscripts(book_id, status);
CREATE INDEX idx_manuscripts_codicological_gin ON manuscripts USING GIN (codicological_records);
CREATE INDEX idx_manuscripts_metadata_gin ON manuscripts USING GIN (metadata);

-- 3. جدول الصوتيات (الأصل الصوتي - Audio Asset)
CREATE TABLE audios (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    title VARCHAR(500) NOT NULL,
    subtitle VARCHAR(500),
