## 2.6 جداول التفاعل والتعليق والوسم المستقل

> [!IMPORTANT]
> **حوكمة الجداول البوليمورفية للتفاعل والوسوم (Polymorphic Interactive Integrity):**  
> نظراً لكون جداول `comments` و `categorizables` و `taggables` ترتبط بالأصول والعُقد عبر علاقات متعددة الأشكال (`entity_type`, `entity_id`) تفتقر لقيود الـ FK الصريحة في قاعدة البيانات، يُلزم الدستور بـ:  
> 1. توسيع **`EntityLifecycleObserver`** لحذف كافة التعليقات والتصنيفات والوسوم التابعة للأصل أو العقدة عند حذفها صراحة أو ناعماً.  
> 2. مواءمة المعرفات الذرية (`anchor_id`) في جدول `comments` تلقائياً عبر أحداث `block_lineage` عند انشطار أو دمج الفقرات لضمان عدم ضياع تعليقات وهوامش المحققين المربوطة بالمتن.

### 2.6.1 جدول التعليقات الذرية (`comments`)
يرتبط بالعقدة مع دعم تثبيت التعليق على ذرة بعينها (`anchor_id`) دون تشويه المتن:

```sql
CREATE TABLE comments (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    entity_type VARCHAR(50) NOT NULL, -- 'content_node', 'book', etc.
    entity_id UUID NOT NULL,
    anchor_id VARCHAR(100),           -- المعرف الذري (مثل: 'p-101', 'masalah-2', 'poet-1')
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    parent_id UUID REFERENCES comments(id) ON DELETE CASCADE,
    content TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'approved',
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE INDEX idx_comments_entity ON comments(entity_type, entity_id, anchor_id);
CREATE INDEX idx_comments_user ON comments(user_id);
```

### 2.6.2 جداول التصنيف والوسوم (`categorizables` & `taggables`)

```sql
-- التصنيفات العلمية الهرمية
CREATE TABLE categorizables (
    category_id UUID NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    PRIMARY KEY (category_id, entity_type, entity_id)
);

-- الوسوم الموضوعية
CREATE TABLE taggables (
    tag_id UUID NOT NULL REFERENCES tags(id) ON DELETE CASCADE,
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    PRIMARY KEY (tag_id, entity_type, entity_id)
);
```

---

# 📚 الجزء الثالث: معجم العُقَد التراثية والعلمية الشامل
