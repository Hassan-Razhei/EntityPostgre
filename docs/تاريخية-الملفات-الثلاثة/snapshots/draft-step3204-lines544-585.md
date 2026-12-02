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
    
    -- مستودع الشروحات المقارنة اللحظي (Comparative Commentaries Repository)
    commentaries JSONB DEFAULT '[]'::jsonb,              -- مصفوفة الشروح والحواشي المقترنة بهذه الجملة/البيت
    
    -- البيانات العروضية والتراثية الوصفية
    metadata JSONB DEFAULT '{}'::jsonb,                  -- للبحر، القافية، الروي، رقم البيت في المنظومة، فروق الروايات
    
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE INDEX idx_matn_nodes_entity ON matn_nodes(matn_entity_type, matn_entity_id);
CREATE INDEX idx_matn_nodes_parent_order ON matn_nodes(parent_id, order_index);
CREATE INDEX idx_matn_nodes_path_gist ON matn_nodes USING GIST (path);
CREATE INDEX idx_matn_nodes_type_style ON matn_nodes(type, matn_style);
CREATE INDEX idx_matn_nodes_commentaries_gin ON matn_nodes USING GIN (commentaries);
```
