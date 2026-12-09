    canonical_urn VARCHAR(255) UNIQUE,                  -- المعرف الكوني الدائم للعقدة (e.g., urn:entity:node:{id})
    
    -- الربط البوليمورفي بالأصل (Book, Manuscript, Audio, Video)
    entity_type VARCHAR(50) NOT NULL CHECK (entity_type IN ('book', 'manuscript', 'audio', 'video')),
    entity_id UUID NOT NULL,
    
    -- الشجرة الهرمية الذاتية (Self-Referencing Adjacency Tree)
    -- قيد المنع الصارم القابل للتأجيل (NO ACTION DEFERRABLE) لحماية الشجرة من الحذف الفجائي مع إتاحة الحذف النهائي بـ Statement واحدة
    parent_id UUID REFERENCES content_nodes(id) ON DELETE NO ACTION DEFERRABLE INITIALLY DEFERRED,
    
    -- المسار الهرمي المتقدم والعمق والورقة المشتقة للأشجار المليارية
    path LTREE,
    depth INTEGER DEFAULT 0,                            -- عمق العقدة في الشجرة (0 للجذر، 1، 2...) لتفادي استدعاء nlevel(path)
    is_leaf BOOLEAN DEFAULT FALSE,                       -- هل العقدة ورقة نهائية خالية من الأبناء لتسريع استعراض شجرة الاستوديو بنسبة 300%
    
    -- هوية العقدة ونوعها وترتيبها (منضبطة بالعتبة ومستبعد منها المسائل)
    type VARCHAR(50) NOT NULL, -- sub_book, part, bab, chapter, folio, page, segment, scene...
    title VARCHAR(500) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    "order" INTEGER DEFAULT 0,
    
    -- الأعمدة الصريحة للخصائص الحرجة (مرونة استيعاب اللوحة والصفحة المفردة للمخطوط والزمن للوسائط)
    folio_number INTEGER,
    folio_side VARCHAR(5),                              -- 'a', 'b', 'recto', 'verso' (اختياري لاستيعاب الترقيم بالصفحة)
    page_number INTEGER,                               -- الترقيم بالصفحة المفردة للمخطوطات الرقمية والممسوحة ضوئياً
    start_ms BIGINT,                                    -- التوقيت الزمني بالمللي ثانية للصوتيات والمرئيات
    end_ms BIGINT,
    
    -- إحصائيات المحتوى وبصمة المراجعة الفورية
    word_count INTEGER DEFAULT 0,                       -- عدد الكلمات الإجمالي في المتن
    char_count INTEGER DEFAULT 0,                       -- إجمالي عدد الحروف
    reading_time_minutes NUMERIC(5, 1) DEFAULT 0,       -- زمن القراءة المقدر بالدقائق
    content_hash CHAR(64),                              -- بصمة المحتوى الحالية SHA-256 للمقارنة السريعة مع المراجعات ومكافحة التكرار
    
    -- المتن والمحتوى التحريري (الثالوث النصي للنسخة النشطة الحالية)
    content_html TEXT,                                  -- للعرض الفوري والقراءة دون معالجة
    plain_text TEXT,                                    -- مفهرس للبحث النصي الشامل
    content_json JSONB,                                 -- شجرة المحرر الذرية (Tiptap / ProseMirror AST)
    
    -- الحاويات الوثائقية وبيانات التحقيق والتحرير
    metadata JSONB DEFAULT '{}'::jsonb,
    transcription_status VARCHAR(30) DEFAULT 'draft' 
        CHECK (transcription_status IN ('draft', 'in_progress', 'transcribed', 'verified', 'published')),
    is_manually_edited BOOLEAN DEFAULT FALSE,           -- هل تم تحرير المحتوى يدوياً في الاستوديو
    last_editor_id UUID REFERENCES users(id) ON DELETE SET NULL, -- هوية آخر محقق قام بالتعديل
