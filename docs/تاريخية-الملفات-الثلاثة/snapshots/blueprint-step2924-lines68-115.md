## 2.1 بنية الأصول الأربعة السيادية (Polymorphic Core Assets)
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
