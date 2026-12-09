> **التحذير المعماري الحاسم ضد تضخم جدول الروابط:**  
> يُحظر قطيعاً استخدام جدول `knowledge_links` لتخزين شروحات المتون المتكررة؛ حيث تُوجّه الشروحات حصراً إلى حقل `commentaries JSONB` بجدول `matn_nodes`، درءاً لانفجار الفهارس وتدهور أداء استعلامات الشبكة المعرفية.

CREATE UNIQUE INDEX uq_knowledge_link_active ON knowledge_links (
    source_type, source_id, source_block_id, 
    target_type, target_id, target_block_id, 
    relation_type
) NULLS NOT DISTINCT 
WHERE deleted_at IS NULL;

CREATE INDEX idx_klinks_source_urn ON knowledge_links(source_urn);
CREATE INDEX idx_klinks_target_urn ON knowledge_links(target_urn);
CREATE INDEX idx_klinks_source ON knowledge_links(source_type, source_id, source_block_id);
CREATE INDEX idx_klinks_target ON knowledge_links(target_type, target_id, target_block_id);
CREATE INDEX idx_klinks_relation ON knowledge_links(relation_type);
```

```php
// مراقب دورة حياة الكيانات والروابط البوليمورفية (EntityLifecycleObserver.php)
namespace App\Observers;

use App\Models\KnowledgeLink;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

class EntityLifecycleObserver
{
    /**
     * معالجة الحذف المتسلسل للروابط وحظر تكوّن الروابط الشبحية (Ghost Links)
     * المسجل رسمياً على: Book, Manuscript, Audio, Video, ContentNode, MatnNode
     */
    public function deleted(Model $entity): void
    {
        $entityClass = $entity->getMorphClass();
        $entityId = $entity->getKey();

        $linksQuery = KnowledgeLink::where(function ($q) use ($entityClass, $entityId) {
            $q->where('source_type', $entityClass)->where('source_id', $entityId);
        })->orWhere(function ($q) use ($entityClass, $entityId) {
            $q->where('target_type', $entityClass)->where('target_id', $entityId);
        });

        if (method_exists($entity, 'isForceDeleting') && $entity->isForceDeleting()) {
            $linksQuery->forceDelete();
        } else {
            $linksQuery->delete();
        }
    }

