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
