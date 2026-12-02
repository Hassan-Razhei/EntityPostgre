    author_id UUID REFERENCES authors(id) ON DELETE SET NULL, -- ناظم أو مؤلف المتن التأسيسي
    
    -- الشجرة الهرمية للمتن (أبواب، فصول، ثم جمل/أبيات)
    parent_id UUID REFERENCES matn_nodes(id) ON DELETE NO ACTION DEFERRABLE INITIALLY DEFERRED,
    path LTREE,
    
    -- هوية العقدة ونمطها التراثي والعروضي
    type VARCHAR(50) NOT NULL,                           -- 'sub_book', 'bab', 'fasl', 'matn_sentence', 'matn_bayt'
    matn_style VARCHAR(20) DEFAULT 'prose' CHECK (matn_style IN ('prose', 'verse')), -- نمط المتن: نثري أم منظوم
    bayt_number INTEGER,                                 -- الترقيم التسلسلي الصريح لبيت المنظومة (1 إلى 1002 في الألفية)
    meter VARCHAR(100),                                  -- بحر النظم (الرجز، الطويل، البسيط، الكامل...)
    rhyme VARCHAR(50),                                   -- حرف الروي والقافية (النونية، اللامية، الرائية...)
    title VARCHAR(500),
    order_index INTEGER DEFAULT 0,
    
    -- النص المعتمد للمتن (متوافق مع العقد البرمجي الموحد)