    public function restored(Model $entity): void
    {
        $entityClass = $entity->getMorphClass();
        $entityId = $entity->getKey();

        $trashedLinks = KnowledgeLink::onlyTrashed()
            ->where(function ($q) use ($entityClass, $entityId) {
                $q->where('source_type', $entityClass)->where('source_id', $entityId);
            })->orWhere(function ($q) use ($entityClass, $entityId) {
                $q->where('target_type', $entityClass)->where('target_id', $entityId);
            })->get();

        foreach ($trashedLinks as $link) {
            $oppositeType = ($link->source_type === $entityClass && $link->source_id === $entityId) 
                ? $link->target_type : $link->source_type;
            $oppositeId = ($link->source_type === $entityClass && $link->source_id === $entityId) 
                ? $link->target_id : $link->source_id;

            $oppositeModel = Relation::getMorphedModel($oppositeType);
            if ($oppositeModel && $oppositeModel::where('id', $oppositeId)->exists()) {
                $link->restore();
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
| 2 | **بعد السطر 295:**<br>خلو قاعدة البيانات من جدول المتون التأسيسية المعتمدة (`matn_nodes`). | حرمان المنظومة من سجل مستقل لمتون الأمة التأسيسية، مما عرقل تفكيك المتن ذرياً لجمل وأبيات وحرم المحرر من حقل مستودع الشروح المقارنة اللحظي (`commentaries JSONB`). | إضافة جدول المتون التأسيسية (`matn_nodes`) المرتبط بالأصل المحقق (`book_id` أو `manuscript_id`)، والحاوي لحقل `commentaries JSONB` للشروح المقارنة والمستوعب للنمطين النثري والمنظوم. | إدراج مبحث تنفيذي جديد برقم (3.3) لتعريف جدول `matn_nodes` وهيكله وقيوده وفهارسه المتخصصة. |
| 3 | **قبل السطر 296:**<br>غياب التأصيل البرمجي لـ "العقد الموحد" (The Unified Node Contract). | عدم التنصيص على الميثاق البرمجي الجامع للعُقد في قاعدة البيانات؛ مما يثير اللبس حول كيفية تعامل محرك الاستوديو والواجهة مع الجداول المتعددة دون انقسام الكود. | تقرير ميثاق **العقد البرمجي الموحد (The Unified Node Contract)** الذي تلتقي عليه حقول `content_nodes` و `matn_nodes` و `quran_ayahs` في بنية البيانات والـ API ومحرر Tiptap. | إدراج مواصفة برمجية ملزمة تبين واجهة العقد الموحد وحقوله الإلزامية كضابط تنفيذي حاكم لكافة العقد. |
| 4 | **السطر 315:**<br>التعليق التوضيحي لحقل `type` في جدول `content_nodes`: `-- sub_book, part, bab, chapter, masalah, folio...`. | إدراج `masalah` (المسألة) ضمن أمثلة أسطر جدول `content_nodes`، وهو ما يناقض قانون عتبة التفكيك الهيكلي الذي قرر أن المسائل تقع تحت العتبة في `content_json` ولا تُخزن كأسطر في DB. | تنقية التعليق التوضيحي للأنواع بحذف `masalah`؛ ليقتصر على العقد فوق العتبة: `-- sub_book, part, bab, chapter, folio, page, segment, scene...`. | تعديل التعليق الملحق بالعمود `type` في السطر 315 بحذف لفظ `masalah` وتأكيد انضباطه بالعتبة. |
| 5 | **الأسطر (321 – 322، 339 – 340):**<br>حصر الأوعية الحاملة للمخطوط في اللوحة (`folio`) فقط. | قصر الأعمدة والقيود الصريحة للمخطوط في `content_nodes` على اللوحة بوجه وظهر (`folio_number`, `folio_side`)، وإغفال النسخ والمخطوطات المرقمة بالصفحة المفردة (`page`). | تعديل حقول الأوعية الحاملة والقيود الصريحة في `content_nodes` لتستوعب الصفحة المفردة (`page`) إما بجعل `folio_side` اختيارياً أو بالنص على استيعاب الترقيم بالصفحة. | تحديث قيود الفحص والتعليق في الأسطر (321 – 322 و 339 – 340) لبيان مرونة الترقيم باللوحة أو الصفحة. |
| 6 | **الأسطر (916 – 940):**<br>جدول شبكة المعرفة (`knowledge_links`) وإغفال سجلات العقد السيادية وخطر التضخم. | 1. قصر `source_type` و `target_type` على الأصول والـ `content_node` دون استيعاب `quran_ayah` و `matn_node`.<br>2. فتح باب استخدام الجدول لربط شروح المتون، مما يهدد بتضخمه إلى 10 ملايين سطر. | 1. توسيع أطراف الرابط لتشمل `quran_ayah` و `matn_node`.<br>2. النص الصريح على حظر استخدام `knowledge_links` لشروح المتون المتكررة، وتكريسه للروابط المتصالبة الكبرى بين الأصول. | تحديث عمودي `source_type` و `target_type` وإلحاق تنبيه تحذيري يمنع تفريغ شروح المتون في جدول الروابط. |
| 7 | **السطر 909:**<br>حصر مراقب دورة الحياة (`EntityLifecycleObserver`) على الأصول الأربعة و `ContentNode`. | إغفال كائن `MatnNode` من رقابة دورة الحياة والحذف الناعم/الاسترجاع في `knowledge_links`، مما يفتح ثغرة تكوّن روابط شبحية (Ghost Links) عند حذف أو تعديل المتون. | تسجيل كائن `MatnNode` صراحةً ضمن النماذج المحكومة بـ `EntityLifecycleObserver` لضمان نزاهة الحذف المشترك للروابط. | إضافة `MatnNode` إلى قائمة النماذج في السطر 909 لضمان تغطية الحذف المتسلسل برمجياً. |
| 8 | **الأسطر (66 – 1070):**<br>بنية الجداول التأسيسية للأصول والعُقد وسجلات المصحف والمتون وشبكة المعرفة. | سقوط أعمدة جوهرية لازمة للفهرسة العالمية (ISBN)، والكوديكولوجيا التراثية (حالة الاكتمال ومجاميع المخطوطات والقيود)، والأداء الشجري الفائق (العمق depth، الورقة is_leaf، بصمة المحتوى hash)، وهوية التحقيق والمحررين، مع نشوء ثغرة قاتلة لتناقض الأنواع (Type Mismatch) في شبكة المعرفة لتعريف المفتاح بـ UUID مقابل معرف الآية Integer. | إدراج كافة الأعمدة مباشرة في صلب أوامر `CREATE TABLE` التأسيسية للجداول دون ترقيع بـ ALTER TABLE:<br>1. **books:** إضافة `isbn`, `file_path`, `author_death_hijri_year`, `volumes_count`, `pages_count`, `canonical_urn`.<br>2. **manuscripts:** إضافة `catalog_number`, `completeness_status`, ثلاثية المجاميع الخطية (`is_composite`, `composite_order`, `composite_parent_id`), `inscriptions`, `canonical_urn`.<br>3. **audios & videos:** إضافة `stream_url`, `external_id`, `video_codec`, `audio_codec`, `bitrate`, `canonical_urn`.<br>4. **quran_ayahs:** إضافة `uuid` بوليمورفي سيادي, `manzil`, `sajdah_type`, `canonical_urn` توليدي.<br>5. **matn_nodes:** إضافة `author_id`, `bayt_number`, `meter`, `rhyme`, `canonical_urn`, `deleted_at`.<br>6. **content_nodes:** إضافة `canonical_urn`, `depth`, `is_leaf`, `word_count`, `char_count`, `reading_time_minutes`, `content_hash`, `transcription_status`, `is_manually_edited`, `last_editor_id`.<br>7. **knowledge_links:** إدراج العنونة الكونية الصريحة (`source_urn`, `target_urn`), `is_bidirectional`, `verified_by`, `verified_at`, واستيعاب المعرفات النصية والـ UUIDs بمرونة لحل تعارض الأنواع.<br>8. **comments:** إضافة `is_internal` وفهرس الردود الشجرية `parent_id`. | تحديث كود الـ DDL التأسيسي في المباحث (3.1 – 3.9) بدمج الأعمدة وفهارسها صراحة في بنية الجداول التأسيسية. |

---


## 🎼 8. الصياغة التنفيذية المقترحة: الاستوديو ومحرك التجزئة الجراحية (الجزء الرابع)
*(الصياغة التنفيذية الشاملة والجاهزة للاستقرار في الدستور المعماري كعصب تشغيلي للمنظومة بدلاً من الأسطر 1127 – 1490)*

---

# 🎼 الجزء الرابع: الاستوديو ومحرك التجزئة الجراحية (Studio Pipeline)

> [!IMPORTANT]
> ### 🧭 الميزان التشغيلي للاستوديو كعصب حي للمنظومة (The Operational Nervous System)
> الاستوديو ليس مجرد واجهة تحرير مكتبية أو عارض نصوص تقليدي، بل هو **غرفة العمليات المركزية المتزامنة والمحرك التشغيلي الحافظ لسلامة الأصول المعرفية (The Living Engine & Orchestrator)**؛ حيث تلتقي فيه ثلاث طبقات سيادية في تناغم لحظي مطلق:
> 1. **طبقة قاعدة البيانات المحصنة (PostgreSQL & Redis):** بصرامتها الهيكلية، وعقدها الموحدة، وأقفالها اللحظية، وجداول سجلاتها المعيارية الحاكمة.
> 2. **طبقة المحرك الجراحي الخلفي (The Pipeline & Aggregation Engine):** المتمثلة في خدمات التجميع الذكي، واجتياز شجرة الـ AST برمجياً، وخطافات الحفظ الذرية، ونمط الصندوق الصادر المتوازي.
> 3. **طبقة الواجهة التفاعلية الفائقة (Tiptap & Multi-View Studio):** التي تُعامل "كل شيء داخل المحرر كنص متدفق بسلاسة"، بينما تضبط تحت السطح أدق التفاصيل المعرفية والزمنية والكوديكولوجية دون شعور المستخدم بأي تعقيد تخزيني.

---

## 4.1 بيئات العمل التفاعلية الحية (`Technologies/Studio`)
يجمع الاستوديو خمس بيئات تشغيلية متكاملة ومتزامنة تخدم الطبيعة التراثية والمعرفية المتعددة للمنصة:

### 1. المحرر التراثي الموحد (`Technologies/Editor`):
* **نواة التحرير:** مبني على محرر Tiptap المعتمد على شجرة كائنات ProseMirror AST.
* **الإضافات السيادية للتراث (`HeritageExtensions`):**
  * عقدة البيت الشعري المنظوم (`heritageBayt`) المقسمة لصدور وأعجاز مع وزن البحر العروضي.
  * عقدة عتبات الفصول والأبواب الهيكلية (`structureMarker`).
  * عقدة التهميش والتحشية الذرية (`inlineFootnote`).
  * علامات أرقام الصفحات ومواضع اللوحات المخطوطة (`pageBreakAnchor`, `folioAnchor`).
* **نمطا العرض:**
  * **وضع العقدة المنفردة (Single-Node Focus Mode):** يركز على تحرير فصل أو ورقة مفردة معزولة لضمان سرعة التحقيق وحصر التغييرات.
  * **وضع القراءة والتعديل المجمع (Aggregated Stream Mode):** يجمع نصوص المصنف كاملة في مسطح قراءة متصل مع الحفاظ على الفواصل الهيكلية برمجياً.

### 2. مشغل الوسائط المتزامن اللحظي (`Technologies/Player`):
* **النافذة العائمة المنسجمة:** مشغل صوتي ومرئي عائم متزامن لحظياً مع مساحة المحرر.
* **دعم الصوتيات والتلاوات (Audio Engine):**
  * عرض مصفوفة القمم الترددية (`waveform_data`) لحركة الصوت.
