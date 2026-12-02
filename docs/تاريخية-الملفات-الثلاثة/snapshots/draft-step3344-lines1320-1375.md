            }
        }
    }
}
```

---

## 3.9 جداول التفاعل والتعليق والوسم المستقل
تستند جداول التفاعل إلى العقد البرمجي الموحد، وتتيح للمحققين والباحثين تثبيت التعليقات الذرية على مستوى الفقرة أو البيت أو المسألة عبر معرف الـ `anchor_id`:

```sql
-- 1. جدول التعليقات الذرية المترابطة
CREATE TABLE comments (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    entity_type VARCHAR(50) NOT NULL, -- 'content_node', 'matn_node', 'book', etc.
    entity_id UUID NOT NULL,
    anchor_id VARCHAR(100),           -- المعرف الذري للفقرة أو البيت
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    parent_id UUID REFERENCES comments(id) ON DELETE CASCADE,
    content TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'approved' CHECK (status IN ('pending', 'approved', 'rejected', 'flagged')),
    is_internal BOOLEAN DEFAULT FALSE, -- هل التعليق ملاحظة تحريرية داخلية لفريق التحقيق أم تعليق قرائي عام
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE INDEX idx_comments_entity ON comments(entity_type, entity_id, anchor_id);
CREATE INDEX idx_comments_parent ON comments(parent_id);
CREATE INDEX idx_comments_user ON comments(user_id);

-- 2. جداول التصنيف والوسوم البوليمورفية
CREATE TABLE categorizables (
    category_id UUID NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    PRIMARY KEY (category_id, entity_type, entity_id)
);

CREATE TABLE taggables (
    tag_id UUID NOT NULL REFERENCES tags(id) ON DELETE CASCADE,
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    PRIMARY KEY (tag_id, entity_type, entity_id)
);
```

---

## 📋 7. جدول استدراك الجزء الثالث: المواصفات التنفيذية لقاعدة البيانات (الأسطر 66 – 1070)

| # | الخلل | بيان الخلل | التصحيح | الخطوة العملية |
| :---: | :--- | :--- | :--- | :--- |
| 1 | **بعد السطر 295:**<br>خلو قاعدة البيانات من جداول سجل المصحف الشريف المعياري. | حرمان المنصة من سجل مخصص للمصحف الشريف، مما فرض معاملة نصوصه المعصومة كأجزاء عادية في `content_nodes` دون توثيق أرقام السور والآيات والرسمين العثماني والإملائي. | إضافة جداول سجل المصحف الشريف السيادية: جدول السور (`quran_surahs`: 114 سورة) وجدول الآيات (`quran_ayahs`: 6,236 آية) بالرسمين العثماني التوقيفي والإملائي القياسي وبنيتهما الهندسية المتوافقة مع العقد الموحد. | إدراج مبحث تنفيذي جديد برقم (3.2) لتعريف جداول `quran_surahs` و `quran_ayahs` بفهارسها وقيودها بعد جدول الأصول مباشرة. |
