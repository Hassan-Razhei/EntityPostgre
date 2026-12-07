# بسم الله الرحمن الرحيم

# 🏛️ وثيقة الاستدراك والتصحيح المعماري لدستور قاعدة البيانات
## (Architectural Corrigenda & Topological Amendments)
### منصة الأرشيف الرقمي الموحد — Entity Digital Library

**الإصدار المستهدف:** استدراك وتصحيح الإصدار 3.4 (نحو النسخة الطوبولوجية المحكمة)  
**التاريخ:** 2026-10-17  
**الصفة:** المرجع الاستدراكي الحاكم والملزم لإعادة ضبط وتصحيح طوبولوجيا البيانات وعُقد الأصول في الدستور  

---

> [!IMPORTANT]
> **السلطة الاستدراكية والإلزام الهندسي (Corrective Authority):**  
> تمثل هذه الوثيقة المرجع التصحيحي الحاكم لكافة المسائل الطوبولوجية والتعريفية الواردة في الدستور المعماري.  
> يُلزم كافة المطورين والوكلاء (Agents) بالانصياع التام للحقائق المصححة هنا، واعتبارها ناسخة لما سبقها من افتراضات نظرية متى ما تعارضت معها.

> [!NOTE]
> **الشمولية المعمارية والواقعية الميدانية (Comprehensive Scope & Empirical Grounding):**  
> هذه الاستدراكات والتصحيحات تمثل مراجعة معمارية تصحيحية شاملة تمتد لكافة طبقات المشروع: بدءاً من طوبولوجيا قاعدة البيانات ونمذجة الأصول،  مروراً بالنماذج والخدمات والمراقبين (Models, Observers & Services)، وصولاً إلى ميكانيكا التجميع والتجزئة ومحركات الاستوديو التفاعلية في الواجهة الأمامية (`Studio`, `Editor`, `Manuscripter`, `Player`) وسائر الملفات التي تحتاج إلى تصحيح يرتقي بالمشروع.
> إنها عملية ضبط وإحكام متكاملة تُطهر المنظومة من أي تعقيد نظري مصطنع، وتُعيد مواءمة كافة أجزاء المشروع مع الحقائق التشغيلية والوظيفية الصلبة.

---

## 🏛️ 1. استدراك الهيكلية العامة وترتيب أجزاء الدستور (معتمد)

| # | الخلل | بيان الخلل | التصحيح | الخطوة العملية |
| :---: | :--- | :--- | :--- | :--- |
| 1 | **الأسطر (1071 – 1126):**<br>جُعل معجم العُقد كـ "جزء ثالث" بعد قاعدة البيانات. | تأخير معجم كائنات المجال وعُقد الأصول بعد كود التخزين أحدث فجوة إدراكية بقراءة جداول الـ SQL قبل استيعاب طبيعة العقد ومجالاتها. | `# 📚 الجزء الثاني: معجم العُقَد التراثية والعلمية الشامل` | نقل الكتلة النصية للأسطر (1071 – 1126) لتستقر بعد السطر 65 مباشرة، وتعديل عنوانها الصريح ليصبح "الجزء الثاني". |
| 2 | **الأسطر (66 – 1070):**<br>جُعلت مواصفات قاعدة البيانات كـ "جزء ثانٍ" قبل معجم العُقد. | تقديم تفاصيل قاعدة البيانات وجداول التخزين الفيزيائي قبل بيان معجم العُقد وطبائعها؛ مما فرض تفاصيل التخزين قبل استيعاب المجال. | `# 🗄️ الجزء الثالث: المواصفات التنفيذية لقاعدة البيانات (PostgreSQL)` | تعديل عنوان كتلة الأسطر (66 – 1070) ليصبح صراحة "الجزء الثالث"، لتلي معجم العُقد مباشرة كترجمة فيزيائية له. |

---

## 🧭 2. الصياغة التنفيذية المقترحة: الفلسفة والرؤية التأسيسية (الجزء الأول)
*(الصياغة التنفيذية الشاملة والجاهزة للاستقرار في الدستور المعماري كمرتكز فلسفي للمنظومة بدلاً من الأسطر 22 – 65)*

---

# 🧭 الجزء الأول: الفلسفة والرؤية التأسيسية
### (Core Architectural Philosophy & Foundational Vision)

> [!IMPORTANT]
> ### 🧭 الميزان الفلسفي والتأسيسي للمنظومة (The Foundational Architectural Canon)
> يقوم مشروع **Entity** على حقيقة معرفية وتاريخية حاسمة: **الجمع بين عظمة الفهرسة الهرمية الكبرى (Macro-Hierarchy) والدقة المتناهية على المستوى الذري (Micro-Granularity)**.
> إن تحصين التراث العربي والإسلامي ورقمنته لا يمكن أن يتحقق بالمعالجات السطحية للمكتبات الرقمية التقليدية؛ بل يستوجب هندسة معمارية ثنائية الطبقات تعترف بسيادة نصوص الوحي والمتون التأسيسية، وتخضع لسلطانها سائر الشروح والمخطوطات والمجالس الصوتية والمرئية، في وثيقة متصلة تلتقي غايتها الوجودية عند **"النص"**.

---

## 1.1 المنطلق والدافع المعرفي
تاريخياً، انقسمت منصات النشر والمكتبات الرقمية إلى مسارين قاصرين كلاهما شائه:
1. **مسار الفهرسة العامة الصماء (The Rigid Catalog Path):**  
   يكتفي بهيكلة الكتاب كعناوين عامة وأبواب وفهارس جافة دون النفاذ إلى تفاصيل المتون والفقرات والأسانيد؛ مما يحرم الباحث من التعامل الحي مع دقائق النص التراثي وتفكيك استدلالاته.
2. **مسار المحرر النصي التقليدي المائع (The Monolithic Free-Flow Path):**  
   يعامل المصنف كصفحة نصية طويلة ومائعة، تفقد جلال الفهرسة وتماسك البنية العلمية والتسلسل الشجري للأبواب والفصول، وتجعل الاستعلامات البيانية الميكرو-ثانية مستحيلة عملياً.

**الحل المعماري الحاسم لمشروع Entity:**  
الدمج الحي والتام بين **عظمة الفهرسة الهرمية الكبرى (Macro-Hierarchy)** في شجرة تصفح رشيقة ومحكمة، وبين **الدقة المتناهية على المستوى الذري (Micro-Granularity)** حتى مستوى الفقرة، والسطر، وبيت الشعر، والمقطع الزمني، والحاشية، والاستشهاد القرآني.

---

## 1.2 معمارية الطبقتين المعرفية (Two-Tier Knowledge Architecture)
تنتظم البنية المعرفية للمنصة في طبقتين متكاملتين تضمنان الجمع بين السيادة التراثية والرشاقة البرمجية:

### أ) الطبقة الأولى: السجلات المعيارية الحاكمة (The Canonical Registries Tier):
المصادر التأسيسية السيادية الثابتة التي تدور حولها علوم الأمة وتُعد مراكز الثقل المعرفي الحاكمة:
1. **سجل المصحف الشريف (`quran_ayahs`):**  
   النص التوقيفي المعصوم المرقوم ذرياً (6,236 آية) الجامع بين الرسم العثماني التوقيفي لمجمع الملك فهد والرسم الإملائي القياسي للبحث والاستشهاد.
2. **سجل المتون التأسيسية المعتمدة (`matn_nodes`):**  
   المتون العلمية المحررة والمعتمدة، والمفككة ذرياً إلى جملها ومسائلها وأبياتها الشعرية لتكون مساطر مرجعية موحدة ومستودعاً لحواشي وشروحات الأئمة المقارنة.

> [!IMPORTANT]
> **الأصل الوجودي الحاكم للمتون (The Ontological Axiom):**  
> **"كل متنٍ كتابٌ أو مخطوط، وليس كل كتابٍ أو مخطوطٍ متناً"**.  
> يُسجل المتن أولاً كأصل موثق في جدول الكتب (`books`) أو المخطوطات (`manuscripts`) وله عقد محتواه في `content_nodes` كسائر المصنفات؛ فإذا استقر واعتُمِد كـ "متن مرجعي"، يُفرز ويُسقط في سجل `matn_nodes` بجمله وأبياته لترتبط به الشروح وتُبنى عليه شاشات المقارنة المتزامنة.

### ب) الطبقة الثانية: الأصول الأربعة الشارحة والتطبيقية (The Explanatory Corpus Tier):
الأوعية العلمية الحاملة والمبينة التي تصب جميعها في خدمة وتفسير نصوص الطبقة الأولى وتلتقي في غايتها عند **"النص"**:

| الأصل | الوصف المادي والتراثي | الحامل المعرفي | التقنية المقابلة في المنصة |
| :--- | :--- | :--- | :--- |
| **الكتاب (Book)** | المصنفات والشروح والتحقيقات والحواشي | النص المكتوب | `Reader` & `Editor` |
| **المخطوطة (Manuscript)** | اللوحات المصورة وتفريغها، وهوامش النسخ ومقابلاتها | النص المقابل للوحة | `Manuscripter` (`DetailViewer`) |
| **الصوت (Audio)** | المجالس والأشرطة الصوتية وتفريغها الدقيق | النص المتزامن زمنياً | `Player` (Audio Mode) |
| **الفيديو (Video)** | المشاهد واللقطات المرئية والشرائح وتفريغها | النص المتزامن بصرياً | `Player` (Video Mode) |

---

## 1.3 الثالوث المفاهيمي للعُقدة (The Conceptual Trinity of a Node)
العقدة في مشروع Entity ليست مجرد عنوان مجرد، بل تخزن دائماً مع متنها ونصوصها، وتُفهم من ثلاثة أبعاد متناغمة:
1. **في شجرة الفهرس (Navigation Tree):** هي **"الوحدة" (Tree Item)** التي تظهر في قائمة المحتويات ليتنقل القارئ بين أجزاء الأصل.
2. **في المحرر (Editor Canvas):** هي **"العنوان / العلامة الهيكلية" (Heading / Structure Marker)** التي يقف عندها المحرر، ويندرج تحتها المتن النصي المتدفق.
3. **في قاعدة البيانات (Database):** هي **"السطر" (Row / Record)** الملتزم بـ **العقد البرمجي الموحد (The Unified Node Contract)**، سواء استقر في جدول `content_nodes` العام للأصول التفسيرية، أو في السجلات المعيارية الحاكمة (`matn_nodes`, `quran_ayahs`)؛ مما يضمن تعامل المحرر والاستوديو معها ككائن متجانس وسلس دون انقسام في محرك الواجهة.

---

## 1.4 القانون الذهبي: "عتبة التفكيك الهيكلي (Decomposition Threshold)"
لحماية قاعدة البيانات من التضخم الخبيث للأسطر (حتى لا يتحول كتاب من ملايين الفقرات إلى ملايين السجلات فتنتهي موارد الخادم)، يقوم البناء على ميزان حاسم يفصل بين مستويين:

* **ما فوق العتبة (مستوى الأسطر في قاعدة البيانات `content_nodes`):**  
  تتوقف أسطر قاعدة البيانات عند العُقد الهيكلية المنظومة الكبرى التي يُبنى بها الفهرس وشجرة التصفح:
  * **الكتاب:** (كتاب فرعي `sub-book`، مجلد/جزء `volume/part`، باب `bab`، **فصل `chapter`**).
  * **المخطوط:** شريط مسطح من الأوعية الحاملة (**ورقة/لوحة `folio`** بوجه وظهر، أو **صفحة `page`**) دون تداخل شجري في الأسطر.
  * **الصوتيات والمرئيات:** خط زمني مسطح من الفترات المتزامنة (**مقطع زمني رئيسي/مشهد `segment / scene`**).
* **ما تحت العتبة (مستوى الجيسون `content_json`):**  
  كل ما دون العتبة ينسكب داخل حقل `content_json` التابع لتلك العقدة كشجرة Tiptap AST ذرية؛ فيستوعب: (المباحث، المطالب، المسائل، الفروع، القواعد، الفوائد، الأبيات الشعرية، الآيات، الأحاديث، الحواشي، الأختام الزمنية).

> [!IMPORTANT]
> **استثناء المتون التأسيسية من عتبة التفكيك (The Matn Decomposition Exception):**  
> تُستثنى المتون التأسيسية المستقرة في سجل `matn_nodes` من قاعدة التوقف عند الفصل؛ حيث يُسمح بتفكيك المتن المعياري ذرياً إلى مستوى **(الجملة النثرية / البيت الشعري)** كأسطر فيزيائية مستقلة، لكونه يمثل الأصل الحاكم والمحور الثابت الذي تُربط به وتُقارن عليه شروح الأئمة وحواشيهم في شاشات المقارنة المتزامنة.

### 1.4.1 مصفوفة الأنواع المعتمدة (The Authoritative Node Type Matrix)

المصفوفة التالية هي المرجع الوحيد لأنواع الصفوف المسموحة في `content_nodes`، وهي مطابقة حرفياً لـ `App\Enums\ContentNodeType::allowedFor()`:

| الأصل (`entity_type`) | أنواع الصفوف المسموحة في `content_nodes` | النوع الافتراضي | البنية الفيزيائية |
| :--- | :--- | :--- | :--- |
| `book` | `sub-book`, `volume`, `part`, `bab`, `chapter` | `chapter` | شجرة هرمية (`parent_id`, `path LTREE`) |
| `manuscript` | `folio`, `page` | `page` | شريط مسطح بلا تداخل شجري |
| `audio` | `segment` | `segment` | خط زمني أحادي البعد (`start_ms`, `end_ms`) |
| `video` | `segment`, `scene` | `scene` | خط زمني أحادي البعد (`start_ms`, `end_ms`) |

**مصفوفة أنواع المتون التأسيسية (`matn_nodes`):**

| الجدول | الأنواع المسموحة |
| :--- | :--- |
| `matn_nodes` | `sub-book`, `bab`, `fasl`, `matn_sentence`, `matn_bayt` |

**قاعدة الحصر:** لا يجوز استخدام أي نوع خارج المصفوفتين أعلاه كقيمة للعمود `type` في `content_nodes` أو `matn_nodes`. الأنواع التالية تعيش حصراً داخل `content_json` وتُمثَّل بـ `App\Enums\EditorNodeType`:

`section`, `qism`, `masalah`, `paragraph`, `page_break_anchor`, `quranic_verse`, `hadith`, `athar`, `heritage_poetry`, `scientific_footnote`, `blockquote`, `isnad_chain`, `segment_link`, `cross_entity_link`, `matn`, `sharh`, `hashiyah`, `taqrir`.

> [!NOTE]
> `page` مسموحة كصف في المخطوط فقط. أما في الكتاب فالصفحة ليست رتبة معرفية، وتُعامل كعلامة `page_break_anchor` داخل `content_json`. و`masalah` و`section` و`qism` ليست صفوفاً في أي أصل.

---

## 1.5 عقيدة "قابلية العنونة المطلقة" (Universal Addressability)
أن يمتلك كل جزء في المنصة — بدءاً من الباب والفصل واللوحة والمشهد، ونزولاً إلى **الفقرة المفردة، وبيت الشعر، والحاشية، واللحظة الزمنية، والآية، وجملة المتن** — **هوية رقمية ومعرفاً ثابتاً (Deterministic Anchor ID / Canonical URI)**، يُمكّن الباحث والنظام من:
1. **الإحالة برابط قطعي دائم (Deep Linking & Academic Citation):** إلى أدق تفاصيل المتن دون الاعتماد على أرقام الصفحات الطباعية المتبدلة.
2. **التعليق والتصنيف والوسم المستقل (Independent Anchoring):** دون حشو متن الأصل أو تشويه بنيته التحريرية.
3. **الربط المتصالب الفائق بين الأصول (Cross-Entity Scholarly Linking):** كربط ختم زمني لصوت أو فيديو بفقرة في كتاب أو لوحة في مخطوط أو بيت في متن.

---

## 📋 3. جدول استدراك الجزء الأول: الفلسفة والرؤية التأسيسية (الأسطر 22 – 65)

| # | الخلل | بيان الخلل | التصحيح | الخطوة العملية |
| :---: | :--- | :--- | :--- | :--- |
| 1 | **الأسطر (32 – 41):**<br>المبحث 1.2 [الأصول الأربعة وجامعها المعرفي]. | حصر المنظومة المعرفية في أربعة أصول مسطحة، وتجاهل **معمارية الطبقتين (Two-Tier Architecture)**، مما طمس التمايز السيادي بين "السجلات المعيارية الحاكمة" (المصحف الشريف والمتون) وسائر "الأصول التفسيرية والتطبيقية". | إعادة صياغة المبحث ليؤصل **معمارية الطبقتين**:<br>1. **الطبقة الأولى (السجلات المعيارية الحاكمة):** المصحف الشريف (`quran_ayahs`) والمتون التأسيسية (`matn_nodes`) مع تقرير أصلها الوجودي: («كل متن كتاب أو مخطوط...»).<br>2. **الطبقة الثانية (الأصول التفسيرية الأربعة):** الكتب، المخطوطات، الصوت، والفيديو الدائرة فلكياً حول نصوص الطبقة الأولى. | إعادة صياغة المبحث 1.2 ليرسخ معمارية الطبقتين ويبرز موقع السجلات المعيارية الحاكمة وعلاقتها بالأصول التفسيرية الأربعة. |
| 2 | **السطر 46:**<br>المبحث 1.3 [البعد الثالث للعقدة في قاعدة البيانات]. | حصر البعد الفيزيائي للعقدة كـ "سطر في جدول `content_nodes` الموحد" فقط، مما يوقع تناقضاً مع وجود جداول السجلات المعيارية (`quran_ayahs` و `matn_nodes`)، ويغفل مفهوم **"العقد البرمجي الموحد" (The Unified Node Contract)**. | تصحيح البعد الثالث ليرتكز على **العقد البرمجي الموحد (Unified Node Contract)**: العقدة هي السطر الملتزم بنفس العقد البرمجي الموحد، سواء استقر في جدول `content_nodes` العام أو في السجلات المعيارية الحاكمة؛ لضمان تعامل المحرر والاستوديو معها ككائن متجانس دون انقسام المحرك. | تعديل البند 3 في السطر 46 ليرتكز على مفهوم "العقد البرمجي الموحد" واستيعاب سجلات العقد السيادية. |
| 3 | **السطر 53:**<br>المبحث 1.4 [عتبة التفكيك للمخطوط]. | إدراج الكراسة (`quire`) والسفر ضمن أسطر شجرة المخطوط فوق العتبة في DB، وهو ما يناقض حقيقة طوبولوجيا المخطوط المقرة (أنه شريط مسطح من اللوحات والصفحات، والكراسة بيان وصفي كوديكولوجي ملحق). | تصحيح عتبة المخطوط لتقتصر أسطرها في قاعدة البيانات على: الأوعية الحاملة المسطحة (`folio`: لوحة بوجه وظهر، أو `page`: صفحة مفردة) دون تداخل شجري. | حذف `سفر` و `كراسة` من عتبة المخطوط في السطر 53، وتقييد الأسطر الفيزيائية باللوحات والصفحات فقط. |
| 4 | **الأسطر (48 – 57):**<br>المبحث 1.4 [القانون الذهبي: عتبة التفكيك الهيكلي]. | إطلاق قاعدة حظر تفكيك أسطر قاعدة البيانات لما دون الفصل، دون إيراد **الاستثناء المنهجي للمتون التأسيسية (The Matn Decomposition Exception)**، مما يوهم حظر تجزئة المتن إلى جمله التأسيسية في أسطر DB. | إدراج استثناء صريح للمتون التأسيسية في سجل `matn_nodes` من التوقف عند الفصل؛ حيث يُسمح بتفكيك المتن إلى مستوى (الجملة النثرية / البيت الشعري) كأسطر فيزيائية مستقلة، لتمكين شاشات المقارنة المتزامنة للشروح وربط الحواشي. | إلحاق بند استثناء دستوري صريح في نهاية المبحث 1.4 يقر خصوصية تفكيك المتون التأسيسية ذرياً في سجلها المعياري. |

---

## 📚 4. الصياغة التنفيذية المقترحة: معجم العُقَد التراثية والعلمية الشامل (الجزء الثاني)
*(الصياغة التنفيذية الشاملة والجاهزة للاستقرار في الدستور المعماري كمعجم شامل للعُقد بدلاً من الأسطر 1071 – 1126)*

---

# 📚 الجزء الثاني: معجم العُقَد التراثية والعلمية الشامل
### (Comprehensive Heritage & Scientific Node Taxonomy)

> [!IMPORTANT]
> ### 🧭 الميزان الطوبولوجي الحاكم لمعجم العُقَد (The Master Topological Canon)
> يقوم البناء المعماري لمنظومة العُقد على خمس حقائق تشغيلية قطعية:
> 1. **قاعدة انفراد الكتاب بتداخل رتب التخزين الفيزيائي الشجري:**  
>    **"ليس هناك تداخل في رتب أسطر قاعدة البيانات إلا في رتب الكتاب فقط"**. الكتاب وحده هو الذي تتجسد هرميته المعرفية (كتاب فرعي ⬅️ مجلد ⬅️ جزء ⬅️ باب ⬅️ فصل) فيزيائياً في أسطر جدول `content_nodes` عبر مسارات هرمية (`parent_id`, `path LTREE`).
> 2. **قاعدة التمايز بين الوعاء الحامل والمتن في المخطوط (ثنائية المخطوط):**  
>    - **في أسطر قاعدة البيانات (`content_nodes`):** الأصل المشترك للمخطوط هو شريط مسطح من الأوعية الحاملة فقط: إما **لوحات مزدوجة (`folio`: وجه/ظهر)** أو **صفحات مفردة (`page`)** (صور أو صفحات PDF)، لا تداخل شجري بينها في أسطر الجدول.
>    - **في وثيقة المحتوى (`content_json` / JSONB):** هو المستقر الحقيقي للشجرة الهرمية لمتن المخطوط؛ فالمخطوط يحمل في متنه التحريري نفس عُقد الكتاب تماماً (أبواب، فصول، مسائل...) وتعيش متداخلة داخل المحرر والـ JSONB دون تشويه أسطر قاعدة البيانات.
> 3. **قاعدة الخط الزمني المستمر للوسائط (Media 1D Timeline):**  
>    عقد الصوت والمرئيات مهما تنوعت أسماؤها في الواجهة، فإن حقيقتها وأصلها المشترك كأسطر في قاعدة البيانات أنها **نقاط وفترات زمنية متتالية (`start_ms`, `end_ms`) على خط زمني مستمر أحادي البعد**؛ لا تراتبية شجرية بينها ولا تداخل رتب في التخزين الفيزيائي.
> 4. **عقيدة المحرر: "كل شيء داخل المحرر هو نص":**  
>    التكست هو الجامع المشترك بين كافة العقد داخل مساحة المحرر (`Technologies/Editor Canvas`)؛ سواء كانت العقدة ذرية (كآية، حديث، حاشية) أو غير ذرية (كباب، فصل، مسألة، تفريغ لوحة، مقطع صوتي). والمنظومة تكيف سلوك النص وعرضه تلقائياً بحسب طبيعة العقدة التي يمثلها.
> 5. **قاعدة السجلات المعيارية الحاكمة والعقد البرمجي الموحد (Canonical Registries & Unified Node Contract):**  
>    يُستثنى من حصر العقد في شجرة الكتاب العامة أصلان سياديان يتمتعان بصفة "النصوص المرجعية الحاكمة": سجل المصحف الشريف (`quran_ayahs`)، وسجل المتون المعيارية وشروحاتها (`matn_nodes`). ويلتزم الجميع بـ **العقد البرمجي الموحد (The Unified Node Contract)** لضمان تجانس معالجة الواجهة والـ API.

---

## 2.1 عُقَد الكتاب (Book Taxonomy)

### أ) العُقَد الهيكلية الكبرى (أسطر فيزيائية شجرية في `content_nodes` عبر `LTREE`):
1. **`sub-book` (كتاب فرعي / مصنف جامع):** الكتب والمصنفات المستقلة المندرجة ضمن الجوامع والموسوعات الكبرى (مثل: *كتاب الإيمان*، *كتاب الصلاة* في صحيحي البخاري ومسلم).
2. **`volume` (مجلد) / `part` (جزء حديثي/تراثي) / `sifr` (سفر):** التقسيمات التجليدية والمادية المعتمدة في المطولات التراثية.
3. **`bab` (باب رئيسي):** الجامع للأبواب والفصول العلمية المتجانسة موضوعياً.
4. **`chapter` / `fasl` (فصل معياري):** الوحدة البنائية المعيارية الأساسية في المتن (وهي الحد الأقصى لعتبة التفكيك الهيكلي الشجري).
5. **`section` / `qism` (قسم تنظيمي):** تفريع ترتيبي مرن يستخدمه المصنفون لتنسيق المباحث المتشعبة.
6. **`introduction` (مقدمة المصنف / خطبة الكتاب) / `conclusion` (خاتمة) / `taqriz` (تقريظ):** الأطر النصية والتاريخية المحيطة بالمتن الأصلي.

> [!NOTE]
> **استبعاد `page` من شجرة الكتاب:**  
> الصفحة ليست رتبة معرفية في شجرة مفاهيم الكتاب، بل هي تقسيم مطبعي فيزيائي طارئ ومتبدل بتبدل الطبعات، وتُعامل في الكتاب كعلامة ترقيمية داخلية في النص (`page_break_anchor`) لا كسطر شجري في قاعدة البيانات.

### ب) العُقَد الاستدلالية والتفريعية في المتن (تعيش داخل `content_json` تحت الفصل):
1. **`mabhas` (مبحث موضوعي):** دراسة علمية متخصصة ومستقلة تندرج تحت الفصل.
2. **`matlab` (مطلب تحليلي):** تجزئة استدلالية داخل المبحث لتركيز البحث.
3. **`maqsad` (مقصد كلي):** المحاور الكبرى التي يبتني عليها التصنيف في كتب الأصول والمقاصد.
4. **`masalah` (مسألة علمية / فقهية):** وحدة الحكم العلمي المستقل بذاته ودليله ووجه الاستدلال فيه.
5. **`far` (فرع فقهي / استخراج تفريعي):** التطبيقات الجزئية والتفريعات المخرجة على أصل المسألة.
6. **`asl` (أصل تأصيلي):** تقرير القواعد الكلية والمباني التي ينبني عليها الباب.
7. **`qaidah` (قاعدة / ضابط علمي):** القاعدة الفقهية أو الأصولية التي تنتظم جزئيات وفروعاً متعددة.
8. **`tanbih` (تنبيه احترازي):** استدراك تحذيري من مزالق الفهم أو توضيح احترازي في الحكم.
9. **`faidah` (فائدة استطرادية):** نكتة علمية، لغوية، إسنادية، أو تاريخية يلتقطها المصنف استطراداً.
10. **`ishkal` (إشكال علمي مطروح):** إيراد شبهة أو تناقض ظاهري يستوجب التفكيك والتحرير.
11. **`jawab` (جواب / دفع الإشكال):** التحرير العلمي الدافع للإشكال وحل العقدة الاستدلالية.

---

## 2.2 عُقَد المخطوط الكوديكولوجية (Manuscript Taxonomy)

### أ) العُقَد الفيزيائية الحاملة (أسطر مسطحة في `content_nodes` بلا تداخل رتب):
1. **`folio` (ورقة / لوحة مخطوطة):** السجل الفيزيائي الأساسي الحامل للوحة المزدوجة بوجه وظهر، وتُعنون كوديكولوجياً:
   - **`recto` (وجه 'أ' / 'و'):** الوجه الأيمن للورقة.
   - **`verso` (ظهر 'ب' / 'ظ'):** ظهر الورقة المقابل.
2. **`page` (صفحة مخطوطة مفردة):** السجل الفيزيائي للمخطوطات الرقمية الممسوحة ضوئياً كصفحات PDF مفردة، أو النسخ التراثية التي اعتمد مفهرسوها الترقيم بالصفحة لا باللوحة.

### ب) عناوين المتن التحريرية للمخطوط في الاستوديو (`content_json`):
عند تفريغ المخطوط وتحقيقه داخل الاستوديو (`Technologies/Studio`)، لا يُقيد النص بحدود اللوحة المادية الصماء، بل يستوعب المحرر **نفس عُقد الكتاب الهرمية** (كتب، أبواب، فصول، مسائل...)؛ فتظهر شجرة المتن التحريري حية داخل الـ JSONB ومقترنة باللوحة الفيزيائية المعروضة في عارض المخطوطات (`Manuscripter`).

### ج) معجم القيود الكوديكولوجية المصاحبة (بيانات وصفية ملحقة باللوحات):
1. **`quire` (كراسة / جزء تجليدي):** التركيب المادي لكراسات المخطوط (بيانات وصفية للوحة: رقم الكراسة وموقع الورقة فيها، وليست أباً شجرياً لها في DB).
2. **`line` (مسطرة / سطر المقابلة):** وحدة القراءة والمقابلة الدقيقة بين النسخ التراثية داخل اللوحة.
3. **`turrah` (طُرّة / حاشية النسخة):** التعليقات وهوامش التحشية التراثية المكتوبة بأيدي العلماء والنسّاخ على هوامش اللوحة.
4. **`waqf_record` (قيد الوقف):** صيغة تحبيس المخطوط والموقوف عليهم وشرط الواقف وخاتمه ومكانه.
5. **`ownership_record` (قيد التملك والمطالعة):** توثيق انتقال النسخة بين الملاك والمحققين عبر القرون.
6. **`ijazah_record` (قيد الإجازة والرواية):** توثيق إجازة الشيخ لتلميذه برواية المخطوط وسنده فيه وتاريخ الإجازة.
7. **`samaa_record` (قيد السماع والطبقات):** توثيق مجالس السماع، أسماء السامعين، تاريخ المجلس ومكانه، وإمضاء المسمِع والكاتب.
8. **`muqabalah_record` (قيد المقابلة والبلاغات):** علامات "بلغ قبالاً" أو "بلغ تصحيحاً" المثبتة لمعارضة النسخة على أصلها المعتمد.
9. **`colophon` (الكولوفون / خاتمة النسخ):** نص فراغ الناسخ من خط النسخة متضمناً اسمه، وتاريخ الفراغ بالساعة واليوم، ومكان النسخ، والحمدلة والتصلية والدعاء.

---

## 2.3 عُقَد الصوت والمرئيات (Media Taxonomy)

### أ) الطبيعة الهندسية الحاكمة:
أسطر جدول `content_nodes` في الوسائط مسطحة تماماً؛ كل سطر يمثل **فترة زمنية محددة بـ (`start_ms`, `end_ms`)** متتالية على خط زمني مستمر (1D Timeline) متزامن مع المشغل (`Technologies/Player`).

### ب) الطبقات الدلالية التخصصية (Semantic Visual & Temporal Layers):
1. **`majlis` / `dars` / `lecture` (المجلس العلمي أو الدرس الكامل):** الإطار الزمني العام الحاوي للجلسة العلمية.
2. **`segment` (مقطع زمني دلالي):** وحدة المعنى المستقلة المربوطة بتوقيت بداية ونهاية محكم.
3. **`scene` / `shot` (مشهد مرئي / لقطة بصرية):** التقسيم البصري والتحولات المشهدية في المحاضرات المصورة.
4. **`slide` / `keyframe` (شريحة عرض بصرية):** الشاهد أو اللوحة التوضيحية المتزامنة بصرياً مع صوت المحاضر.
5. **`cue_marker` (علامة توقيتية دقيقة):** نقطة زمنية لحظية (`timestamp_ms`) للقفز المباشر لموضع استشهاد أو تعريف.
6. **`qa_segment` (مقطع سؤال وجواب):** وحدة تفاعلية تفصل سؤال السائل عن جواب الشيخ في مجالس الفتوى والمذاكرة.
7. **`fawaid_clip` (مقطع فائدة مستقطعة):** استقطاع زمني مميز مخصص للنشر والمشاركة المستقلة.

---

## 2.4 عُقَد المحرر النصية الشاملة (Universal Editor Canvas Nodes)
تقوم عقيدة المحرر على أن **"كل شيء داخل مساحة العمل هو نص متكيف"** يتنوع سلوكه وأدواته البرمجية بتنوع العقدة:

### أ) العُقَد النصية الهيكلية (Structural Text Nodes):
النصوص الحاضنة للأبواب والفصول والمسائل، وتفريغات صفحات المخطوط والمجالس الصوتية؛ وتتعامل معها بنية Tiptap ككتل رئيسية قابلة للاحتواء والطي والتحرير المتقدم.

### ب) العُقَد النصية الذرية والتخصصية (Specialized & Atomic Nodes):
1. **`quranic_verse` (الآية القرآنية):** عقدة نصية ذرية معيارية مرتبطة سيادياً بـ **سجل المصحف الشريف (`quran_ayahs`)**؛ تجمع بين **الرسم العثماني التوقيفي** (للعرض والقراءة الأصيلة) و**الرسم الإملائي القياسي** (للبحث والربط والتخريج الآلي السريع)، متضمنةً رقم السورة والآية، واسم السورة، والجزء، والحزب، وتدعم التخريج الآلي لعلوم القرآن وتفاسيره.
2. **`hadith` (الحديث النبوي المسند):** عقدة ذكية تميز بصرياً بين (السند والمتن)، وتحمل بيانات التخريج، والحكم الحديثي، وربط الرواة بمعجم التراجم.
3. **`athar` (الأثر السلفي):** المرويات الموقوفة على الصحابة أو المقطوعة على التابعين.
4. **`heritage_poetry` (الشعر التراثي):** قالب ثنائي الشطرين (الصدر والعجز) مع تمييز البحر العروضي، والقافية، والروي، ونسبة البيت لقائله.
5. **`scientific_footnote` (الحاشية العلمية):** وحدة تعليقية متقدمة تحمل نوع الحاشية (تحقيق لغوي، تخريج حديثي، فروق نسخ، توضيح مشكل) ومرتبطة بمرجعها في المتن.
6. **`blockquote` (الاقتباس التراثي):** كتل النصوص المنقولة مع إبراز عزوها للمصنف الأصلي ورقم الجزء والصفحة.
7. **`isnad_chain` (سلسلة الرواة):** وسم ذكي يحدد أسماء الرجال في الإسناد ويربطهم ببطاقاتهم البيوغرافية في قاعدة البيانات.
8. **`segment_link` (الرابط الزمني التفاعلي):** وسم داخل النص يتيح للقارئ النقر على العبارة ليقفز مشغل الصوت/الفيديو فوراً إلى اللحظة المحددة لسماع نطق الشيخ لها.
9. **`cross_entity_link` (الرابط المتصالب فائق العناوين):** رابط قطعي يربط فقرة في كتاب بلوحة مخطوط مصورة في عارض المخطوطات، أو بفقرة مقابلة في مصنف آخر.

### ج) عُقَد منظومة المتن والشرح والتحشية التفاعلية (Matn & Commentary Dialectic):
1. **`matn` (جملة أو بيت المتن التأسيسي المعتمد):** النص الأصلي الحاكم المركز؛ ويأتي على نمطين:
   - **متن نثري:** وحدته الذرية (الجملة / المسألة التأسيسية).
   - **متن منظوم:** وحدته الذرية (البيت الشعري: صدراً وعجزاً)، متلبساً بقالب `heritage_poetry` ومحكوماً بوزنه وبحره وترتيبه التسلسلي.
   وهو الرابط الدلالي التأسيسي الذي تدور حوله الشروح في شاشات الاستوديو والمقارنة المتزامنة، مع قابلية التصفية للعرض المجرد للحفظ والاستظهار.
2. **`sharh` (نص الشرح والتحليل):** كلام الشارح الباسط لألفاظ المتن، والمبين لوجوه الاستدلال والعلل وفك العبارة، والمرتبط كلياً أو جزئياً بجملة/بيت المتن المعتمد.
3. **`hashiyah` (نص الحاشية التراثية):** التعقيبات التحريرية العميقة التي يلحقها أئمة التحقيق على عبارات الشرح أو طرر المتن.
4. **`taqrir` (تقرير الشيخ / المحاكمة العلمية):** التحريرات الشفوية والمحاكمات العلمية بين آراء الشراح والمحشين المقيدة في هوامش مجالس المذاكرة.

---

## 📋 5. جدول استدراك الجزء الثاني: معجم العُقَد التراثية والعلمية الشامل (الأسطر 1071 – 1126)

| # | الخلل | بيان الخلل | التصحيح | الخطوة العملية |
| :---: | :--- | :--- | :--- | :--- |
| 1 | **قبل السطر 1073:**<br>خلو معجم العُقد من ميزان طوبولوجي تأسيسي. | سرد كائنات العُقد دون تأصيل للقواعد الحاكمة لتخزينها وعلاقتها بالأصول (انفراد الكتاب بالهرمية، ثنائية المخطوط، أفقية الوسائط، عقيدة المحرر)، وقاعدة السجلات المعيارية الحاكمة (`quran_ayahs`, `matn_nodes`) والعقد البرمجي الموحد. | تصدير المعجم بـ `🧭 الميزان الطوبولوجي الحاكم لمعجم العُقَد (The Master Topological Canon)` متضمناً القواعد الخمس القطعية الحاكمة لتمايز الأصول وعقد التخزين والعقد الموحد. | إضافة كتلة الميزان الطوبولوجي التأسيسي بقواعده الخمس بعد عنوان الجزء الثاني مباشرة قبل السطر 1073. |
| 2 | **السطر 1081:**<br>`6. page (صفحة): مطابقة الترقيم الأصلي للمطبوع والمحقق.` | إقحام الصفحة كعقدة هيكلية كبرى وكـ "سطر في `content_nodes`" ضمن شجرة الكتاب، مما يفتت البنية المفاهيمية للكتاب ويخلط بين الشجرة المعرفية والوعاء الطباعي المتبدل. | استبعاد `page` كلياً من أسطر شجرة الكتاب، ومعاملتها كعلامة ترقيمية داخلية في النص (`page_break_anchor`) داخل الـ JSONB دون تمثيلها كسطر في قاعدة البيانات. | حذف البند `6. page` من قائمة العُقد الهيكلية للكتاب، وإلحاق تنبيه منهجي يمنع جعل الصفحة عقداً شجرياً في DB. |
| 3 | **الأسطر (1094 – 1102):**<br>سرد عُقد المخطوط كعناصر كوديكولوجية مختلطة في رتبة واحدة. | الخلط بين الأوعية الحاملة المسطحة (`folio`, `page`)، والبيانات الوصفية الكوديكولوجية (`quire`) التي لا تملك أسطراً، مع حرمان المخطوط من شجرة متنه التحريري الهرمية الحية في الاستوديو. | تفصيل طوبولوجيا المخطوط إلى: (أ) عقد فيزيائية حاملة مسطحة في DB (`folio`: وجه وظهر، `page`)، (ب) عناوين المتن التحريرية الشجرية الحية في المحرر (`content_json`)، (ج) معجم القيود التراثية كبيانات وصفية ملحقة. | إعادة صياغة المبحث 3.2 وفق التقسيم الثلاثي مع تفصيل القيود التراثية التسعة (كقيد الوقف، والسماع، والمقابلة، والكولوفون). |
| 4 | **الأسطر (1105 – 1113):**<br>سرد عُقد الوسائط دون تقييدها بالخط الزمني المستمر. | غياب النص الصريح على الطبيعة الهندسية الحاكمة لعقد الصوت والمرئيات كأسطر مسطحة متتالية على خط زمني أحادي البعد (1D Timeline) بلا تداخل هرمي، وإغفال مقاطع الفوائد المستقطعة. | إقرار الطبيعة الهندسية كشريط زمني مسطح عبر (`start_ms`, `end_ms`)، وإعادة تنظيم العقد إلى طبقات دلالية تشمل: `majlis`, `segment`, `scene`, `slide`, `cue_marker`, `qa_segment`, و `fawaid_clip`. | استبدال أسطر المبحث 3.3 بالصياغة الهندسية التزامنية الجديدة وإضافة مقاطع الفوائد والتفاعل. |
| 5 | **الأسطر (1115 – 1124):**<br>العُقد الذرية المشتركة داخل المحرر (Tiptap AST). | 1. غياب العُقد الهيكلية الحاضنة في المحرر.<br>2. خلو المحرر من منظومة المتن والشرح والتحشية التفاعلية بنمطيهما (النثري والمنظوم).<br>3. تجريد عقدة الآية القرآنية من ارتباطها بسيادة سجل المصحف الشريف (`quran_ayahs`) وحصرها في رسم واحد دون الجمع بين العثماني والإملائي. | إعادة هيكلة عُقد المحرر إلى 3 فئات: (أ) عقد نصية هيكلية، (ب) عقد ذرية وتخصصية تجمع في الآية بين الرسمين العثماني والإملائي وتربطها بسجل `quran_ayahs`، (ج) منظومة عُقد (المتن والشرح والحاشية والتقرير) بشقيها النثري والمنظوم (`matn`, `sharh`, `hashiyah`, `taqrir`). | استبدال المبحث 3.4 بالتقسيم الثلاثي المصحح مع إضافة عُقد الشروح المقارنة والنظم وتوثيق الارتباط بسجل المصحف الشريف بالرسمين. |

---

## 🗄️ 6. الصياغة التنفيذية المقترحة: المواصفات التنفيذية لقاعدة البيانات (الجزء الثالث)
*(الصياغة التنفيذية الشاملة والجاهزة للاستقرار في الدستور المعماري كترجمة فيزيائية لمعجم العُقَد بدلاً من الأسطر 66 – 1070)*

---

# 🗄️ الجزء الثالث: المواصفات التنفيذية لقاعدة البيانات (PostgreSQL)

> [!IMPORTANT]
> ### 🧭 الميزان الهندسي لمواصفات قاعدة البيانات (The Database Architectural Canon)
> تقوم طوبولوجيا قاعدة البيانات على أربعة أركان هندسية حاكمة:
> 1. **الترجمة الفيزيائية لمعمارية الطبقتين (Two-Tier Physical Implementation):**  
>    الفصل الصارم في التخزين بين **السجلات المعيارية الحاكمة** السيادية (`quran_ayahs` لنصوص التنزيل، و `matn_nodes` لمتون الأمة التأسيسية وشروحاتها المقارنة)، وبين **شجرة المحتوى العامة للأصول التفسيرية** (`content_nodes`).
> 2. **سيادة العقد البرمجي الموحد (The Unified Node Contract):**  
>    كافة العُقد بمختلف جداولها تشترك في واجهة بيانات موحدة تضمن تعامل الاستوديو، ومحرر Tiptap، ومحرك التجزئة معها ككائن برمجي متجانس دون ازدواجية في الكود.
> 3. **معادلة الأداء الفائق (Sub-millisecond Performance):**  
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
CREATE INDEX idx_books_author_death_year ON books(author_death_hijri_year);
CREATE INDEX idx_books_canonical_urn ON books(canonical_urn);
CREATE INDEX idx_books_created_at ON books(created_at);
CREATE INDEX idx_books_metadata_gin ON books USING GIN (metadata);

-- 2. جدول المخطوطات (النسخة الخطية المادية والكوديكولوجية - Codicological Asset)
CREATE TABLE manuscripts (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    canonical_urn VARCHAR(255) UNIQUE,                  -- المعرف الكوني الدائم (e.g., urn:entity:manuscript:{slug})
    title VARCHAR(500) NOT NULL,
    original_title VARCHAR(500),
    slug VARCHAR(255) UNIQUE NOT NULL,
    status VARCHAR(30) DEFAULT 'draft' CHECK (status IN ('draft', 'typeset', 'collated', 'edited', 'published')),
    code VARCHAR(50),                                   -- الرمز التحقيقي للنسخة في المقابلة (أ، ظ، ك)
    catalog_number VARCHAR(100),                        -- رقم الفهرس العام بالمكتبة أو الخزانة
    parts VARCHAR(255),
    book_id UUID REFERENCES books(id) ON DELETE SET NULL,
    base_manuscript_id UUID REFERENCES manuscripts(id) ON DELETE SET NULL,
    
    -- ثلاثية حوكمة المجاميع الخطية (Majmu / Composite Manuscripts)
    is_composite BOOLEAN DEFAULT FALSE,                 -- هل النسخة جزء من مجموع يضم رسائل متعددة
    composite_order INTEGER,                           -- ترتيب الرسالة داخل المجموع (1، 2...)
    composite_parent_id UUID REFERENCES manuscripts(id) ON DELETE SET NULL, -- معرّف المخطوط الأم الحاضن للمجموع
    
    is_autograph BOOLEAN DEFAULT FALSE,                 -- نسخة المؤلف (بخط يده)
    completeness_status VARCHAR(50) DEFAULT 'complete' 
        CHECK (completeness_status IN ('complete', 'fragment', 'incomplete_beginning', 'incomplete_end', 'mutilated')),
    scribe VARCHAR(255),                                -- كاش نصي سريع (الضبط الاستنادي عبر bookables)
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
    inscriptions TEXT,                                  -- سجل القيود والتملكات والسماعات والوقفيات النصي السريع FTS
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
CREATE INDEX idx_manuscripts_catalog ON manuscripts(catalog_number);
CREATE INDEX idx_manuscripts_composite ON manuscripts(composite_parent_id, composite_order);
CREATE INDEX idx_manuscripts_century_script ON manuscripts(century, script_type);
CREATE INDEX idx_manuscripts_year_status ON manuscripts(copy_hijri_year, status);
CREATE INDEX idx_manuscripts_book_status ON manuscripts(book_id, status);
CREATE INDEX idx_manuscripts_canonical_urn ON manuscripts(canonical_urn);
CREATE INDEX idx_manuscripts_codicological_gin ON manuscripts USING GIN (codicological_records);
CREATE INDEX idx_manuscripts_metadata_gin ON manuscripts USING GIN (metadata);

-- 3. جدول الصوتيات (الأصل الصوتي - Audio Asset)
CREATE TABLE audios (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    canonical_urn VARCHAR(255) UNIQUE,                  -- المعرف الكوني الدائم (e.g., urn:entity:audio:{slug})
    title VARCHAR(500) NOT NULL,
    subtitle VARCHAR(500),
    slug VARCHAR(255) UNIQUE NOT NULL,
    code VARCHAR(50),
    status VARCHAR(30) DEFAULT 'draft' CHECK (status IN ('draft', 'transcribed', 'verified', 'revised', 'curriculum', 'published')),
    content_type VARCHAR(50) DEFAULT 'lecture',
    speaker VARCHAR(255),
    series_id UUID REFERENCES series(id) ON DELETE SET NULL,
    episode_number INTEGER,
    event_name VARCHAR(255),
    recording_date DATE,
    recording_hijri_year INTEGER,
    recording_location VARCHAR(255),
    recording_city VARCHAR(100),
    recording_country VARCHAR(100),
    duration_ms BIGINT DEFAULT 0,
    file_path VARCHAR(1000),
    cover_path VARCHAR(1000),
    stream_url VARCHAR(1000),                           -- رابط البث التدفقي المباشر HLS/m3u8
    external_id VARCHAR(255),                          -- معرّف المنصات الخارجية أو البودكاست
    file_size_bytes BIGINT DEFAULT 0,
    format VARCHAR(20) DEFAULT 'mp3',
    bitrate INTEGER,
    sample_rate INTEGER,
    channels VARCHAR(20) DEFAULT 'mono',
    file_checksum VARCHAR(64),
    waveform_data JSONB,
    transcription_status VARCHAR(30) DEFAULT 'not_started' CHECK (transcription_status IN ('not_started', 'in_progress', 'reviewed', 'final')),
    transcriber_id UUID REFERENCES users(id) ON DELETE SET NULL,
    transcription_completed_at TIMESTAMP WITH TIME ZONE,
    segments_count INTEGER DEFAULT 0,
    book_id UUID REFERENCES books(id) ON DELETE SET NULL,
    language_id UUID REFERENCES languages(id) ON DELETE SET NULL,
    abstract TEXT,
    description TEXT,
    metadata JSONB DEFAULT '{}'::jsonb,
    license_type VARCHAR(50) DEFAULT 'public_domain',
    copyright_status VARCHAR(50) DEFAULT 'unknown',
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    is_featured BOOLEAN DEFAULT FALSE,
    views_count INTEGER DEFAULT 0,
    plays_count INTEGER DEFAULT 0,
    downloads_count INTEGER DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_audios_series_episode ON audios(series_id, episode_number);
CREATE INDEX idx_audios_content_status ON audios(content_type, status);
CREATE INDEX idx_audios_book_status ON audios(book_id, status);
CREATE INDEX idx_audios_year_status ON audios(recording_hijri_year, status);
CREATE INDEX idx_audios_external_id ON audios(external_id);
CREATE INDEX idx_audios_canonical_urn ON audios(canonical_urn);
CREATE INDEX idx_audios_metadata_gin ON audios USING GIN (metadata);

-- 4. جدول المرئيات (الأصل المرئي - Video Asset)
CREATE TABLE videos (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    canonical_urn VARCHAR(255) UNIQUE,                  -- المعرف الكوني الدائم (e.g., urn:entity:video:{slug})
    title VARCHAR(500) NOT NULL,
    subtitle VARCHAR(500),
    slug VARCHAR(255) UNIQUE NOT NULL,
    code VARCHAR(50),
    status VARCHAR(30) DEFAULT 'draft' CHECK (status IN ('draft', 'transcribed', 'verified', 'revised', 'curriculum', 'published')),
    content_type VARCHAR(50) DEFAULT 'lecture',
    speaker VARCHAR(255),
    series_id UUID REFERENCES series(id) ON DELETE SET NULL,
    season_number INTEGER,
    episode_number INTEGER,
    event_name VARCHAR(255),
    recording_date DATE,
    recording_hijri_year INTEGER,
    recording_location VARCHAR(255),
    recording_city VARCHAR(100),
    recording_country VARCHAR(100),
    duration_ms BIGINT DEFAULT 0,
    resolution VARCHAR(20),
    width_pixels INTEGER,
    height_pixels INTEGER,
    frame_rate NUMERIC(5, 2),
    format VARCHAR(20) DEFAULT 'mp4',
    video_codec VARCHAR(50),                            -- ترميز الفيديو المادي (H.264, HEVC, VP9, AV1)
    audio_codec VARCHAR(50),                            -- ترميز الصوت المدمج (AAC, Opus, MP3)
    bitrate INTEGER,                                    -- معدل البت الإجمالي للملف
    file_size_bytes BIGINT DEFAULT 0,
    file_checksum VARCHAR(64),
    stream_url VARCHAR(1000),
    external_id VARCHAR(255),
    file_path VARCHAR(1000),
    cover_path VARCHAR(1000),
    thumbnail_path VARCHAR(1000),
    scenes_count INTEGER DEFAULT 0,
    slides_count INTEGER DEFAULT 0,
    segments_count INTEGER DEFAULT 0,
    transcription_status VARCHAR(30) DEFAULT 'not_started' CHECK (transcription_status IN ('not_started', 'in_progress', 'reviewed', 'final')),
    transcriber_id UUID REFERENCES users(id) ON DELETE SET NULL,
    transcription_completed_at TIMESTAMP WITH TIME ZONE,
    audio_id UUID REFERENCES audios(id) ON DELETE SET NULL,
    book_id UUID REFERENCES books(id) ON DELETE SET NULL,
    language_id UUID REFERENCES languages(id) ON DELETE SET NULL,
    abstract TEXT,
    description TEXT,
    metadata JSONB DEFAULT '{}'::jsonb,
    license_type VARCHAR(50) DEFAULT 'public_domain',
    copyright_status VARCHAR(50) DEFAULT 'unknown',
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    is_featured BOOLEAN DEFAULT FALSE,
    views_count INTEGER DEFAULT 0,
    plays_count INTEGER DEFAULT 0,
    downloads_count INTEGER DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_videos_series_season_ep ON videos(series_id, season_number, episode_number);
CREATE INDEX idx_videos_content_status ON videos(content_type, status);
CREATE INDEX idx_videos_audio_status ON videos(audio_id, status);
CREATE INDEX idx_videos_book_status ON videos(book_id, status);
CREATE INDEX idx_videos_year_status ON videos(recording_hijri_year, status);
CREATE INDEX idx_videos_external_id ON videos(external_id);
CREATE INDEX idx_videos_canonical_urn ON videos(canonical_urn);
CREATE INDEX idx_videos_metadata_gin ON videos USING GIN (metadata);

-- 5. جدول اللغات المعيارية (ISO Languages Registry)
CREATE TABLE languages (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    code VARCHAR(10) UNIQUE NOT NULL,                   -- كود اللغة المعياري (ar, en, fa, tr, ur, fr, de)
    name_arabic VARCHAR(100) NOT NULL,                  -- 'العربية', 'الإنجليزية'...
    name_native VARCHAR(100) NOT NULL,                  -- 'العربية', 'English', 'فارسی'...
    direction VARCHAR(3) DEFAULT 'rtl' CHECK (direction IN ('rtl', 'ltr')),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE INDEX idx_languages_code ON languages(code);

-- 6. جدول دور النشر وخزائن المخطوطات (Publishers & Repositories)
CREATE TABLE publishers (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    canonical_urn VARCHAR(255) UNIQUE,                  -- e.g., urn:entity:publisher:{slug}
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    country_code VARCHAR(3),                           -- كود الدولة (SA, EG, LB, TR...)
    city VARCHAR(100),                                 -- بيروت، القاهرة، الرياض، إسطنبول
    website_url VARCHAR(500),
    establishment_year INTEGER,
    is_academic BOOLEAN DEFAULT FALSE,                 -- دار نشر أكاديمية / مطبعة جامعية
    logo_path VARCHAR(1000),
    metadata JSONB DEFAULT '{}'::jsonb,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_publishers_slug ON publishers(slug);
CREATE INDEX idx_publishers_country ON publishers(country_code);

-- 7. جدول الخزائن والرفوف المادية (Physical Shelves & Cabinets)
CREATE TABLE shelves (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,                        -- اسم الخزانة أو الرف (الخزانة التيمورية، خزانة المخطوطات الكبرى)
    slug VARCHAR(255) UNIQUE NOT NULL,
    library_name VARCHAR(255),                         -- دار الكتب والوثائق القومية، مكتبة تشستر بيتي...
    hall_name VARCHAR(100),                            -- القاعة
    cabinet_number VARCHAR(50),                        -- رقم الدولاب/الخزانة
    shelf_number VARCHAR(50),                          -- رقم الرف
    description TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE INDEX idx_shelves_slug ON shelves(slug);

-- 8. جدول الطبعات والنسخ الرقمية المحققة (The Manifested Editions & Digital Carriers)
CREATE TABLE versions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    canonical_urn VARCHAR(255) UNIQUE,                  -- e.g., urn:entity:version:{id}
    versionable_type VARCHAR(50) NOT NULL CHECK (versionable_type IN ('book', 'manuscript', 'audio', 'video')),
    versionable_id UUID NOT NULL,
    title VARCHAR(500),                                 -- عنوان الطبعة (طبعة الرسالة ناشرون، طبعة دار الفكر...)
    edition_number INTEGER DEFAULT 1,                   -- رقم الطبعة (الأولى، الثانية...)
    edition_hijri_year INTEGER,                         -- سنة صدور الطبعة بالهجري
    edition_gregorian_year INTEGER,                     -- سنة صدور الطبعة بالميلادي
    is_default BOOLEAN DEFAULT FALSE,                   -- هل هي الطبعة المعتمدة الافتراضية للعرض والتحقيق
    
    -- جهات النشر واللغة والتحقيق
    publisher_id UUID REFERENCES publishers(id) ON DELETE SET NULL,
    language_id UUID REFERENCES languages(id) ON DELETE SET NULL,
    shelf_id UUID REFERENCES shelves(id) ON DELETE SET NULL,
    investigator_name VARCHAR(255),                     -- كاش سريع لاسم المحقق البارز على الغلاف
    
    -- الملفات والمواصفات الفنية
    file_path VARCHAR(1000),
    cover_path VARCHAR(1000),
    format VARCHAR(20) DEFAULT 'pdf',                   -- 'pdf', 'epub', 'mobi', 'audio_pack'
    file_size_bytes BIGINT DEFAULT 0,
    checksum_sha256 CHAR(64),
    isbn VARCHAR(20),
    pages_count INTEGER,
    volumes_count INTEGER DEFAULT 1,
    ocr_status VARCHAR(30) DEFAULT 'none' CHECK (ocr_status IN ('none', 'in_progress', 'completed', 'verified')),
    
    metadata JSONB DEFAULT '{}'::jsonb,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_versions_entity ON versions(versionable_type, versionable_id);
CREATE INDEX idx_versions_publisher ON versions(publisher_id);
CREATE INDEX idx_versions_default ON versions(versionable_id, is_default) WHERE is_default IS TRUE;
CREATE INDEX idx_versions_isbn ON versions(isbn) WHERE isbn IS NOT NULL;
```

---

## 3.2 منظومة الضبط الاستنادي للأعلام والمساهمين (Authority Control, Authors & Contributors)
تضبط هذه المنظومة أنساب المصنفات الفكرية ووثائق التحقيق، وتُميز بين "المؤلف الأصلي للمصنف" وبين "سائر المساهمين" (المحقق، الناسخ، المترجم، المعلق، القارئ) وفق أرقى معايير علم التراجم وفهرسة المخطوطات العالمية:

```sql
-- 1. جدول الأعلام والمؤلفين التراثيين والمعاصرين (The Sovereign Authors Registry)
CREATE TABLE authors (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    canonical_urn VARCHAR(255) UNIQUE,                  -- e.g., urn:entity:author:{slug}
    
    -- البنية الاسمية التراثية الرباعية الحاكمة
    full_name VARCHAR(500) NOT NULL,                    -- الاسم والنسب التام (محمد بن جرير بن يزيد بن كثير الطبري)
    famous_name VARCHAR(255) NOT NULL,                  -- الاسم المشهور (الإمام الطبري)
    kunya VARCHAR(100),                                 -- الكنية (أبو جعفر)
    laqab VARCHAR(100),                                 -- اللقب (إمام المفسرين، شيخ الإسلام)
    nisba VARCHAR(255),                                 -- النسبة والبلد (الآملي، البغدادي، الطبري)
    slug VARCHAR(255) UNIQUE NOT NULL,
    
    -- البيانات التاريخية والجغرافية والمذهبية
    birth_hijri_year INTEGER,
    death_hijri_year INTEGER,
    birth_gregorian_year INTEGER,
    death_gregorian_year INTEGER,
    century_hijri INTEGER,                              -- القرن الهجري (1 إلى 15) للفرز التاريخي المباشر
    madhab VARCHAR(100),                                -- المذهب الفقهي/العقدي (شافعي، حنبلي، حنفي، مجتهد...)
    original_region VARCHAR(255),                       -- الإقليم والموطن (طبرستان، بغداد، دمشق، الأندلس...)
    bio TEXT,
    
    -- الضبط الاستنادي الدولي (Authority Control)
    viaf_id VARCHAR(50),                                -- Virtual International Authority File
    wikidata_id VARCHAR(50),                            -- المعرف العالمي في ويكيداتا
    is_verified BOOLEAN DEFAULT FALSE,
    avatar_path VARCHAR(1000),
    metadata JSONB DEFAULT '{}'::jsonb,
    
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_authors_famous_name ON authors(famous_name);
CREATE INDEX idx_authors_death_hijri ON authors(death_hijri_year);
CREATE INDEX idx_authors_century ON authors(century_hijri);
CREATE INDEX idx_authors_madhab ON authors(madhab);
CREATE INDEX idx_authors_viaf ON authors(viaf_id) WHERE viaf_id IS NOT NULL;
CREATE INDEX idx_authors_canonical_urn ON authors(canonical_urn);

-- 2. جدول المساهمين والمحققين والنساخ (The Contributors & Bookers Registry)
CREATE TABLE bookers (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    canonical_urn VARCHAR(255) UNIQUE,                  -- e.g., urn:entity:contributor:{slug}
    name VARCHAR(255) NOT NULL,
    full_name VARCHAR(500),
    slug VARCHAR(255) UNIQUE NOT NULL,
    type VARCHAR(50) DEFAULT 'person' CHECK (type IN ('person', 'organization', 'committee', 'academy')),
    death_hijri_year INTEGER,                           -- للنساخ وكبار المحققين المتوفين
    country VARCHAR(100),
    bio TEXT,
    metadata JSONB DEFAULT '{}'::jsonb,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_bookers_slug ON bookers(slug);
CREATE INDEX idx_bookers_type ON bookers(type);

-- 3. جسر ربط الأصول بالمؤلفين الأصليين (Authorables Pivot)
CREATE TABLE authorables (
    author_id UUID NOT NULL REFERENCES authors(id) ON DELETE CASCADE,
    authorable_type VARCHAR(50) NOT NULL,
    authorable_id UUID NOT NULL,
    is_primary BOOLEAN DEFAULT TRUE,                   -- هل هو المؤلف الرئيسي في حال تعدد المؤلفين
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    PRIMARY KEY (author_id, authorable_type, authorable_id)
);

CREATE INDEX idx_authorables_entity ON authorables(authorable_type, authorable_id);

-- 4. جسر ربط الأصول بالمحققين والنساخ والمترجمين مع الدور المنضبط (Bookables Pivot with Roles)
CREATE TABLE bookables (
    booker_id UUID NOT NULL REFERENCES bookers(id) ON DELETE CASCADE,
    bookable_type VARCHAR(50) NOT NULL,
    bookable_id UUID NOT NULL,
    role VARCHAR(50) NOT NULL CHECK (role IN ('contributor', 'investigator', 'scribe', 'translator', 'reviser', 'reader', 'commentator', 'preface_writer')),
    order_index INTEGER DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    PRIMARY KEY (booker_id, bookable_type, bookable_id, role)
);

CREATE INDEX idx_bookables_entity ON bookables(bookable_type, bookable_id, role);
```

---

## 3.3 سجل المصحف الشريف المعياري والسيادي (The Canonical Quran Registry)
المصحف الشريف هو الأصل المعصوم السيادي في الطبقة الأولى، وتُعامل آياته كمرجعية رقمية حاكمة مطلقة ترتبط بها سائر تفاسير وعلوم الأمة:

```sql
-- 1. جدول سور القرآن الكريم (114 سورة)
CREATE TABLE quran_surahs (
    id SMALLINT PRIMARY KEY,                             -- 1 إلى 114 (الترقيم التوقيفي للسورة)
    name_arabic VARCHAR(100) NOT NULL,                  -- 'الفاتحة', 'البقرة'...
    name_english VARCHAR(100) NOT NULL,                 -- 'Al-Fatihah', 'Al-Baqarah'...
    revelation_type VARCHAR(20) NOT NULL CHECK (revelation_type IN ('meccan', 'medinan')),
    ayahs_count SMALLINT NOT NULL,                      -- عدد آيات السورة
    order_index SMALLINT NOT NULL UNIQUE                -- الترتيب المصحفي التوقيفي
);

-- 2. جدول آيات القرآن الكريم (6,236 آية مرقومة ذرياً)
CREATE TABLE quran_ayahs (
    id INTEGER PRIMARY KEY,                              -- 1 إلى 6236 (الترقيم التسلسلي العالمي التوقيفي للآية)
    uuid UUID DEFAULT gen_random_uuid() UNIQUE NOT NULL, -- معرف UUID بوليمورفي سيادي للربط المتطابق مع شبكة المعرفة
    canonical_urn VARCHAR(255) GENERATED ALWAYS AS ('urn:entity:quran:ayah:' || surah_id::text || ':' || ayah_number::text) STORED UNIQUE,
    surah_id SMALLINT NOT NULL REFERENCES quran_surahs(id) ON DELETE RESTRICT,
    ayah_number SMALLINT NOT NULL,                       -- رقم الآية داخل السورة
    juz SMALLINT NOT NULL,                               -- 1 إلى 30
    hizb SMALLINT NOT NULL,                              -- 1 إلى 60
    rub SMALLINT NOT NULL,                               -- 1 إلى 240
    page SMALLINT NOT NULL,                              -- 1 إلى 604 (ترقيم مصحف المدينة النبوية)
    manzil SMALLINT CHECK (manzil BETWEEN 1 AND 7),     -- المنازل السبعة لتقسيم الختمة الأسبوعية
    sajdah_type VARCHAR(20) DEFAULT NULL CHECK (sajdah_type IS NULL OR sajdah_type IN ('recommended', 'obligatory')), -- نوع سجدة التلاوة إن وجدت
    
    -- الرسمان المعتمدان (العثماني التوقيفي والإملائي القياسي)
    text_uthmani TEXT NOT NULL,                          -- بالرسم العثماني التوقيفي وضبط المصحف وعلامات الوقف
    text_imlaei TEXT NOT NULL,                           -- بالرسم الإملائي المعاصر لخدمة محركات البحث FTS والمطابقة الفورية
    
    -- وثيقة العقد البرمجي الموحد (Tiptap / ProseMirror AST)
    content_json JSONB NOT NULL,
    metadata JSONB DEFAULT '{}'::jsonb,                  -- أسباب النزول، علامات الوقف، السجدات، الفضائل
    
    CONSTRAINT uq_surah_ayah UNIQUE (surah_id, ayah_number),
    CONSTRAINT chk_juz CHECK (juz BETWEEN 1 AND 30),
    CONSTRAINT chk_hizb CHECK (hizb BETWEEN 1 AND 60),
    CONSTRAINT chk_page CHECK (page BETWEEN 1 AND 604)
);

CREATE INDEX idx_quran_ayahs_uuid ON quran_ayahs(uuid);
CREATE INDEX idx_quran_ayahs_canonical_urn ON quran_ayahs(canonical_urn);
CREATE INDEX idx_quran_ayahs_surah_ayah ON quran_ayahs(surah_id, ayah_number);
CREATE INDEX idx_quran_ayahs_juz_page ON quran_ayahs(juz, page);
CREATE INDEX idx_quran_ayahs_imlaei_trgm ON quran_ayahs USING GIN (text_imlaei gin_trgm_ops);
```

---

## 3.4 سجل المتون التأسيسية المعتمدة ومستودع الشروح المقارنة (`matn_nodes`)
انطلاقاً من الحقيقة الوجودية: **"كل متن كتاب أو مخطوط، وليس كل كتاب أو مخطوط متناً"**؛ يُفرد للمتون سجل معياري مستقل يستوعب التفكيك الذري للمتن بجمله وأبياته، ويحمل في أحشائه مستودع الشروحات المقارنة اللحظي دون تفجير جدول الروابط:

```sql
CREATE TABLE matn_nodes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    canonical_urn VARCHAR(255) UNIQUE,                  -- المعرف الكوني الدائم للمتن أو لبيت المنظومة
    
    -- الارتباط بالأصل المحقق (كتاب أو مخطوط) وبالناظم/المؤلف
    matn_entity_type VARCHAR(50) NOT NULL CHECK (matn_entity_type IN ('book', 'manuscript')),
    matn_entity_id UUID NOT NULL,                        -- يشير للمصنف في books أو manuscripts
    author_id UUID REFERENCES authors(id) ON DELETE SET NULL, -- ناظم أو مؤلف المتن التأسيسي
    
    -- الشجرة الهرمية للمتن (أبواب، فصول، ثم جمل/أبيات)
    parent_id UUID REFERENCES matn_nodes(id) ON DELETE NO ACTION DEFERRABLE INITIALLY DEFERRED,
    path LTREE,
    
    -- هوية العقدة ونمطها التراثي والعروضي
    type VARCHAR(50) NOT NULL,                           -- 'sub-book', 'bab', 'fasl', 'matn_sentence', 'matn_bayt'
    matn_style VARCHAR(20) DEFAULT 'prose' CHECK (matn_style IN ('prose', 'verse')), -- نمط المتن: نثري أم منظوم
    bayt_number INTEGER,                                 -- الترقيم التسلسلي الصريح لبيت المنظومة (1 إلى 1002 في الألفية)
    meter VARCHAR(100),                                  -- بحر النظم (الرجز، الطويل، البسيط، الكامل...)
    rhyme VARCHAR(50),                                   -- حرف الروي والقافية (النونية، اللامية، الرائية...)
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
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_matn_nodes_entity ON matn_nodes(matn_entity_type, matn_entity_id);
CREATE INDEX idx_matn_nodes_author ON matn_nodes(author_id);
CREATE INDEX idx_matn_nodes_bayt ON matn_nodes(bayt_number);
CREATE INDEX idx_matn_nodes_parent_order ON matn_nodes(parent_id, order_index);
CREATE INDEX idx_matn_nodes_path_gist ON matn_nodes USING GIST (path);
CREATE INDEX idx_matn_nodes_type_style ON matn_nodes(type, matn_style);
CREATE INDEX idx_matn_nodes_canonical_urn ON matn_nodes(canonical_urn);
CREATE INDEX idx_matn_nodes_commentaries_gin ON matn_nodes USING GIN (commentaries);
```

-- تثبيت (البنود المعلقة): الارتباط بوليمورفي matn_entity_type/id حصراً ولا عمود book_id ("كل متن كتاب
-- أو مخطوط")؛ والشروح في commentaries JSONB حصراً (ADR-016) ويُحظر الدمج النصي عبر DB::raw (معاملات مربوطة).

---

## 3.5 ميثاق العقد البرمجي الموحد للعُقد (The Unified Node Contract Specification)
لضمان تعامل محرك الاستوديو والواجهة الأمامية (`Tiptap`, `Vue.js`) مع كافة أشكال العُقد دون ازدواجية برمجية أو تشعيب في الكود، تلتزم كائنات `ContentNode`, `MatnNode`, و `QuranAyah` بتقديم العقد البرمجي الموحد التالي:

```typescript
export interface UnifiedNodeContract {
  id: string;                     // المعرف الفريد (UUID أو معرف الآية الموحد 1-6236)
  origin_table: 'content_nodes' | 'matn_nodes' | 'quran_ayahs';
  entity_type: 'book' | 'manuscript' | 'audio' | 'video' | 'quran';
  entity_id: string;              // معرف الأصل الحامل
  node_type: string;              // 'part' | 'bab' | 'chapter' | 'folio' | 'page' | 'segment' | 'matn_sentence' | 'matn_bayt' | 'quranic_verse'
  parent_id: string | null;
  path: string | null;            // مسار LTREE المترابط
  title: string | null;
  content_json: Record<string, any>; // وثيقة Tiptap AST المتجانسة
  plain_text: string;
  metadata: Record<string, any>;
  order_index: number;
}
```

---

## 3.6 جدول العُقد الموحد والسيادي (`content_nodes`)
هو الجدول المركزي الذي يستوعب شجرة كافة الأصول التفسيرية (كتب، مخطوطات، صوتيات، مرئيات)، مدمجاً به الأعمدة الصريحة للخصائص الحرجة مع الانضباط الصارم بقانون عتبة التفكيك الهيكلي:

```sql
CREATE TABLE content_nodes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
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
    type VARCHAR(50) NOT NULL, -- sub-book, part, bab, chapter, folio, page, segment, scene... (منضبط بـ ContentNodeType ومستبعد منه المسائل)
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
    
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE,
    
    -- قيود التحقق الصارمة على مستوى قاعدة البيانات (CHECK Constraints)
    CONSTRAINT chk_folio_number CHECK (folio_number IS NULL OR folio_number > 0),
    CONSTRAINT chk_page_number CHECK (page_number IS NULL OR page_number > 0),
    CONSTRAINT chk_folio_side CHECK (folio_side IS NULL OR folio_side IN ('a', 'b', 'recto', 'verso')),
    CONSTRAINT chk_time_range CHECK (start_ms IS NULL OR end_ms IS NULL OR start_ms <= end_ms)
);

CREATE INDEX idx_content_nodes_entity ON content_nodes(entity_type, entity_id);
CREATE INDEX idx_content_nodes_parent ON content_nodes(parent_id, "order");
CREATE INDEX idx_content_nodes_path_gist ON content_nodes USING GIST (path);
CREATE INDEX idx_content_nodes_depth ON content_nodes(depth);
CREATE INDEX idx_content_nodes_hash ON content_nodes(content_hash);
CREATE INDEX idx_content_nodes_canonical_urn ON content_nodes(canonical_urn);
CREATE INDEX idx_content_nodes_type ON content_nodes(entity_type, type);
CREATE INDEX idx_content_nodes_time ON content_nodes(entity_id, start_ms) WHERE start_ms IS NOT NULL;
CREATE INDEX idx_content_nodes_folio ON content_nodes(entity_id, folio_number, folio_side) WHERE folio_number IS NOT NULL;
CREATE INDEX idx_content_nodes_json_gin ON content_nodes USING GIN (content_json);
CREATE INDEX idx_content_nodes_metadata_gin ON content_nodes USING GIN (metadata);

-- ====================================================================
-- جدول أقفال الاستوديو السريع والمحمي من انتفاخ MVCC (Ephemeral Studio Locks)
-- ====================================================================
CREATE UNLOGGED TABLE studio_locks (
    node_id UUID PRIMARY KEY,
    user_id UUID NOT NULL, -- بدون FK صريح لامتناع قيود المفاتيح الأجنبية على جداول UNLOGGED في نواة PostgreSQL
    lock_token VARCHAR(100) NOT NULL,
    locked_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    expires_at TIMESTAMP WITH TIME ZONE NOT NULL
);

CREATE INDEX idx_studio_locks_expires ON studio_locks(expires_at);

-- تثبيت (البنود المعلقة): لا عمود node_type عمداً (ADR-013)؛ فجداول UNLOGGED تحظر FKs أصلاً، والتمييز
-- بين عقد المحتوى والمتون في طبقة الخدمة بمفاتيح ذات نطاق (content_node:{id}:lock مقابل matn_node:{id}:lock).

-- دالة تنظيف الأقفال المنتهية واليتيمة دورياً لجدول studio_locks
CREATE OR REPLACE FUNCTION cleanup_orphaned_locks()
RETURNS INTEGER AS $$
DECLARE
    v_deleted_count INTEGER;
BEGIN
    DELETE FROM studio_locks
    WHERE expires_at < NOW()
       OR NOT EXISTS (SELECT 1 FROM users WHERE id = studio_locks.user_id);
    GET DIAGNOSTICS v_deleted_count = ROW_COUNT;
    RETURN v_deleted_count;
END;
$$ LANGUAGE plpgsql;

-- ====================================================================
-- جدول الصندوق الصادر لعمليات الشجرة الضخمة (Transactional Outbox for Large Trees)
-- ====================================================================
CREATE TABLE pending_tree_operations (
    id BIGSERIAL PRIMARY KEY,
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    root_path LTREE NOT NULL,
    operation VARCHAR(30) NOT NULL CHECK (operation IN ('soft_delete', 'restore', 'hard_delete')),
    deleted_at TIMESTAMP WITH TIME ZONE,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'processing', 'completed', 'failed')),
    attempts INT NOT NULL DEFAULT 0,
    last_error TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    processed_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_pending_tree_ops ON pending_tree_operations(status, created_at) 
WHERE status = 'pending';

-- معالج الصندوق الصادر بدفعات CTE محمية بـ FOR UPDATE SKIP LOCKED (ADR-014)
CREATE OR REPLACE FUNCTION fn_process_pending_tree_operations_batch(p_limit INTEGER DEFAULT 10)
RETURNS INTEGER AS $$
DECLARE
    v_op RECORD;
    v_affected INTEGER;
    v_processed INTEGER := 0;
BEGIN
    FOR v_op IN
        SELECT id, entity_type, entity_id, root_path, operation, deleted_at
        FROM pending_tree_operations
        WHERE status = 'pending'
        ORDER BY created_at ASC
        LIMIT p_limit
        FOR UPDATE SKIP LOCKED
    LOOP
        UPDATE pending_tree_operations SET status = 'processing' WHERE id = v_op.id;
        BEGIN
            IF v_op.operation IN ('soft_delete', 'restore') THEN
                WITH batch AS (
                    SELECT id FROM content_nodes
                    WHERE entity_type = v_op.entity_type
                      AND entity_id = v_op.entity_id
                      AND path <@ v_op.root_path
                      AND deleted_at IS DISTINCT FROM
                          (CASE WHEN v_op.operation = 'soft_delete' THEN NULL ELSE v_op.deleted_at END)
                    LIMIT 5000
                    FOR UPDATE SKIP LOCKED
                )
                UPDATE content_nodes
                SET deleted_at = CASE WHEN v_op.operation = 'soft_delete' THEN v_op.deleted_at ELSE NULL END
                WHERE id IN (SELECT id FROM batch);
                GET DIAGNOSTICS v_affected = ROW_COUNT;
            ELSIF v_op.operation = 'hard_delete' THEN
                v_affected := 0;
            ELSE
                v_affected := 0;
            END IF;
            UPDATE pending_tree_operations
            SET status = 'completed', processed_at = NOW() WHERE id = v_op.id;
            v_processed := v_processed + 1;
        EXCEPTION WHEN OTHERS THEN
            UPDATE pending_tree_operations
            SET status = 'failed', last_error = SQLERRM WHERE id = v_op.id;
        END;
    END LOOP;
    RETURN v_processed;
END;
$$ LANGUAGE plpgsql;

-- ====================================================================
-- دالة اشتقاق مفاتيح الأقفال الاستشارية 64-بت (ADR-013: hashtextextended حصراً وتنسخ صيغة md5 السابقة)
-- ====================================================================
CREATE OR REPLACE FUNCTION fn_generate_entity_lock_key(p_namespace text, p_entity_id uuid)
RETURNS bigint AS $$
BEGIN
    RETURN pg_catalog.hashtextextended(p_namespace || ':' || p_entity_id::text, 0::bigint);
END;
$$ LANGUAGE plpgsql IMMUTABLE PARALLEL SAFE;

-- ====================================================================
-- دالة التطبيع اللغوي العربي الصارمة (IMMUTABLE Text Normalization)
-- ====================================================================
CREATE OR REPLACE FUNCTION normalize_arabic_text(input_text TEXT) RETURNS TEXT AS $$
SELECT regexp_replace(
         regexp_replace(
           regexp_replace(COALESCE($1, ''), '[ًٌٍَُِّْـ]', '', 'g'), -- تجريد التشكيل والتطويل
           '[إأآا]', 'ا', 'g'),                                      -- توحيد الألفات
         '[ىي]', 'ي', 'g');                                          -- توحيد الياء والألف المقصورة
$$ LANGUAGE SQL IMMUTABLE PARALLEL SAFE;

-- ====================================================================
-- دالة النقل الذري للعقد وتحديث الشجرة التابعة بالكامل (Subtree Path Migration)
-- ====================================================================
CREATE OR REPLACE FUNCTION move_content_node(
    p_node_id UUID, 
    p_new_parent_id UUID,
    p_new_order INTEGER DEFAULT NULL
) 
RETURNS VOID AS $$
DECLARE
    v_entity_id UUID;
    v_new_parent_entity_id UUID;
    v_old_path LTREE;
    v_new_parent_path LTREE;
    v_new_path LTREE;
    v_lock_key BIGINT;
    v_final_order INTEGER;
BEGIN
    SELECT entity_id, path INTO v_entity_id, v_old_path 
    FROM content_nodes 
    WHERE id = p_node_id 
    FOR UPDATE;
    
    IF NOT FOUND THEN
        RAISE EXCEPTION 'العقدة المراد نقلها غير موجودة: %', p_node_id USING ERRCODE = 'P0002';
    END IF;

    -- قفل الأصل لمنع تضارب تعديل المسارات المتزامن
    v_lock_key := fn_generate_entity_lock_key('content_node_tree', v_entity_id);
    PERFORM pg_advisory_xact_lock(v_lock_key);

    IF p_new_parent_id IS NOT NULL THEN
        SELECT entity_id, path INTO v_new_parent_entity_id, v_new_parent_path 
        FROM content_nodes 
        WHERE id = p_new_parent_id;
        
        IF NOT FOUND THEN
            RAISE EXCEPTION 'العقدة الأب المحددة غير موجودة: %', p_new_parent_id USING ERRCODE = 'P0002';
        END IF;

        IF v_entity_id <> v_new_parent_entity_id THEN
            RAISE EXCEPTION 'لا يمكن نقل العقدة إلى أصل مختلف' USING ERRCODE = 'check_violation';
        END IF;

        IF v_old_path IS NOT NULL AND v_new_parent_path <@ v_old_path THEN
            RAISE EXCEPTION 'لا يمكن نقل العقدة لتكون ابناً لأحد فروعها التابعة (دورة مفرغة)' USING ERRCODE = 'check_violation';
        END IF;

        v_new_path := v_new_parent_path || replace(p_node_id::text, '-', '_')::ltree;
    ELSE
        v_new_path := replace(p_node_id::text, '-', '_')::ltree;
    END IF;

    IF p_new_order IS NULL THEN
        SELECT COALESCE(MAX("order"), -1) + 1 INTO v_final_order 
        FROM content_nodes 
        WHERE entity_id = v_entity_id 
          AND ( (p_new_parent_id IS NULL AND parent_id IS NULL) OR parent_id = p_new_parent_id );
    ELSE
        v_final_order := p_new_order;
    END IF;

    -- تحديث العقدة المنقولة
    UPDATE content_nodes 
    SET parent_id = p_new_parent_id,
        path = v_new_path,
        "order" = v_final_order,
        updated_at = NOW()
    WHERE id = p_node_id;

    -- تحديث مسارات كافة الفروع التابعة ذرياً
    IF v_old_path IS NOT NULL THEN
        UPDATE content_nodes 
        SET path = v_new_path || subpath(path, nlevel(v_old_path)),
            updated_at = NOW()
        WHERE entity_id = v_entity_id 
          AND path <@ v_old_path 
          AND id <> p_node_id;
    END IF;
END;
$$ LANGUAGE plpgsql;

-- دالة وتريجر مزامنة الحذف الناعم للشجرة (Synchronous Soft-Delete Trigger)
CREATE OR REPLACE FUNCTION fn_sync_content_node_soft_delete()
RETURNS TRIGGER AS $$
DECLARE
    v_descendants_count INT;
BEGIN
    IF (OLD.deleted_at IS NULL AND NEW.deleted_at IS NOT NULL) THEN
        IF NEW.path IS NOT NULL THEN
            SELECT COUNT(*) INTO v_descendants_count
            FROM content_nodes
            WHERE entity_id = NEW.entity_id
              AND path <@ NEW.path
              AND id <> NEW.id
              AND deleted_at IS NULL;

            IF v_descendants_count <= 500 THEN
                UPDATE content_nodes
                SET deleted_at = NEW.deleted_at
                WHERE entity_id = NEW.entity_id
                  AND path <@ NEW.path
                  AND id <> NEW.id
                  AND deleted_at IS NULL;
            ELSE
                INSERT INTO pending_tree_operations (
                    entity_type, entity_id, root_path, operation, deleted_at, status
                ) VALUES (
                    NEW.entity_type, NEW.entity_id, NEW.path, 'soft_delete', NEW.deleted_at, 'pending'
                );
            END IF;
        END IF;
    ELSIF (OLD.deleted_at IS NOT NULL AND NEW.deleted_at IS NULL) THEN
        IF NEW.path IS NOT NULL THEN
            SELECT COUNT(*) INTO v_descendants_count
            FROM content_nodes
            WHERE entity_id = NEW.entity_id
              AND path <@ NEW.path
              AND id <> NEW.id
              AND deleted_at = OLD.deleted_at;

            IF v_descendants_count <= 500 THEN
                UPDATE content_nodes
                SET deleted_at = NULL
                WHERE entity_id = NEW.entity_id
                  AND path <@ NEW.path
                  AND id <> NEW.id
                  AND deleted_at = OLD.deleted_at;
            ELSE
                INSERT INTO pending_tree_operations (
                    entity_type, entity_id, root_path, operation, deleted_at, status
                ) VALUES (
                    NEW.entity_type, NEW.entity_id, NEW.path, 'restore', OLD.deleted_at, 'pending'
                );
            END IF;
        END IF;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_sync_content_node_soft_delete
AFTER UPDATE OF deleted_at ON content_nodes
FOR EACH ROW
WHEN (OLD.deleted_at IS DISTINCT FROM NEW.deleted_at)
EXECUTE FUNCTION fn_sync_content_node_soft_delete();
```

---

## 3.7 جداول العنونة الثابتة وإعادة التوجيه (Persistent Identifiers & Redirects)
لحماية الروابط الدائمة (Permalinks) من الكسر وضمان استقرار المراجع الأكاديمية عند نقل العقد أو تعديل الـ Slugs:

```sql
CREATE TABLE node_redirects (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    scheme VARCHAR(50) NOT NULL DEFAULT 'slug', -- 'slug' أو 'urn' أو 'doi' (ADR-014: المفتاح الرباعي)
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    old_identifier VARCHAR(255) NOT NULL, -- كان old_slug؛ الرباعي يمنع تصادم المعرف بين المخططات
    node_id UUID NOT NULL REFERENCES content_nodes(id) ON DELETE CASCADE,
    http_status SMALLINT DEFAULT 301 CHECK (http_status IN (301, 302, 308)),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE UNIQUE INDEX uq_node_redirects_identifier ON node_redirects(scheme, entity_type, entity_id, old_identifier);
CREATE INDEX idx_node_redirects_target ON node_redirects(node_id);
```

---

## 3.8 جدول سجل المراجعات والإصدارات التاريخية (`node_revisions`)
يحتفظ جدول `content_nodes` و `matn_nodes` **فقط بالنسخة الحية النشطة حالياً**، بينما تُعزل كافة النسخ والتعديلات التاريخية السابقة في هذا الجدول الأرشيفي المتخصص لمكافحة انتفاخ قاعدة البيانات (Table Bloat):

```sql
CREATE TABLE node_revisions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    node_type VARCHAR(50) NOT NULL DEFAULT 'content_node', -- 'content_node' أو 'matn_node'
    node_id UUID NOT NULL,
    version_number INTEGER NOT NULL,
    content_hash CHAR(64) NOT NULL,    -- تجزئة SHA-256 لمنع تكرار النسخ المتطابقة
    
    -- لقطة كاملة للنص ومحتوى المحرر في هذه النسخة
    title VARCHAR(500) NOT NULL,
    content_html TEXT,
    content_json JSONB,
    plain_text TEXT,
    
    -- إحصائيات المراجعة ومؤشرات التحقيق
    word_count INTEGER DEFAULT 0,      -- عدد كلمات النسخة لحساب مؤشرات الفارق (Diff Metrics)
    char_count INTEGER DEFAULT 0,      -- عدد الحروف
    change_summary TEXT,               -- بيان ملخص للتغييرات التحريرية المجراة
    
    -- بيانات التعديل والتدقيق
    reason VARCHAR(255),               -- سبب التعديل (تصحيح سقط، تحقيق لفظ، مقابلة)
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    
    CONSTRAINT uq_node_version UNIQUE(node_id, version_number)
);

CREATE INDEX idx_revisions_node ON node_revisions(node_id, version_number DESC);
CREATE INDEX idx_revisions_author ON node_revisions(created_by);
CREATE INDEX idx_revisions_hash ON node_revisions(node_id, content_hash);

-- محفز الترقيم الذري التلقائي للمراجعات لحماية uq_node_version من سباق الحفظ المتزامن
CREATE OR REPLACE FUNCTION trg_assign_node_revision_version()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.version_number IS NULL OR NEW.version_number <= 0 THEN
        SELECT COALESCE(MAX(version_number), 0) + 1 INTO NEW.version_number
        FROM node_revisions 
        WHERE node_id = NEW.node_id;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_auto_version_node_revisions
BEFORE INSERT ON node_revisions
FOR EACH ROW
EXECUTE FUNCTION trg_assign_node_revision_version();
```

---

## 3.9 جدول شبكة المعرفة والربط المتصالب الموحد (`knowledge_links`)
يمثل جدولاً بيانياً موحداً فائق القوة يربط بين الأصول والعُقد وسجلات المصحف والمتون في شبكة معرفية متكاملة (Knowledge Graph)، مدعوماً بالعنونة الكونية القياسية لحل أي تعارض في الأنواع الفيزيائية للمفاتيح:

```sql
CREATE TABLE knowledge_links (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    
    -- العنونة الكونية الصريحة (Universal URN Addressing)
    source_urn VARCHAR(255) NOT NULL,   -- e.g., "urn:entity:book:sahih-bukhari", "urn:entity:quran:ayah:2:255"
    target_urn VARCHAR(255) NOT NULL,   -- e.g., "urn:entity:matn:alfiyyah:node:10"
    
    -- الطرف المصدر (مرونة استيعاب UUIDs والأرقام التسلسلية)
    source_type VARCHAR(50) NOT NULL CHECK (source_type IN ('book', 'manuscript', 'audio', 'video', 'content_node', 'quran_ayah', 'matn_node')),
    source_id VARCHAR(100) NOT NULL,
    source_anchor_id VARCHAR(100),    -- المعرف الذري للكتلة
    
    -- الطرف الهدف (مرونة استيعاب UUIDs والأرقام التسلسلية)
    target_type VARCHAR(50) NOT NULL CHECK (target_type IN ('book', 'manuscript', 'audio', 'video', 'content_node', 'quran_ayah', 'matn_node')),
    target_id VARCHAR(100) NOT NULL,
    target_anchor_id VARCHAR(100),    -- المعرف الذري للكتلة
    
    -- الطبيعة العلمية والدلالية للرابط
    relation_type VARCHAR(50) NOT NULL, -- cites, explains, parallels, transcribes, refutes, tafsir...
    is_bidirectional BOOLEAN DEFAULT FALSE, -- هل الرابط متماثل ثنائي الاتجاه (معارضة، نظير، موازاة)
    
    -- التوثيق والموثوقية والاعتماد العلمي
    weight NUMERIC(3, 2) DEFAULT 1.00,
    confidence NUMERIC(3, 2) DEFAULT 1.00,
    metadata JSONB DEFAULT '{}'::jsonb,  -- يحمل: timestamp_display, folio_label, notes...
    
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    verified_by UUID REFERENCES users(id) ON DELETE SET NULL, -- المحقق المعتمد لصحة الرابط
    verified_at TIMESTAMP WITH TIME ZONE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

> [!WARNING]
> **التحذير المعماري الحاسم ضد تضخم جدول الروابط:**  
> يُحظر قطيعاً استخدام جدول `knowledge_links` لتخزين شروحات المتون المتكررة؛ حيث تُوجّه الشروحات حصراً إلى حقل `commentaries JSONB` بجدول `matn_nodes`، درءاً لانفجار الفهارس وتدهور أداء استعلامات الشبكة المعرفية.

CREATE UNIQUE INDEX uq_knowledge_link_active ON knowledge_links (
    source_type, source_id, source_anchor_id, 
    target_type, target_id, target_anchor_id, 
    relation_type
) NULLS NOT DISTINCT 
WHERE deleted_at IS NULL;

CREATE INDEX idx_klinks_source_urn ON knowledge_links(source_urn);
CREATE INDEX idx_klinks_target_urn ON knowledge_links(target_urn);
CREATE INDEX idx_klinks_source ON knowledge_links(source_type, source_id, source_anchor_id);
CREATE INDEX idx_klinks_target ON knowledge_links(target_type, target_id, target_anchor_id);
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

## 3.9.1 جدول أنساب الذرات (`block_lineage` — تثبيت ADR-012)
تتبع أنساب الكتل المنشطرة والمدمجة وحماية الروابط العميقة من الموت، بتسمية `anchor` الموحدة مع `knowledge_links`:

```sql
CREATE TABLE block_lineage (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    entity_type VARCHAR(50) NOT NULL,
    entity_id VARCHAR(100) NOT NULL,
    old_anchor_id VARCHAR(100) NOT NULL,  -- معرف الذرة المصدر
    new_anchor_id VARCHAR(100),           -- معرف الذرة الناتجة (NULL عند الحذف)
    action VARCHAR(30) NOT NULL CHECK (action IN ('split', 'merge', 'move', 'delete')),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE UNIQUE INDEX uq_block_lineage_forward ON block_lineage(entity_type, entity_id, old_anchor_id, new_anchor_id, action);

-- الفهرس العكسي الجزئي للاستعلام عن النسب (Provenance Lookup) دون Full Table Scan
CREATE INDEX idx_block_lineage_reverse
    ON block_lineage(entity_type, entity_id, new_anchor_id)
    WHERE new_anchor_id IS NOT NULL;

-- دالة استرجاع تاريخ وأصل الكتلة صعوداً (بحد أقصى 10 أجيال)
CREATE OR REPLACE FUNCTION get_block_provenance(p_entity_type VARCHAR, p_entity_id VARCHAR, p_anchor_id VARCHAR)
RETURNS TABLE (ancestor_anchor_id VARCHAR, action VARCHAR, created_at TIMESTAMP WITH TIME ZONE, depth INTEGER) AS $$
WITH RECURSIVE provenance_tree(ancestor_anchor_id, action, created_at, depth) AS (
    SELECT old_anchor_id, action, created_at, 1
    FROM block_lineage
    WHERE entity_type = p_entity_type AND entity_id = p_entity_id AND new_anchor_id = p_anchor_id
    UNION ALL
    SELECT bl.old_anchor_id, bl.action, bl.created_at, pt.depth + 1
    FROM block_lineage bl
    JOIN provenance_tree pt ON bl.new_anchor_id = pt.ancestor_anchor_id
    WHERE bl.entity_type = p_entity_type AND bl.entity_id = p_entity_id AND pt.depth < 10
)
SELECT * FROM provenance_tree ORDER BY depth ASC;
$$ LANGUAGE sql STABLE;

-- محفز وقائي يمنع علاقات النسب الدائرية عند الحفظ
CREATE OR REPLACE FUNCTION trg_prevent_cyclic_block_lineage()
RETURNS TRIGGER AS $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM block_lineage
        WHERE entity_type = NEW.entity_type AND entity_id = NEW.entity_id
          AND old_anchor_id = NEW.new_anchor_id AND new_anchor_id = NEW.old_anchor_id
    ) THEN
        RAISE EXCEPTION 'علاقة نسب دائرية مرفوضة بين % و %', NEW.old_anchor_id, NEW.new_anchor_id;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_block_lineage_no_cycle ON block_lineage;
CREATE TRIGGER trg_block_lineage_no_cycle
BEFORE INSERT ON block_lineage
FOR EACH ROW EXECUTE FUNCTION trg_prevent_cyclic_block_lineage();
```

---

## 3.10 منظومة التصنيف الطوبولوجي والسلاسل والمجموعات (Taxonomies, Hierarchies, Series & Collections)
تعتمد المنصة هيكلية تصنيف طوبولوجية متعددة الأبعاد تجمع بين الشجرة الهرمية الصارمة (`categories` و `topics` المدعومة بنوع البيانات الفائق `LTREE`)، والتنظيم المجموعاتي والمسلسل للأعمال (`series` و `collections`)، والوسوم الدلالية الحرة (`tags`). وتُربط هذه المنظومة بكافة الأصول والعُقد عبر جداول بيوفت بوليمورفية فائقة الأداء:

```sql
-- 1. جدول التصنيفات الشجرية الكبرى (Categories Hierarchy)
CREATE TABLE categories (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,             -- معرّف تسلسلي رقمي سريع ومقروء بشرياً
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description TEXT,
    parent_id UUID REFERENCES categories(id) ON DELETE CASCADE,
    path LTREE,                                          -- المسار الطوبولوجي الشجري فائق السرعة
    depth SMALLINT DEFAULT 0,                            -- عمق التصنيف في الشجرة الهرمية
    order_index INTEGER DEFAULT 0,                       -- ترتيب الظهور في واجهات الاستعراض
    icon VARCHAR(100),                                   -- أيقونة التصنيف التوضيحية
    color VARCHAR(50),                                   -- شفرة اللون المعياري للتصنيف
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_categories_parent ON categories(parent_id);
CREATE INDEX idx_categories_path_gist ON categories USING GIST (path);
CREATE INDEX idx_categories_order ON categories(parent_id, order_index);
CREATE INDEX idx_categories_deleted_at ON categories(deleted_at);

-- محفز الحساب التلقائي لمسار وعمق التصنيفات الشجرية
CREATE OR REPLACE FUNCTION trg_sync_category_path()
RETURNS TRIGGER AS $$
DECLARE
    parent_path LTREE;
    clean_slug TEXT;
BEGIN
    clean_slug := replace(replace(NEW.slug, '-', '_'), '.', '_');
    IF NEW.parent_id IS NULL THEN
        NEW.path := text2ltree(clean_slug);
        NEW.depth := 0;
    ELSE
        SELECT path, depth INTO parent_path, NEW.depth FROM categories WHERE id = NEW.parent_id;
        IF parent_path IS NOT NULL THEN
            NEW.path := parent_path || text2ltree(clean_slug);
            NEW.depth := COALESCE(NEW.depth, 0) + 1;
        ELSE
            NEW.path := text2ltree(clean_slug);
            NEW.depth := 0;
        END IF;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_categories_path_before
BEFORE INSERT OR UPDATE OF parent_id, slug ON categories
FOR EACH ROW
EXECUTE FUNCTION trg_sync_category_path();

-- 2. جدول الموضوعات والفنون العلمية (Thematic Topics)
CREATE TABLE topics (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description TEXT,
    parent_id UUID REFERENCES topics(id) ON DELETE CASCADE,
    path LTREE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_topics_parent ON topics(parent_id);
CREATE INDEX idx_topics_path_gist ON topics USING GIST (path);

-- 3. جدول السلاسل العلمية والمؤلفات الجامعة (Academic Series)
CREATE TABLE series (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE,
    description TEXT,
    author_id UUID REFERENCES authors(id) ON DELETE SET NULL, -- المؤلف أو العالم المنسوبة له السلسلة
    items_count INTEGER DEFAULT 0,                       -- عدد الأجزاء أو المواد المندرجة
    order_column INTEGER DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_series_author ON series(author_id);
CREATE INDEX idx_series_slug ON series(slug);

-- 4. جدول المجموعات والمختارات القرائية والبحثية (Curated Collections)
CREATE TABLE collections (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,  -- الباحث أو المحقق أمين المجموعة
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255),
    description TEXT,
    is_public BOOLEAN DEFAULT FALSE,                     -- مجموعة عامة للمجتمع أم خاصة
    items_count INTEGER DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_collections_user ON collections(user_id, is_public);
CREATE INDEX idx_collections_slug ON collections(slug);

-- 5. جدول الوسوم الدلالية الحرة (Semantic Tags)
CREATE TABLE tags (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    serial_number BIGSERIAL UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    type VARCHAR(100) DEFAULT 'general',                 -- نمط الوسم (e.g. موضوعي، مكاني، تاريخي، منهجي)
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE INDEX idx_tags_type ON tags(type);

-- 6. جسور الربط البوليمورفية للتصنيفات والوسوم والمجموعات (Taxonomies Pivots)

-- جسر ربط الكيانات بالتصنيفات
CREATE TABLE categorizables (
    category_id UUID NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    PRIMARY KEY (category_id, entity_type, entity_id)
);
CREATE INDEX idx_categorizables_entity ON categorizables(entity_type, entity_id);

-- جسر ربط الكيانات بالوسوم
CREATE TABLE taggables (
    tag_id UUID NOT NULL REFERENCES tags(id) ON DELETE CASCADE,
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    PRIMARY KEY (tag_id, entity_type, entity_id)
);
CREATE INDEX idx_taggables_entity ON taggables(entity_type, entity_id);

-- جسر ربط الكيانات بالمجموعات
CREATE TABLE collectables (
    collection_id UUID NOT NULL REFERENCES collections(id) ON DELETE CASCADE,
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    order_column INTEGER DEFAULT 0,
    added_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    PRIMARY KEY (collection_id, entity_type, entity_id)
);
CREATE INDEX idx_collectables_entity ON collectables(entity_type, entity_id);

-- جسر ربط الكيانات بالسلاسل
CREATE TABLE seriables (
    series_id UUID NOT NULL REFERENCES series(id) ON DELETE CASCADE,
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    position INTEGER DEFAULT 0,                          -- ترتيب الجزء أو الحلقة داخل السلسلة
    PRIMARY KEY (series_id, entity_type, entity_id)
);
CREATE INDEX idx_seriables_entity ON seriables(entity_type, entity_id);

-- جسر ربط الكتب بالموضوعات المتخصصة
CREATE TABLE book_topic (
    book_id UUID NOT NULL REFERENCES books(id) ON DELETE CASCADE,
    topic_id UUID NOT NULL REFERENCES topics(id) ON DELETE CASCADE,
    PRIMARY KEY (book_id, topic_id)
);
CREATE INDEX idx_book_topic_topic ON book_topic(topic_id);
```

---

## 3.11 منظومة تجربة المستخدم، التفاعل الأكاديمي، وسجلات التدقيق (User State, Academic Interactions & Audit Trajectory)
توفر المنظومة بيئة متكاملة لخدمة المحقق والقارئ، وتتيح تثبيت الحواشي والتعليقات الذرية على مستوى الفقرة أو البيت أو المسألة عبر معرف الـ `anchor_id`، مع توثيق مسار القراءة اللحظي والاحتفاظ بسجل تدقيق جنائي كامل للأنشطة والمحذوفات:

```sql
-- 1. جدول مواضع القراءة والمتابعة اللحظية (Reading Positions)
CREATE TABLE reading_positions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    entity_type VARCHAR(50) NOT NULL,                    -- 'book', 'manuscript', 'audio', 'video', 'quran'
    entity_id UUID NOT NULL,
    
    -- موقع التوقف الذري في النص أو الوعاء الحامل
    node_id UUID REFERENCES content_nodes(id) ON DELETE SET NULL, -- العقدة النشطة حالياً
    node_slug VARCHAR(255),
    anchor_id VARCHAR(100),                              -- الفقرة أو البيت أو الموضع الذري المحدد
    page_number INTEGER,                                 -- الصفحة المادية المفتوحة
    scroll_offset INTEGER DEFAULT 0,                     -- إزاحة التمرير بالبكسل في واجهة القراءة
    timestamp NUMERIC(10, 3),                            -- موضع التشغيل بالثواني للصوتيات والمرئيات
    progress_percentage NUMERIC(5, 2) DEFAULT 0.00 CHECK (progress_percentage BETWEEN 0.00 AND 100.00),
    
    last_read_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE,
    
    CONSTRAINT uq_user_entity_reading_pos UNIQUE (user_id, entity_type, entity_id)
);

CREATE INDEX idx_reading_positions_user ON reading_positions(user_id, last_read_at DESC);
CREATE INDEX idx_reading_positions_entity ON reading_positions(entity_type, entity_id);

-- 2. جدول التعليقات والمناقشات العلمية المحكمة (Comments)
CREATE TABLE comments (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    entity_type VARCHAR(50) NOT NULL,                    -- 'content_node', 'matn_node', 'book', 'manuscript'
    entity_id UUID NOT NULL,
    anchor_id VARCHAR(100),                              -- المعرف الذري للفقرة أو البيت محل التعليق
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    parent_id UUID REFERENCES comments(id) ON DELETE CASCADE, -- لدعم الردود الشجرية المتداخلة
    content TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'approved' CHECK (status IN ('pending', 'approved', 'rejected', 'flagged')),
    is_internal BOOLEAN DEFAULT FALSE,                   -- هل التعليق ملاحظة تحريرية داخلية خاصة بفريق التحقيق
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_comments_entity_anchor ON comments(entity_type, entity_id, anchor_id);
CREATE INDEX idx_comments_parent ON comments(parent_id);
CREATE INDEX idx_comments_user ON comments(user_id);
CREATE INDEX idx_comments_status ON comments(status, is_internal);

-- 3. جدول الحواشي والاستدراكات الذاتية والترميز اللوني (Notes & Scholarly Annotations)
CREATE TABLE notes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    node_id UUID REFERENCES content_nodes(id) ON DELETE SET NULL,
    anchor_id VARCHAR(100),                              -- الموضع الذري المستهدف
    highlight_text TEXT,                                 -- النص المقتبس والمظلل من الأصل التراثي
    highlight_color VARCHAR(30) DEFAULT 'yellow' CHECK (highlight_color IN ('yellow', 'green', 'blue', 'pink', 'orange', 'purple')),
    content TEXT NOT NULL,                               -- تعليق الباحث أو استدراكه الذاتي
    is_private BOOLEAN DEFAULT TRUE,                     -- خصوصية الملاحظة
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_notes_user_entity ON notes(user_id, entity_type, entity_id);
CREATE INDEX idx_notes_node_anchor ON notes(node_id, anchor_id);

-- 4. جدول مسارات النشاط التاريخي والعمليات التحريرية (Activities Ledger)
CREATE TABLE activities (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES users(id) ON DELETE SET NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    activity_type VARCHAR(100) NOT NULL,                 -- 'created', 'updated', 'published', 'reordered', 'transcribed', 'verified'
    batch_uuid UUID,                                     -- معرّف الحزمة التحريرية المتزامنة (Studio Atomic Batch)
    description TEXT,
    changes JSONB,                                       -- لقطة الفوارق: القيم السابقة والجديدة للمراجعة
    ip_address INET,
    user_agent TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE INDEX idx_activities_entity ON activities(entity_type, entity_id);
CREATE INDEX idx_activities_type ON activities(activity_type);
CREATE INDEX idx_activities_user ON activities(user_id, created_at DESC);
CREATE INDEX idx_activities_batch ON activities(batch_uuid) WHERE batch_uuid IS NOT NULL;

-- 5. جدول سجل المحذوفات السيادي للأرشفة المطلقة والاسترداد الجراحي (Deletions Vault)
CREATE TABLE deletions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    entity_type VARCHAR(50) NOT NULL,
    entity_id UUID NOT NULL,
    user_id UUID REFERENCES users(id) ON DELETE SET NULL, -- القائم بعملية الحذف
    reason TEXT,                                         -- مسوغ الحذف والتحقيق
    snapshot_data JSONB NOT NULL,                        -- وثيقة الكيان الكاملة لقطة حية لحظة الحذف (Full Entity State Snapshot)
    deleted_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE INDEX idx_deletions_entity ON deletions(entity_type, entity_id);
CREATE INDEX idx_deletions_user ON deletions(user_id);
CREATE INDEX idx_deletions_date ON deletions(deleted_at DESC);
```

---

## 📋 7. جدول استدراك الجزء الثالث: المواصفات التنفيذية لقاعدة البيانات (الأسطر 66 – 1070)

| # | الخلل | بيان الخلل | التصحيح | الخطوة العملية |
| :---: | :--- | :--- | :--- | :--- |
| 1 | **بعد السطر 295:**<br>خلو قاعدة البيانات من جداول سجل المصحف الشريف المعياري. | حرمان المنصة من سجل مخصص للمصحف الشريف، مما فرض معاملة نصوصه المعصومة كأجزاء عادية في `content_nodes` دون توثيق أرقام السور والآيات والرسمين العثماني والإملائي. | إضافة جداول سجل المصحف الشريف السيادية: جدول السور (`quran_surahs`: 114 سورة) وجدول الآيات (`quran_ayahs`: 6,236 آية) بالرسمين العثماني التوقيفي والإملائي القياسي وبنيتهما الهندسية المتوافقة مع العقد الموحد. | إدراج مبحث تنفيذي جديد برقم (3.3) لتعريف جداول `quran_surahs` و `quran_ayahs` بفهارسها وقيودها بعد جدول الهيئات مباشرة. |
| 2 | **بعد السطر 295:**<br>خلو قاعدة البيانات من جدول المتون التأسيسية المعتمدة (`matn_nodes`). | حرمان المنظومة من سجل مستقل لمتون الأمة التأسيسية، مما عرقل تفكيك المتن ذرياً لجمل وأبيات وحرم المحرر من حقل مستودع الشروح المقارنة اللحظي (`commentaries JSONB`). | إضافة جدول المتون التأسيسية (`matn_nodes`) المرتبط بالأصل المحقق (`book_id` أو `manuscript_id`)، والحاوي لحقل `commentaries JSONB` للشروح المقارنة والمستوعب للنمطين النثري والمنظوم. | إدراج مبحث تنفيذي جديد برقم (3.4) لتعريف جدول `matn_nodes` وهيكله وقيوده وفهارسه المتخصصة. |
| 3 | **قبل السطر 296:**<br>غياب التأصيل البرمجي لـ "العقد الموحد" (The Unified Node Contract). | عدم التنصيص على الميثاق البرمجي الجامع للعُقد في قاعدة البيانات؛ مما يثير اللبس حول كيفية تعامل محرك الاستوديو والواجهة مع الجداول المتعددة دون انقسام الكود. | تقرير ميثاق **العقد البرمجي الموحد (The Unified Node Contract)** الذي تلتقي عليه حقول `content_nodes` و `matn_nodes` و `quran_ayahs` في بنية البيانات والـ API ومحرر Tiptap. | إدراج مواصفة برمجية ملزمة برقم (3.5) تبين واجهة العقد الموحد وحقوله الإلزامية كضابط تنفيذي حاكم لكافة العقد. |
| 4 | **السطر 315:**<br>التعليق التوضيحي لحقل `type` في جدول `content_nodes`: `-- sub_book, part, bab, chapter, masalah, folio...`. | إدراج `masalah` (المسألة) ضمن أمثلة أسطر جدول `content_nodes` (المناقض لعتبة التفكيك)، مع كتابة `sub_book` بشرطة سفلية مما يخالف التعداد المعياري المعرف في الكود (`ContentNodeType::SUB_BOOK = 'sub-book'`). | تنقية التعليق التوضيحي للأنواع بحذف `masalah` وضبط مسمى `sub-book`؛ ليقتصر على العقد فوق العتبة المطابقة لـ `ContentNodeType`: `-- sub-book, part, bab, chapter, folio, page, segment, scene...`. | تعديل التعليق الملحق بالعمود `type` في جدول `content_nodes` (المبحث 3.6) بحذف لفظ `masalah` ومواءمة `sub-book` وتأكيد انضباطه بالعتبة. |
| 5 | **الأسطر (321 – 322، 339 – 340):**<br>حصر الأوعية الحاملة للمخطوط في اللوحة (`folio`) فقط. | قصر الأعمدة والقيود الصريحة للمخطوط في `content_nodes` على اللوحة بوجه وظهر (`folio_number`, `folio_side`)، وإغفال النسخ والمخطوطات المرقمة بالصفحة المفردة (`page`). | تعديل حقول الأوعية الحاملة والقيود الصريحة في `content_nodes` لتستوعب الصفحة المفردة (`page`) إما بجعل `folio_side` اختيارياً أو بالنص على استيعاب الترقيم بالصفحة. | تحديث قيود الفحص والتعليق في المبحث (3.6) لبيان مرونة الترقيم باللوحة أو الصفحة. |
| 6 | **الأسطر (916 – 940):**<br>جدول شبكة المعرفة (`knowledge_links`) وإغفال سجلات العقد السيادية وخطر التضخم. | 1. قصر `source_type` و `target_type` على الأصول والـ `content_node` دون استيعاب `quran_ayah` و `matn_node`.<br>2. فتح باب استخدام الجدول لربط شروح المتون، مما يهدد بتضخمه إلى 10 ملايين سطر. | 1. توسيع أطراف الرابط لتشمل `quran_ayah` و `matn_node`.<br>2. النص الصريح على حظر استخدام `knowledge_links` لشروح المتون المتكررة، وتكريسه للروابط المتصالبة الكبرى بين الأصول. | تحديث عمودي `source_type` و `target_type` في المبحث (3.9) وإلحاق تنبيه تحذيري يمنع تفريغ شروح المتون في جدول الروابط. |
| 7 | **السطر 909:**<br>حصر مراقب دورة الحياة (`EntityLifecycleObserver`) على الأصول الأربعة و `ContentNode`. | إغفال كائن `MatnNode` من رقابة دورة الحياة والحذف الناعم/الاسترجاع في `knowledge_links`، مما يفتح ثغرة تكوّن روابط شبحية (Ghost Links) عند حذف أو تعديل المتون. | تسجيل كائن `MatnNode` صراحةً ضمن النماذج المحكومة بـ `EntityLifecycleObserver` لضمان نزاهة الحذف المشترك للروابط. | إضافة `MatnNode` إلى قائمة النماذج في المبحث (3.9) لضمان تغطية الحذف المتسلسل برمجياً. |
| 8 | **الأسطر (66 – 1070):**<br>بنية الجداول التأسيسية للأصول والعُقد وسجلات المصحف والمتون وشبكة المعرفة. | سقوط أعمدة جوهرية لازمة للفهرسة العالمية (ISBN)، والكوديكولوجيا التراثية (حالة الاكتمال ومجاميع المخطوطات والقيود)، والأداء الشجري الفائق (العمق depth، الورقة is_leaf، بصمة المحتوى hash)، وهوية التحقيق والمحررين، مع نشوء ثغرة قاتلة لتناقض الأنواع (Type Mismatch) في شبكة المعرفة لتعريف المفتاح بـ UUID مقابل معرف الآية Integer. | إدراج كافة الأعمدة مباشرة في صلب أوامر `CREATE TABLE` التأسيسية للجداول دون ترقيع بـ ALTER TABLE:<br>1. **books:** إضافة `isbn`, `file_path`, `author_death_hijri_year`, `volumes_count`, `pages_count`, `canonical_urn`.<br>2. **manuscripts:** إضافة `catalog_number`, `completeness_status`, ثلاثية المجاميع الخطية (`is_composite`, `composite_order`, `composite_parent_id`), `inscriptions`, `canonical_urn`.<br>3. **audios & videos:** إضافة `stream_url`, `external_id`, `video_codec`, `audio_codec`, `bitrate`, `canonical_urn` مع ضبط الـ `status enum`.<br>4. **quran_ayahs:** إضافة `uuid` بوليمورفي سيادي, `manzil`, `sajdah_type`, `canonical_urn` توليدي.<br>5. **matn_nodes:** إضافة `author_id`, `bayt_number`, `meter`, `rhyme`, `canonical_urn`, `deleted_at`.<br>6. **content_nodes:** إضافة `canonical_urn`, `depth`, `is_leaf`, `word_count`, `char_count`, `reading_time_minutes`, `content_hash`, `transcription_status`, `is_manually_edited`, `last_editor_id`.<br>7. **knowledge_links:** إدراج العنونة الكونية الصريحة (`source_urn`, `target_urn`), `is_bidirectional`, `verified_by`, `verified_at`, واستيعاب المعرفات النصية والـ UUIDs بمرونة لحل تعارض الأنواع. | تحديث كود الـ DDL التأسيسي في المباحث (3.1، 3.3، 3.4، 3.6، 3.9) بدمج الأعمدة وفهارسها صراحة في بنية الجداول التأسيسية. |
| 9 | **الأسطر (240 – 295):**<br>خلو الدستور المعماري من سجل الهيئات والمؤلفين والمشاركين وضبط الإسناد (Authority Control). | قصر بيانات المنسوب إليهم في الأصول على حقول نصية بدائية مجردة أو مفاتيح خارجية مبهمة؛ مما يعطل توثيق أسانيد التراث، وتراجم الأعلام، والفصل الدقيق بين المؤلف الأصلي للمتن والشارح والمحقق والناسخ والمترجم. | تأسيس سجل الهيئات والمؤلفين السيادي بإنشاء جداول:<br>1. `authors`: للأعلام والمؤلفين بالاسم التراثي الرباعي، وتاريخي الوفاة الهجري والميلادي، والارتباط بالمعرفات العالمية (VIAF / Wikidata).<br>2. `bookers`: للمحققين والنساخ والمترجمين والرواد المعاصرين.<br>3. جسور الربط البوليمورفي (`authorables`, `bookables`) المقيدة بأنماط أدوار منضبطة (`role enum` مستوعباً `contributor`). | إفراد مبحث تنفيذي مستقل برقم (3.2) لتعريف منظومة الـ Authority Control بجداولها التأسيسية الأربعة وفهارسها. |
| 10 | **الأسطر (400 – 600 تقريباً):**<br>خلو المخطط من جداول التصنيف الطوبولوجي والسلاسل والمجموعات وجداول تجربة المستخدم والتدقيق الجنائي. | اقتصار المخطط على الأصول والعقد دون توفير بنية تحتية للتصنيفات الشجرية المتقدمة (`categories` بمسارات `LTREE`، `topics`، `series`، `collections`، `tags`)، مع تجريد المنصة من حفظ مواضع القراءة (`reading_positions`) والحواشي والترميز اللوني للمحققين (`notes`) وسجل الأنشطة والمحذوفات للأرشفة الجنائية. | إضافة وتأسيس كافة الجداول المتبقية للمشروع في صلب المخطط التأسيسي:<br>1. **التصنيفات والسلاسل:** `categories` مع دعم `LTREE` وعمق الشجرة، `topics`، `series`، `collections`، `tags`، مع كامل جسور الربط (`categorizables`, `taggables`, `collectables`, `seriables`, `book_topic`).<br>2. **التفاعل وتجربة المستخدم والتدقيق:** `reading_positions` لحفظ موضع القراءة الذري بالفقرة والصفحة والمللي ثانية، `comments` مع فرز الداخلي والخارجي، `notes` بالتظليل اللوني، `activities` لتتبع حزم التعديل (`batch_uuid`)، و `deletions` كخزينة لاسترداد المحذوفات الكاملة (`snapshot_data`). | إدراج مبحثين تنفيذيين جديدين برقم (3.10) لمنظومة التصنيفات والسلاسل، ورقم (3.11) لمنظومة تجربة المستخدم والتفاعل الأكاديمي والتدقيق الجنائي. |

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
  * القفز اللحظي الدقيق (Sub-second Seeking) عند النقر على أي علامة زمنية (`data-start-time`) في النص.
* **دعم المرئيات والمحاضرات (Video Engine):**
  * مشغل HLS متكيف متزامن مع المشاهد (`scenes`) واللقطات المفرغة.
* **وضع التفريغ اللحظي (Live Transcription & Diarization Canvas):**
  * مزامنة الكلمات المنطوقة لحظة بلحظة مع الصوت بمعدل إنعاش فائق ($60\text{ fps}$) مع تلوين المقطع المقروء تلقائياً.

### 3. عارض المخطوطات والتحقيق المقارن (`Technologies/Manuscripter`):
* **محرك العرض:** عارض `DetailViewer` الفائق المعتمد على مواصفة **IIIF Image API 3.0** ومربعات Deep Zoom الهرمية (PTIF).
* **التحكم الكوديكولوجي:** تقريب وتدوير وانزلاق فائق النعومة (Ultra-smooth Pan & Zoom) لفحص خبايا الأحبار والقيود.
* **مصفوفة المقابلة بين النسخ الخطية (`CompareView`):**
  * شاشة انقسام متزامنة (Synchronized Split-Screen) تقابل نسختين خطيتين أو أكثر جنباً إلى جنب مع مسطح التفريغ التحريري.
  * محاذاة مسطرة الأسطر (`line-level alignment`) مع إثبات فوارق النسخ، والطُرر، وقراءات البلاغات في هوامش المحرر الحية.

### 4. وضع دراسة وتحقيق الشروح المقارنة للمتون (Comparative Commentary Workspace):
* **الارتكاز على العقدة الذرية للمتن:** ترتكز الشاشة كلياً على جملة المتن النثري أو بيته الشعري المستدعى سيادياً من جدول `matn_nodes` (مثل: جملة من *مختصر خليل* أو بيت من *ألفية ابن مالك*).
* **المصفوفة التزامنية متعددة الأعمدة (Multi-Column Synchronized Grid):**
  * **العمود الفقري الأوسط:** يعرض نص المتن التأسيسي مضبوطاً بالشكل التام وعلامات الوقف.
  * **الأعمدة الجانبية المتقابلة:** تصطف حوله شروحات وحواشي كبار الأئمة المقترنة بتلك العقدة (مثل: عمود لشرح الدردير، وآخر لحاشية الدسوقي، وثالث لتقريرات الرهوني).
* **محرك التمرير المترابط ثنائي الاتجاه (Bi-Directional Scroll Lock):**
  * تمرير عمود المتن يقفز فوراً بكافة أعمدة الشروح إلى مواضع تعليقها على تلك المسألة المحددة.
  * النقر على أي فقرة استدلالية في أي شرح يركز الإضاءة (Highlight Anchor) على جملة المتن المعنية ويحاذي بقية الشروح إليها.
* **أدوات التصفية والعزل التفاعلية (Workspace Filter Controls):**
  * **زر "المتن مجرداً" (Matn Isolation):** إخفاء سائر الشروح لعرض المتن سرداً متصلاً لغايات الحفظ والاستظهار والمراجعة.
  * **زر "الشرح المنفرد" (Single Commentary Focus):** تخصيص كامل مساحة الشاشة لشرح محدد مع بقاء المتن كشريط مرجعي علوي مثبت (Sticky Header).
  * **زر "المصفوفة المقارنة الكاملة" (Full Comparative Matrix):** فتح الأعمدة المتزامنة للموازنة والترجيح بين أقوال الشراح.

### 5. شاشة علوم القرآن والتفسير التزامني (Quranic Exegesis & Sciences Canvas):
* **المرجعية المعصومة السيادية:** استدعاء نصوص الآيات حصراً من جدول `quran_ayahs`.
* **العرض المصحفي المزدوج:**
  * **الرسم العثماني التوقيفي:** خط مجمع الملك فهد بالمدينة المنورة برواية حفص عن عاصم، مع علامات الوقف، ورؤوس الآيات، وأسماء الأحزاب والأجزاء.
  * **الرسم الإملائي القياسي:** معروض بالتوازي للبحث الدلالي والنسخ الآمن والاستشهاد العلمي.
* **درج علوم القرآن والتفاسير المتزامنة (Auxiliary Exegesis Drawer):**
  * ربط الآية تلقائياً برقمها (`surah_number`, `ayah_number`) مع أمهات كتب التفسير (الطبري، القرطبي، ابن كثير)، وأسباب النزول للواحدي، ومعاجم إعراب القرآن، والقراءات المتواترة.
* **محرك التناص القرآني العام (Cross-Referencing Engine):**
  * تمكين المحقق في أي أصل (كتاب، مخطوط، متن، تفريغ صوتي) من إدراج استشهاد قرآني ذري يفتح بطاقة الآية وتفسيرها المعتمد بنقرة واحدة.

---

## 4.2 محرك التجميع والتجزئة الجراحية (Smart Aggregator & Splitter)
لحفظ تجربة المستخدم الانسيابية دون المساس بانضباط وانفصال جداول قاعدة البيانات:

### 1. العرض المجمع (Full View Aggregation Pipeline):
يقوم النظام بتجميع نصوص فصول الكتاب، أو أوراق المخطوط، أو أبيات المتن في مساحة قراءة واحدة متصلة، مع حقن علامات هيكلية صريحة في شجرة الـ AST:
```json
{
  "type": "structureMarker",
  "attrs": {
    "id": "a1b2c3d4-e5f6-7890-abcd-ef1234567890",
    "type": "chapter",
    "order": 1,
    "startTime": "00:15:30.000"
  }
}
```

### 2. التجزئة الجراحية التلقائية عبر اجتياز الشجرة (Recursive AST Traversal on Save):
عند ضغط زر الحفظ (`Ctrl+S` أو الحفظ التلقائي)، يستلم `UnifiedEditorController` وثيقة Tiptap JSON كاملة. يقوم محرك `EntityContentService` باجتياز شجرة الكائنات برمجياً (Recursive AST Traversal) بدلاً من هشاشة التعبيرات النمطية (`Regex`). ويُطبّق المحرك قاعدة التمييز المعماري الصارم:

* **في الكتب والمخطوطات والوسائط (`content_nodes`):**  
  يُقسّم المحرك الشجرة عند كل علامة `structureMarker`، مستخرجاً الحقول النصية والميتاداتا بدقة جراحية، ويعيد توزيعها كسطور مفهرسة في جدول `content_nodes`.
* **في المتون التأسيسية المعيارية (`matn_nodes`):**  
  يجتاز المحرك شجرة المتن متقيداً بـ **العقد البرمجي الموحد (The Unified Node Contract)**؛ فيحفظ نص جملة أو بيت المتن في سجله المستقل بجدول `matn_nodes` حامياً حدوده الذرية، ويفرز الشروحات والتحشيات المصاحبة ليرحلها لمستودع `commentaries JSONB` أو حواشي الأصل، دون تفتيت المتن ودون تشويه شاشات المقارنة.

### 3. التطبيق البرمجي لمحرك التجزئة والفرز الجراحي (`EntityContentService.php`):

```php
namespace App\Services;

use App\Models\BlockLineage;
use App\Models\Comment;
use App\Models\ContentNode;
use App\Models\KnowledgeLink;
use App\Models\MatnNode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EntityContentService
{
    /**
     * اجتياز شجرة الـ AST وتجزئتها جراحياً وإسقاط محتواها حسب معمارية الأصل
     */
    public function persistEditorAst(string $entityType, string $entityId, array $tiptapJson): void
    {
        DB::transaction(function () use ($entityType, $entityId, $tiptapJson) {
            if ($entityType === "matn") {
                $this->saveMatnNodesWithCommentaries($entityId, $tiptapJson);
            } else {
                $this->saveContentNodesTree($entityType, $entityId, $tiptapJson);
            }
        });
    }

    /**
     * حفظ وتحديث المتن التأسيسي مع فرز شروحاته في commentaries JSONB
     */
    protected function saveMatnNodesWithCommentaries(string $matnId, array $ast): void
    {
        $nodes = $ast["content"] ?? [];
        $order = 0;

        foreach ($nodes as $node) {
            // معالجة البيت الشعري أو جملة المتن النثرية
            if (in_array($node["type"] ?? "", ["heritageBayt", "matnSentence"])) {
                $order++;
                $nodeId = $node["attrs"]["id"] ?? (string) Str::uuid();
                $plainText = $this->extractPlainText($node);

                // استخراج الشروحات المقترنة بهذه العقدة الذرية من شجرة الـ AST
                $extractedCommentaries = $this->extractInlineCommentaries($node);

                MatnNode::updateOrCreate(
                    ["id" => $nodeId],
                    [
                        "book_id"          => $matnId,
                        "order_index"      => $order,
                        "content_json"     => $node,
                        "plain_text"       => $plainText,
                        "commentaries"     => DB::raw("COALESCE(commentaries, '{}'::jsonb) || '" . json_encode($extractedCommentaries) . "'::jsonb"),
                        "metadata"         => $node["attrs"] ?? [],
                    ]
                );
            }
        }
    }

    /**
     * الفصل الدلالي متكامل الأطراف عند انشطار الفقرات لمنع يتيم الروابط والتعليقات
     */
    public function splitBlock(
        string $entityType, 
        string $entityId, 
        string $originalBlockId, 
        array $firstHalfAst, 
        array $secondHalfAst
    ): void {
        $firstBlockId = (string) Str::uuid();
        $secondBlockId = (string) Str::uuid();

        $linksInSecondHalf = $this->extractLinkIdsFromAst($secondHalfAst);
        $commentsInSecondHalf = $this->extractCommentIdsFromAst($secondHalfAst);

        DB::transaction(function () use (
            $entityType, $entityId, $originalBlockId, 
            $firstBlockId, $secondBlockId, 
            $linksInSecondHalf, $commentsInSecondHalf
        ) {
            // 1. تسجيل أنساب الكتل للجهتين لضمان خط التعقب التاريخي
            BlockLineage::create([
                "entity_type"  => $entityType,
                "entity_id"    => $entityId,
                "old_block_id" => $originalBlockId,
                "new_block_id" => $firstBlockId,
                "action"       => "split",
            ]);

            BlockLineage::create([
                "entity_type"  => $entityType,
                "entity_id"    => $entityId,
                "old_block_id" => $originalBlockId,
                "new_block_id" => $secondBlockId,
                "action"       => "split",
            ]);

            // 2. ترحيل الروابط المعرفية للنصف الصحيح دلالياً
            if (!empty($linksInSecondHalf)) {
                KnowledgeLink::whereIn("id", $linksInSecondHalf)
                    ->update(["source_block_id" => $secondBlockId]);
            }

            // 3. ترحيل التعليقات الذرية للنصف الصحيح لحمايتها من اليُتم
            if (!empty($commentsInSecondHalf)) {
                Comment::where("entity_type", $entityType)
                    ->where("entity_id", $entityId)
                    ->where("anchor_id", $originalBlockId)
                    ->whereIn("id", $commentsInSecondHalf)
                    ->update(["anchor_id" => $secondBlockId]);
            }
        });
    }

    protected function extractPlainText(array $astNode): string
    {
        $text = "";
        array_walk_recursive($astNode, function ($value, $key) use (&$text) {
            if ($key === "text") $text .= $value . " ";
        });
        return trim($text);
    }

    protected function extractInlineCommentaries(array $astNode): array
    {
        // استخراج الشروحات والتعليقات الموسومة داخل الـ AST وتنسيقها لمستودع JSONB
        $commentaries = [];
        if (isset($astNode["attrs"]["commentaries"])) {
            $commentaries = $astNode["attrs"]["commentaries"];
        }
        return $commentaries;
    }
}
```

### 4. مواصفات عقد واجهة الـ AST في TypeScript (`studioAstContracts.ts`):

```typescript
export interface StructureMarkerNode {
  type: "structureMarker";
  attrs: {
    id: string; // UUID
    type: "part" | "bab" | "chapter" | "folio" | "page" | "segment" | "scene";
    title: string;
    orderIndex: number;
    startTime?: string;
    folioNumber?: number;
    folioSide?: "recto" | "verso";
  };
}

export interface HeritageBaytNode {
  type: "heritageBayt";
  attrs: {
    id: string; // UUID of MatnNode
    meter: string; // بحر الطويل، البسيط، الكامل...
    rhyme: string; // الروي
    orderIndex: number;
  };
  content: [
    { type: "sadr"; content: Array<{ type: "text"; text: string }> },
    { type: "ajuz"; content: Array<{ type: "text"; text: string }> }
  ];
}

export interface CommentaryMarkerNode {
  type: "commentarySpan";
  attrs: {
    matnNodeId: string;
    authorId: string;
    authorName: string;
    bookId: string;
    commentaryTitle: string;
  };
}
```

---

## 4.3 نمط الإسقاط البياني المحدث للروابط (Materialized Graph Projection)
حلاً لمعادلة (سلاسة وسرعة القراءة والتحرير في الواجهة مقابل سرعة الاستعلامات البيانية الميكرو-ثانية):

### 1. دورة حياة الرابط الدلالي:
* **أثناء التحرير والقراءة في الاستوديو:**  
  يعيش الرابط كعلامة تدفقية خفيفة الوزن ومضمنة داخل الـ AST:  
  `<span data-segment-link="true" data-target-type="quran_ayah" data-target-id="UUID" data-relation="tafsir">نص الشاهد</span>`.
* **لحظة الحفظ وفرز المسارات الدلالية (Save Hook & Semantic Edge Routing):**  
  يجتاز الخادم شجرة الـ AST ويقوم بـ **فرز دلالي صارم لمسارات الروابط**:
  1. **الروابط المتصالبة الكبرى (Macro Cross-Entity Edges):**  
     كإحالة فقرة في كتاب إلى لوحة مخطوط، أو ارتباط بختم زمني في تسجيل صوتي أو مرئي، أو استشهاد بآية من `quran_ayahs`؛ تُسقط فوراً في جدول **`knowledge_links`**.
  2. **روابط شروحات المتون والتحشية المقارنة (Micro Commentary Edges):**  
     **تُستثنى استثناءً قاطعاً من الإسقاط في جدول `knowledge_links`**؛ وذلك درءاً لخطر تفجير الجدول بعشرات ملايين السجلات الميكرو-ذرية التي تؤدي إلى تدهور فهارس B-Tree واختناق عمليات الصيانة. وتُوجّه هذه الروابط حصراً لتحديث مستودع **`commentaries JSONB`** في جدول `matn_nodes`.

### 2. الكود البرمجي لخطاف الحفظ وفرز الروابط (`projectGraphEdges.php`):

```php
public function projectGraphEdgesFromAst(string $sourceType, string $sourceId, array $ast): void
{
    $edges = $this->extractEdgesFromAst($ast);
    $macroLinks = [];

    foreach ($edges as $edge) {
        // حظر إسقاط شروحات المتون في knowledge_links
        if ($edge["relation_type"] === "matn_commentary") {
            continue; // تُدار حصراً عبر matn_nodes.commentaries JSONB
        }

        $macroLinks[] = [
            "id"             => (string) Str::uuid(),
            "source_type"    => $sourceType,
            "source_id"      => $sourceId,
            "target_type"    => $edge["target_type"],
            "target_id"      => $edge["target_id"],
            "relation_type"  => $edge["relation_type"],
            "created_at"     => now(),
            "updated_at"     => now(),
        ];
    }

    if (!empty($macroLinks)) {
        DB::table("knowledge_links")->upsert(
            $macroLinks,
            ["source_type", "source_id", "target_type", "target_id", "relation_type"],
            ["updated_at"]
        );
    }
}
```

* **النتيجة المعمارية:**  
  يظل جدول `knowledge_links` رشيقاً، فائق السرعة، ومخصصاً للمسارات الكبرى ومخطط المعرفة العام (Knowledge Graph)، بينما تنعم دراسة الشروح المقارنة للمتون بمرونة وسرعة هائلة دون إثقال قاعدة البيانات.

---

## 4.4 إدارة الوسائط والمشتقات الشبكية (Media & Derivatives Architecture)
لضمان الأداء الفائق على شبكات التوزيع العالمية (CDN) وتجربة تشغيل لحظية دون تقطيع:

1. **الصوتيات والتلاوات (Audio Pipeline):**  
   * توليد ملفات HLS AAC للتدفق التكيفي المتوافق مع كافة المتصفحات.
   * حساب مصفوفة القمم الترددية (`waveform_data`) بدقة 100 عينة بالثانية وتخزينها في حقل الـ JSONB بالأصل لتمكين الرسم اللحظي لخط الصوت دون تحميل الملف الصوتي كاملاً.
2. **المرئيات والمحاضرات (Video Pipeline):**  
   * توليد تدفق HLS بمستويات جودة متعددة (Adaptive Bitrate: 1080p, 720p, 480p) مع ملف الفهرس الرئيسي (`master.m3u8`).
   * توليد شبكة شرائح المعاينة المصغرة (Video Scrubbing Sprites) بصيغة WebP خفيفة لتمكين القفز البصري السلس فوق شريط التقدم.
3. **المخطوطات والوثائق الخطية (Manuscript Pyramidal Tiles):**  
   * تحويل الصور الخطية عالية الدقة (TIFF/RAW) إلى أهرامات صور مصفوفة بتنسيق PTIF (Pyramidal TIFF) أو Deep Zoom (DZI).
   * التغذية المباشرة لخوادم بروتوكول IIIF Image API 3.0، مما يسمح لعارض `Manuscripter` بطلب المربعات المحددة فقط لحظة التكبير (Tiles on Demand) وتوفير 95% من استهلاك الباندويث.

---

## 4.5 بروتوكول التزامن وعزل أقفال الاستوديو (Studio Concurrency & Ephemeral Locking)
لحماية غرف العمليات والتحقيق المشتركة من الكتابة المتزامنة المتضاربة (Race Conditions) وتجنب تدمير أداء قاعدة البيانات بانتفاخ MVCC Churn:

### 1. العزل التام عن جداول المحتوى (Zero-MVCC Churn):
* **قاعدة معمارية قطعية:** يُحظر حظراً باتاً تخزين نبضات القفل وحالات التحرير في جداول المحتوى الأساسية (`content_nodes` أو `matn_nodes`).
* **التنفيذ الحالي (PostgreSQL حصراً):** يُدار القفل عبر جدول `studio_locks` من نوع **`UNLOGGED TABLE`**؛ لا يُكتب في سجلات الـ WAL ولا يُثقل محرك الـ Autovacuum. طبقة Redis غير مفعلة في هذه المرحلة، وتُترك كتوسعة مستقبلية عند الحاجة.
* **بنية الجدول:** `node_id` مفتاحاً أساسياً، و`user_id`، و`lock_token`، و`locked_at`، و`expires_at`؛ **بلا عمود `node_type`** وبلا مفاتيح أجنبية، لأن جدول `UNLOGGED` يحظر الـ FKs. التمييز بين `content_nodes` و`matn_nodes` يتم في طبقة الخدمة بنطاق الاستدعاء، لا بعمود إضافي.
* **الاتصال:** يُستخدم اتصال قاعدة البيانات الافتراضي (`DB::connection()`)، ولا يوجد اتصال `pgsql::write` في التطبيق الحالي.

### 2. النبضات الحية وتجديد القفل والشفاء الذاتي (Self-Healing Heartbeat Lease):
* يرسل محرر المتصفح نبضة تجديد (`Heartbeat Pulse`) كل 30 ثانية تلقائياً.
* تنتهي صلاحية القفل تلقائياً بعد 45 ثانية من انقطاع الاتصال.
* عند انتهاء القفل يستطيع المحقق إعادة حيازته عبر `acquire()` برمز جديد؛ والصفوف المنتهية تُنظَّف دورياً بـ `cleanup_orphaned_locks()` كل دقيقة.
* الحجز والتجديد والتحرير كلها داخل معاملات مع `lockForUpdate` لمنع سباقات الإدراج.

### 3. التطبيق البرمجي لنموذج وخدمة الأقفال الموحدة:

```php
// 1. نموذج قفل الاستوديو (StudioLock.php)
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudioLock extends Model
{
    protected $table = 'studio_locks';
    protected $primaryKey = 'node_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'node_id', 'user_id', 'lock_token', 'locked_at', 'expires_at',
    ];

    protected $casts = [
        'locked_at' => 'datetime',
        'expires_at' => 'datetime',
    ];
}
```

```php
// 2. خدمة إدارة الأقفال (StudioLockService.php)
namespace App\Services\Studio;

use App\Exceptions\StudioLockConflictException;
use App\Models\StudioLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StudioLockService
{
    public const TTL_SECONDS = 45;
    public const HEARTBEAT_SECONDS = 30;

    public function acquire(string $nodeId, string $userId): array
    {
        return DB::transaction(function () use ($nodeId, $userId): array {
            $now = now();
            $lock = StudioLock::query()->whereKey($nodeId)->lockForUpdate()->first();

            if ($lock === null) {
                $token = Str::random(64);
                $expiresAt = $now->copy()->addSeconds(self::TTL_SECONDS);

                $inserted = StudioLock::query()->insertOrIgnore([
                    'node_id' => $nodeId,
                    'user_id' => $userId,
                    'lock_token' => $token,
                    'locked_at' => $now,
                    'expires_at' => $expiresAt,
                ]);

                if ($inserted === 1) {
                    return $this->lockPayload($token, $expiresAt);
                }

                $lock = StudioLock::query()->whereKey($nodeId)->lockForUpdate()->first();
            }

            if ($lock->expires_at->isFuture()) {
                if ($lock->user_id !== $userId) {
                    throw new StudioLockConflictException(
                        lockedBy: $lock->user_id,
                        expiresAt: $lock->expires_at->toIso8601String(),
                    );
                }

                $expiresAt = $now->copy()->addSeconds(self::TTL_SECONDS);
                StudioLock::query()->whereKey($nodeId)->update(['expires_at' => $expiresAt]);

                return $this->lockPayload($lock->lock_token, $expiresAt);
            }

            $token = Str::random(64);
            $expiresAt = $now->copy()->addSeconds(self::TTL_SECONDS);

            StudioLock::query()->whereKey($nodeId)->update([
                'user_id' => $userId,
                'lock_token' => $token,
                'locked_at' => $now,
                'expires_at' => $expiresAt,
            ]);

            return $this->lockPayload($token, $expiresAt);
        });
    }

    // heartbeat/release/assertHeld: نفس النمط داخل معاملة مع lockForUpdate.
}
```

```javascript
// 3. نبضة قلب الواجهة الأمامية (useStudioLock.js)
import axios from 'axios'
import { route } from 'ziggy-js'

const { data } = await axios.post(
    route('api.studio.locks.heartbeat', nodeId.value),
    { lock_token: lockToken.value },
)

// استجابة النجاح: { lock_token, expires_at, heartbeat_interval: 30 }
// استجابة التعارض: 423 { message, code: 'lock_conflict', locked_by, expires_at }
```

### 4.5.1 حظر الكتابة فوق قفل مسروق (Stale Lease Save Override Protection):
* **قاعدة معمارية صارمة:** يُحظر على خادم الـ API قبول أي طلب حفظ لعقدة واحدة (`POST /studio/{type}/{slug}/{childId}/save` أو `POST /api/book-children/{id}/save`) دون التحقق الذري من أن `lock_token` المصاحب ما زال حياً ويطابق القفل المسجل في `studio_locks` لنفس العقدة والمستخدم.
* **سلوك الرفض الآمن:** إذا انتهت صلاحية القفل أو استحوذ عليه محقق آخر، يُرفض الحفظ فوراً برمز `HTTP 423 Locked` مع `code = lock_conflict`، ويُمنع أي كتابة في قاعدة البيانات.
* **الاستثناء الموثق (E):** حفظ العرض الكامل `POST /studio/{type}/{slug}/full/save` يبقى مسموحاً بلا `lock_token` حتى يتوفر قفل على مستوى المستند كاملاً؛ وإذا مُرر `lock_token` فيه فيبقى شرط `lock_node_id` قائماً.
* **التحقق الذري:** يتم داخل معاملة الحفظ نفسها عبر `NodeSaveService` و`StudioLockService::assertHeld()`، لا في طبقة تحقق سابقة فقط.

---

## 4.6 حوكمة الحذف الناعم للأشجار المليارية وتجريد القراءة صفرية التكلفة (Zero-Cost Read Abstraction)
لحماية النظام من تجمد واجهة المستخدم وبلوغ مهلة الاتصال (504 Gateway Timeout) عند حذف أو استرجاع أصول عملاقة تحوي أكثر من 100,000 عقدة، مع حماية أداء استعلامات القراءة بنسبة 100%:

### 1. الفرز اللحظي ونمط الصندوق الصادر (Threshold Routing & Transactional Outbox):
* **الأشجار الفرعية الصغيرة ($\le 500$ عقدة):** تُحذف متزامنة في نفس المعاملة عبر الـ Trigger في أقل من $5\text{ ms}$.
* **الأشجار الكبرى ($> 500$ عقدة):** تكتفي قاعدة البيانات بحذف العقدة الجذر فوراً، وتُدرج سجلاً في جدول **`pending_tree_operations`** في نفس المعاملة دون استخدام `pg_notify` المعرض لفقدان الرسائل.

### 2. تجريد القراءة صفرية التكلفة (Zero-Cost Read Abstraction):
* **حظر أغطية الاستعلام الهرمية:** يُحظر دستورياً استخدام أية أغطية استعلام هرمية (`AncestorSoftDeleteScope` أو GiST Self-Joins) على استعلامات القراءة العادية لنموذج `ContentNode` أو `MatnNode`.
* يعتمد النظام حصراً على الـ Trigger والتحديث المتسلسل للـ Outbox مدعوماً بقيد `deleted_at IS NULL` الافتراضي في Laravel؛ وبذلك تُسترجع العقد المفردة بسرعة البرق ($O(1)$ Primary Key Scan) بتكلفة حاسوبية صفرية.

### 3. معالج الصندوق الصادر عبر تجزئة CTE المحمية من الأقفال (PostgreSQL CTE Batch Worker):
تُعالج المهمة الخلفية دفعات الشجرة عبر Common Table Expression مدعومة بـ **`FOR UPDATE SKIP LOCKED`** لضمان التشغيل المتوازي الآمن ومنع الـ Deadlocks:

```php
// معالج دفعات الشجرة بالصندوق الصادر (ProcessPendingTreeOperationsJob.php)
namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Support\Facades\DB;
use Throwable;

class ProcessPendingTreeOperationsJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $uniqueFor = 300; // قفل ذري يمنع تزامن عاملين على نفس الأصل لمدة 5 دقائق
    public string $entityType;
    public string $entityId;

    public function __construct(string $entityType = "", string $entityId = "")
    {
        $this->entityType = $entityType;
        $this->entityId = $entityId;
    }

    public function uniqueId(): string
    {
        return $this->entityType . ":" . $this->entityId;
    }

    public function handle(): void
    {
        $pendingOps = DB::table("pending_tree_operations")
            ->where("status", "pending")
            ->orderBy("created_at", "asc")
            ->limit(10)
            ->get();

        foreach ($pendingOps as $op) {
            DB::table("pending_tree_operations")->where("id", $op->id)->update(["status" => "processing"]);

            try {
                do {
                    if ($op->operation === "soft_delete") {
                        // معالجة دفعات الحذف الناعم للأشجار الكبرى
                        $sql = "
                            WITH batch AS (
                                SELECT id FROM content_nodes
                                WHERE entity_type = ? 
                                  AND entity_id = ? 
                                  AND path <@ ?::ltree 
                                  AND deleted_at IS NULL
                                LIMIT 5000
                                FOR UPDATE SKIP LOCKED
                            )
                            UPDATE content_nodes
                            SET deleted_at = ?
                            WHERE id IN (SELECT id FROM batch)
                        ";
                        $affected = DB::update($sql, [
                            $op->entity_type, 
                            $op->entity_id, 
                            $op->root_path, 
                            $op->deleted_at
                        ]);
                    } elseif ($op->operation === "restore") {
                        // معالجة دفعات الاسترجاع للأشجار الكبرى مع المطابقة الصارمة للختم الزمني
                        $sql = "
                            WITH batch AS (
                                SELECT id FROM content_nodes
                                WHERE entity_type = ? 
                                  AND entity_id = ? 
                                  AND path <@ ?::ltree 
                                  AND deleted_at = ?
                                LIMIT 5000
                                FOR UPDATE SKIP LOCKED
                            )
                            UPDATE content_nodes
                            SET deleted_at = NULL
                            WHERE id IN (SELECT id FROM batch)
                        ";
                        $affected = DB::update($sql, [
                            $op->entity_type, 
                            $op->entity_id, 
                            $op->root_path, 
                            $op->deleted_at
                        ]);
                    } else {
                        $affected = 0;
                    }

                } while ($affected > 0);

                DB::table("pending_tree_operations")->where("id", $op->id)->update([
                    "status"       => "completed",
                    "processed_at" => now(),
                ]);
            } catch (Throwable $e) {
                DB::table("pending_tree_operations")->where("id", $op->id)->update([
                    "status"     => "failed",
                    "last_error" => $e->getMessage(),
                ]);
                report($e);
            }
        }
    }
}
```

---

## 📋 9. جدول استدراك الجزء الرابع: الاستوديو ومحرك التجزئة الجراحية (الأسطر 1127 – 1490)

| # | الخلل | بيان الخلل | التصحيح | الخطوة العملية |
| :---: | :--- | :--- | :--- | :--- |
| 1 | **الأسطر (1129 – 1134):**<br>المبحث 4.1 [بيئة العمل التفاعلية الحية `Technologies/Studio`]. | خلو بيئات الاستوديو من التوصيف الهندسي لـ **"وضع الشروح المقارنة للمتون" (Comparative Commentary Mode)** وعارض "المصحف وعلوم التفسير"، واقتصار الاستوديو على المحرر الفردي، ومشغل الوسائط، وعارض المخطوطات. | إضافة بيئتين تشغيليتين سياديتين للاستوديو:<br>1. **وضع الشروح المقارنة المتزامنة للمتون (Comparative Commentary Mode):** واجهة متعددة الأعمدة ترتكز على جملة/بيت المتن من `matn_nodes`، وتصطف حولها شروحات الأئمة للمقارنة والتحقيق.<br>2. **شاشة علوم القرآن والتفسير:** عارض الآيات بالرسمين مع ربط التفاسير المتزامنة. | توسيع المبحث 4.1 بإضافة بيئة الشروح المقارنة المتزامنة للمتون وعارض علوم القرآن والتفاسير. |
| 2 | **الأسطر (1135 – 1143):**<br>المبحث 4.2 [محرك التجميع والتجزئة الجراحية]. | قصر منطق محرك التجميع والتجزئة الجراحية على جدول `content_nodes` فقط، وإغفال بيان كيفية قراءة وحفظ وتجميع عُقد `matn_nodes` عبر العقد الموحد دون كسر حدود الجمل التأسيسية. | النص الصريح على خضوع عُقد `matn_nodes` لنفس محرك التجميع والتجزئة الجراحية عبر **العقد البرمجي الموحد**؛ بحيث يُجمّع المتن مع شروحه بسلاسة في مساحة المحرر، وتُحفظ الشروح في مستودع `commentaries JSONB` أو حواشي المتن دون تشويه البنية الذرية للمتن. | تعديل البند 2 في المبحث 4.2 لبيان ميكانيكا حفظ وتجميع عُقد `matn_nodes` التزامنية. |
| 3 | **الأسطر (1211 – 1216):**<br>المبحث 4.3 [نمط الإسقاط البياني للروابط لحظة الحفظ Save Hook]. | إطلاق أمر إسقاط كافة روابط الـ AST في جدول `knowledge_links` دون استثناء، مما يفتح ثغرة برمجية لإسقاط شروحات المتون في جدول الروابط وتفجيره بملايين الأسطر. | تقييد خطاف الحفظ بـ **فرز الروابط الدلالية**؛ بحيث تُستثنى شروحات المتون وتُسقط في حقل `commentaries JSONB` بجدول `matn_nodes`، بينما يُقصر جدول `knowledge_links` على الروابط المتصالبة الكبرى بين الأصول. | إلحاق استثناء صريح في المبحث 4.3 يوجه مسار حفظ الشروح إلى `matn_nodes` ويحمي `knowledge_links` من التضخم. |
| 4 | **السطر 1225:**<br>المبحث 4.5 [بروتوكول التزامن وعزل أقفال الاستوديو `studio_locks`]. | قصر إدارة أقفال التزامن اللحظية في Redis على عُقد `content_nodes` (`content_node:{id}:lock`)، وإغفال عُقد `matn_nodes`؛ في حين أن حماية المتن التأسيسي وشروحه من تصادم المحققين المتزامن أشد خطورة. | تعميم بروتوكول القفل اللحظي وعزل MVCC ليشمل عُقد المتون (`matn_node:{id}:lock`) بنفس مهلة الـ 45 ثانية وجدول `UNLOGGED studio_locks` لحماية عمل المحققين على المتون والشروح. | تعديل صيغة مفتاح القفل وشرحه في السطر 1225 ليعتمد على بادئة العقد الموحد مستوعباً `matn_node`. |

---

# 🏛️ 10. الصياغة التنفيذية المقترحة: سجل القرارات المعمارية السيادية (الجزء الخامس - الأسطر 1491 – 1562)

## الميثاق الدستوري لسجل القرارات المعمارية السيادية (The Sovereign ADR Canon)
يُمثّل هذا السجل المرجع التشريعي والهندسي الأعلى لمنصة **Entity Digital Library**. تُعد جميع القرارات المدونة أدناه ملزمة برمجياً ومعمارياً لجميع فرق التطوير، ولا يجوز نقض أي قرار أو تجاوزه في أي طبقة من طبقات النظام (قاعدة البيانات، الخدمات، أو واجهات الاستوديو) إلا بوثيقة استدراك دستورية رسمية مماثلة.

---

### ADR-001: اعتماد الجدول الموحد السيادي (`content_nodes`) مع استثناء السجلات المعيارية الحاكمة وإلزام العقد الموحد
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً (Accepted & Enforced).
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  تنوعت وسائط المحتوى في المنصة بين الكتب المطبوعة، والمخطوطات التراثية، والتسجيلات الصوتية، والمرئيات. كان الاتجاه التقليدي يميل إلى تفريخ جداول فرعية مساعدة لكل وسيط (مثل `manuscript_folios` للمخطوطات، و `media_segments` للوسائط)، مما أدى تاريخياً إلى انفجار في استعلامات الربط (Polymorphic JOINs)، وبطء شديد في بناء شجرة الفهرس، وازدواجية خانقة في نماذج Laravel ومكونات واجهة الاستوديو. ومن جهة أخرى، فإن محاولة حشر كافة النصوص التراثية التأسيسية كالمصحف الشريف ومتون التراث الكبرى في جدول المحتوى التشغيلي العام تؤدي إلى تجريدها من خصوصيتها العلمية وقدسيتها وضوابطها الدقيقة.
* **القرار المعماري السيادي (Sovereign Decision):**
  1. اعتماد جدول `content_nodes` كجدول موحد سيادي لكافة الكيانات التشغيلية التابعة لحوامل الأصول الرقمية الأربعة (`Book`, `Manuscript`, `Audio`, `Video`)، مع دمج الأعمدة المادية الحرجة صراحة في بنيته (`folio_number`, `folio_side`, `start_ms`, `end_ms`).
  2. **استثناء سيادي دستوري:** استثناء "السجلات المعيارية الحاكمة" (Canonical Registries) التأسيسية وحفظها في جداول مستقلة ومحصنة:
     * المصحف الشريف: جدولي `quran_surahs` و `quran_ayahs`.
     * متون التراث التأسيسية: جدول `matn_nodes` (مع مستودع شروحها المدمج `commentaries JSONB`).
  3. **إلزام العقد البرمجي الموحد:** إلزام كل من `content_nodes`، و `quran_ayahs`، و `matn_nodes` بالامتثال الصارم لميثاق **العقد البرمجي الموحد (`INodeContract`)**، مما يمنحها هوية موحدة، وعنونة كونية URN قياسية، ولحاء دلالياً متطابقاً في كامل طبقات المنصة والاستوديو.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * تحقيق سرعة استعلامية فائقة للفهارس الشجرية B-Tree المباشرة (1 – 2ms).
  * تمكين قيود الفحص الصارمة (`CHECK Constraints`) على مستوى محرك قاعدة البيانات لمنع تداخل حقول المخطوطات مع حقول الصوتيات.
  * صيانة قدسية وضبط النص القرآني ومتون التراث التأسيسية في جداول معيارية محصنة ضد التعديلات والمسودات التحريرية العابرة.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * يُحظر حظراً باتاً إنشاء جداول فرعية جديدة لحوامل المحتوى التشغيلي.
  * يُحظر تكسير أو إدراج آيات القرآن الكريم أو جمل المتون التأسيسية كعقد في `content_nodes`.
  * تلتزم كافة الخدمات البرمجية بالتعامل مع العقد عبر واجهة `INodeContract`.

---

### ADR-002: اعتماد عتبة التفكيك الهيكلي والنقل الذري للشجرة الفرعية (Decomposition & Subtree Migration)
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً، ومُنفذ ومُتحقق في المرحلة B2 (Accepted, Enforced & Verified — B2).
* **مرجع التنفيذ:** تريجرات `content_nodes` لـ `path/depth/is_leaf`، وحراسة `parent_id`، ودالة `move_content_node()`، وقيد `path NOT NULL` و`CHECK (depth = nlevel(path) - 1)`.
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  يؤدي تفكيك المصنفات إلى مستوى الفقرات والجمل كصفوف مستقلة في جداول المحتوى إلى انفجار غير مبرر في حجم قاعدة البيانات بمئات ملايين الأسطر، مما يشل فهارس الشجرة الهرمية ويدمر كفاءة الاستعلامات. علاوة على ذلك، فإن عمليات نقل الفروع والشُّعب داخل شجرة المصنف عبر تحديث مباشر لحقل `parent_id` (Direct UPDATE) تتسبب في كارثة انفصال مسارات الأبناء (Subtree Orphan Trap)، حيث يفقد الأبناء مسارهم الصحيح في امتداد `ltree`.
* **القرار المعماري السيادي (Sovereign Decision):**
  1. حصر أسطر قاعدة البيانات في العقد الهيكلية المنظومة الحاكمة (حتى مستوى: الفصل، اللوحة، المشهد، المقطع المعياري)، وتفويض ما دون ذلك من نصوص وفقرات ليكون نسيجاً داخلياً موحداً في حقل `content_json` بتنسيق Tiptap AST المنظم. يُستثنى من ذلك حصراً: **متون التراث التأسيسية في `matn_nodes`** حيث تحتفظ بحبيبيتها التأسيسية (جملة/بيت) لأغراض الاستدلال المقارن وتعدد الشروح.
  2. **حظر قطعي:** يُحظر حظراً مطلقاً تعديل `parent_id` لأي عقدة عبر أمر `UPDATE` مباشر في الكود البرمجي.
  3. إلزام طبقة الخدمات باستدعاء الإجراء المخزن السيادي `move_content_node()` الذي يتكفل بنقل العقدة وإعادة حساب مسارات الشجرة التابعة بالكامل ذرياً عبر دوال `subpath()` و `nlevel()`، مع التحقق المسبق من `v_new_path != v_old_path` لمنع الانفجار التحديثي الكاذب للفروع وتوليد Dead Tuples عديمة الجدوى.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * الحفاظ على رشاقة الفهارس الهرمية وحصر الأشجار في حدودها المنطقية المعمارية.
  * ضمان السلامة البنيوية للشجرة (Structural Consistency) بنسبة 100% ومنع حدوث أي شتات في مسارات الأسلاف والأبناء.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * تتولى واجهة الاستوديو تجزئة وعرض الكتل الداخلية ديناميكياً دون الحاجة لتوليد صفوف في قاعدة البيانات.
  * أي عملية إعادة ترتيب أو سحب وإفلات في واجهات العرض يجب أن تعبر حصراً من خلال خدمة `move_content_node()`.

---

### ADR-003: اعتماد جدول شبكة المعرفة الموحد (`knowledge_links`) وتوسيع الأطراف البوليمورفية
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً (Accepted & Enforced).
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  وجود جداول متعددة للعلاقات (مثل `node_links` للعقد، و `entity_relations` للكيانات الكبرى) يتسبب في تشتت العلاقات البيانية، واستحالة بناء استعلامات مسار معرفي موحدة، ويجبر النظام على تنفيذ استعلامات متداخلة ومعقدة لاستكشاف الروابط الدلالية بين أجزاء المكتبة الرقمية.
* **القرار المعماري السيادي (Sovereign Decision):**
  1. دمج وإلغاء كافة جداول العلاقات البينية وحصرها في جدول سيادي موحد هو `knowledge_links`.
  2. توسيع الأطراف البوليمورفية (`source_type`, `source_id`, `target_type`, `target_id`) لتستوعب كافة مكونات المنصة:
     * الأصول الكبرى الأربعة (`Book`, `Manuscript`, `Audio`, `Video`).
     * عُقد المحتوى التشغيلي (`ContentNode`).
     * السجلات المعيارية الحاكمة (`QuranAyah`, `MatnNode`).
  3. دعم الربط الميكروي الدقيق على مستوى الذرات والفقرات الداخلية من خلال عمودي `source_anchor_id` و `target_anchor_id`.
  4. استبدال قيد التفرد الصريح بجدول الروابط بفهرس تفرد جزئي (`NULLS NOT DISTINCT WHERE deleted_at IS NULL`) لمنع انهيار إعادة الربط بعد الحذف الناعم.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * تمكين استعلامات مسارات المعرفة وشبكات الأنساب البيانية من خلال استعلام تكراري واحد موحد (Recursive CTE).
  * إتاحة الربط الدلالي العابر للأصول (مثال: ربط مقطع صوتي مباشرة ببيت شعر في متن مخطوط أو بآية قرآنية).
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * تُبنى خدمات الرسم البياني واستكشاف الروابط المعرفية بالكامل على جدول `knowledge_links`.
  * تلتزم كافة واجهات الربط بتقديم المعرّف الكوني URN لضمان دقة الاستهداف.

---

### ADR-004: اعتماد نمط الإسقاط البياني للروابط والفرز الدلالي للحواف (Materialized Graph Projection)
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً (Accepted & Enforced).
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  إلزام المحققين بإدخال الروابط يدوياً في شاشات منفصلة يعطل انسيابية التحرير؛ وفي المقابل، فإن تخزين الروابط فقط داخل نصوص الـ HTML أو Tiptap JSON يحجبها عن محرك الاستعلامات البيانية ويجعل استخراجها في غاية البطء والتعقيد. كما أن إسقاط كافة الروابط عشوائياً في جدول شبكة المعرفة يؤدي إلى إغراق الجدول بملايين الشروح الميكروية الهامشية.
* **القرار المعماري السيادي (Sovereign Decision):**
  1. كتابة وتحديد الروابط المعرفية كـ Inline Marks داخل محرر الاستوديو ضمن شجرة Tiptap AST في المتن.
  2. تفعيل **خطاف الحفظ السيادي الموجه (Save Hook with Semantic Edge Routing)** لحظة حفظ العقدة:
     * فرز الروابط دلالياً: تُفرز وتُستثنى الشروح والتعليقات الميكروية التراثية وتُسقط موضعياً في حقل `commentaries JSONB` بجدول `matn_nodes` أو العقد الشارحة.
     * إسقاط الروابط المعرفية الفوقية الكبرى (اقتباس، استدلال، مقارنة نقدية، سند) آلياً في جدول `knowledge_links`.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * الجمع الكامل بين تجربة الكتابة والتحقيق الانسيابية الفائقة، وبين الفهرسة والتحليل البياني الفوري في قاعدة البيانات.
  * حماية شبكة المعرفة من التضخم الملاييني للشروح الميكروية والحفاظ على خفة وسرعة استعلامات الـ Graph.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * يُمنع التعديل اليدوي المباشر على جدول `knowledge_links` للروابط المنبثقة من النصوص؛ النص هو المصدر الأصيل للحقيقة (Single Source of Truth).

---

### ADR-005: سياسة حفظ المراجعات الكبرى ومكافحة التكرار بالبصمة (Milestone Versioning & Hash Deduplication)
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً، ومُنفذ ومُتحقق في المرحلة B4 مع تعديل نطاق الـ dedupe (Accepted, Enforced & Verified — B4).
* **مرجع التنفيذ:** `NodeRevisionService` يمنع التكرار مقابل آخر مراجعة فقط، وفهرس `idx_node_revisions_hash` غير الفريد على `(node_type, node_id, content_hash)`؛ والفهرس الفريد الشامل `uq_node_revisions_hash` أُزيل.
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  توليد سجل مراجعة تاريخية عند كل نبضة حفظ تلقائي (Auto-save) في الاستوديو يؤدي إلى تضخم كارثي لجدول `node_revisions` بملايين السجلات المتطابقة أو شبه المتطابقة، مما يستنزف سعة التخزين ويعطل عمليات التدقيق والمقارنة التاريخية.
* **القرار المعماري السيادي (Sovereign Decision):**
  1. إلغاء توليد المراجعات التاريخية في الحفظ التلقائي العابر في مساحات العمل.
  2. قصر إنشاء السجلات في جدول `node_revisions` على:
     * نقاط الحفظ الكبرى المعتمدة يدوياً من المحقق (Manual Milestones).
     * عمليات النشر والاعتماد النهائي (Publishing Releases).
     * التغييرات الهيكلية الكبرى كالانشطار والدمج.
  3. التحقق الإجباري الحتمي من بصمة المحتوى `content_hash (SHA-256)`؛ بحيث يُمنع منعاً باتاً تسجيل أي مراجعة إذا كانت البصمة مطابقة لآخر مراجعة محفوظة.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * منع استنزاف موارد التخزين وتفادي تخزين جيجابايتات من البيانات المكررة عديمة القيمة.
  * تسهيل وتسريع عملية مقارنة النسخ (Diffing) بين المراجعات الكبرى للمصنف.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * توفر واجهة الاستوديو زراً صريحاً لاعتماد نقطة حفظ كبرى مع إمكانية كتابة بيان التغيير (`change_summary`).

---

### ADR-006: التجزئة الجراحية عبر شجرة الكائنات وتجريد التعابير النمطية (AST Tree Traversal vs Regex)
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً (Accepted & Enforced).
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  استخدام التعابير النمطية (Regex) أو معالجة النصوص المجردة لتجزئة المحتوى المركب أو استخراج الفقرات والروابط يؤدي حتماً إلى كسر الوسوم المتداخلة، وتلف البيانات الدلالية، وسقوط المحتوى في حالات شاذة (Edge Cases) يصعب التنبؤ بها.
* **القرار المعماري السيادي (Sovereign Decision):**
  1. **حظر قطعي:** يُحظر حظراً تاماً استخدام Regex لتجزئة أو دمج أو تجميع نصوص المحتوى في الاستوديو أو في طبقة الخدمات الخلفية.
  2. اعتماد خوارزميات الاجتياز البنيوي الصارم لشجرة الكائنات (JSON Abstract Syntax Tree - AST) الخاصة بمحرر Tiptap.
  3. تتم كافة عمليات الانشطار، والدمج، والقص، واللصق، واستخراج المعرفات والروابط عبر معالجة كتل العقد (Block Nodes) ككائنات برمجية مستقلة ومحصنة.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * ضمان سلامة بنية البيانات بنسبة 100% وخلوها التام من وسوم الـ HTML المكسورة أو التراكيب الناقصة.
  * المحافظة التامة على سمات الذرات والعناوين الميكروية (`block_id`) أثناء النقل والتحويل.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * تطوير كافة أدوات المعالجة النصية كـ AST Transformers ومحللات بنيوية منظومة.

---

### ADR-007: حوكمة الحواف البوليمورفية ومكافحة فخ الـ Global Scope (Polymorphic Edge Lifecycle Integrity)
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً (Accepted & Enforced).
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  لا تدعم محركات قواعد البيانات العلائقية (بما فيها PostgreSQL) مفاتيح أجنبية حقيقية (`FOREIGN KEY`) على الأعمدة البوليمورفية المتغيرة (`source_type`, `source_id`). هذا الغياب يؤدي إلى نشوء حواف يتيمة (Orphan Edges) عند حذف الكيان الأصلي، أو يجبر المطورين على كتابة شروط استبعاد متداخلة معقدة (Global Scopes مع 10 شروط Anti-Join) تدمر أداء التحليلات والشبكة البيانية في الاستعلامات المليونية.
* **القرار المعماري السيادي (Sovereign Decision):**
  1. تزويد جدول `knowledge_links` بعمود `deleted_at` مع فهرس جزئي سريع (`idx_kl_active`).
  2. تسجيل **مراقب دورة حياة سيادي موحد (`EntityLifecycleObserver`)** على كافة نماذج الأصول الأربعة (`Book`, `Manuscript`, `Audio`, `Video`)، وعُقد المحتوى (`ContentNode`)، والسجلات المعيارية (`QuranAyah`, `MatnNode`).
  3. يتكفل المراقب بتنفيذ حذف تسلسلي آلي للروابط عند حذف الأصل أو العقدة (حذف ناعم متزامن، أو حذف فيزيائي نهائي عبر `forceDelete()`).
  4. حظر كتابة أي Anti-Joins في استعلامات القراءة، وحصر شرط التحقق في شرط مباشر وفائق السرعة: `WHERE deleted_at IS NULL`.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * استئصال فخ الاستعلامات البوليمورفية المتداخلة وضمان بقاء زمن استعلام الشبكة البيانية في حدود الميلي ثانية.
  * سد الفجوة الهندسية لغياب الـ Foreign Keys البوليمورفية برمجياً وبشكل قطعي.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * تلتزم كافة النماذج الجديدة في المنصة بالتسجيل الفوري في `EntityLifecycleObserver`.

---

### ADR-008: محرك البحث العربي المزدوج (Dual-Tier Arabic Search Architecture)
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً (Accepted & Enforced).
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  يقف المطور أمام معضلة: محرك PostgreSQL الداخلي سريع جداً ومدمج ولكنه قاصر عن الاشتقاق الصرفي العربي المتقدم (Morphological Stemming) واستخراج الجذور الثلاثية؛ بينما الاعتماد الكلي على محركات بحث خارجية (مثل Meilisearch أو Elasticsearch) يُعقّد البنية التحتية، ويتطلب خطوط مزامنة دائمة، ويفتقر إلى الضمانات المعاملاتية الصارمة (ACID) عند البحث المتطابق المباشر في الاستوديو.
* **القرار المعماري السيادي (Sovereign Decision):**
  اعتماد معمارية بحث ثنائية الطبقات متكاملة:
  1. **الطبقة الأولى (In-Database Strict Search):** دالة سيادية `normalize_arabic_text()` مدمجة في PostgreSQL مع فهارس GIN النصية، مخصصة للبحث النصي المتطابق، والبحث المطبعي (تجريد التشكيل، توحيد الألفات والهمزات والياءات)، وتعمل بزمن استجابة $O(1)$ فائق السرعة للمعاملات اللحظية ومحرر الاستوديو.
  2. **الطبقة الثانية (Morphological Root Search):** محرك بحث خارجي متقدم (Meilisearch / Elasticsearch) مدعوم بمحلل صرفي عربي (Khoja/ISRI Stemmer) لمعالجة البحث الاشتقاقي، واستخراج الجذور، والترادف الدلالي للباحثين عبر البوابة العامة.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * الجمع بين موثوقية وسرعة قاعدة البيانات الصارمة في العمليات التحريرية، وبين المرونة والذكاء اللغوي الصرفي في البحث الاستكشافي المفتوح.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * تُجرى عمليات البحث داخل الاستوديو وفهارس الأصول حصراً عبر الطبقة الأولى لضمان رؤية التعديلات غير المفهرسة خارجياً فوراً.

---

### ADR-009: عزل أقفال التزامن عن دورة حياة MVCC (Zero-MVCC Studio Locking)
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً، ومُنفذ ومُتحقق في المرحلة B3 (Accepted, Enforced & Verified — B3).
* **مرجع التنفيذ:** لا أعمدة قفل في `content_nodes` أو `matn_nodes`؛ الأقفال في جدول `studio_locks` من نوع `UNLOGGED` حصراً. طبقة Redis غير مفعلة في التنفيذ الحالي، والاعتماد على PostgreSQL مباشرة.
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  إدارة أقفال التحرير التزامني عبر حقول مضافة في جدول `content_nodes` (مثل `locked_by`, `locked_at`) مع إرسال نبضات تجديد القفل (Heartbeats) كل 30 ثانية من واجهات المحققين، يؤدي إلى توليد ملايين النسخ الميتة من الصفوف (Dead Tuples) يومياً في محرك PostgreSQL، مما يفجر حجم الجداول على القرص، ويستنزف موارد المعالج في عمليات Autovacuum مستمرة، ويعطل الذاكرة التخزينية المؤقتة.
* **القرار المعماري السيادي (Sovereign Decision):**
  1. **حظر قطعي:** يُحظر حظراً تاماً وضع أي حقول خاصة بالأقفال التحريرية العابرة داخل جداول المحتوى (`content_nodes`, `matn_nodes`).
  2. إدارة الأقفال اللحظية كأقفال مؤقتة مشتقة حصراً عبر:
     * **الخط الأول:** خادم Redis فائق السرعة مع مفاتيح ذات صلاحية محددة زمنياً (TTL مدتها 45 ثانية تتجدد بنبضة الاستوديو).
     * **الخط الثاني (قاعدة البيانات):** جدول سيادي مستقل من نوع `UNLOGGED` باسم `studio_locks` خالٍ تماماً من سجلات المعاملات الثقيلة (WAL Logging) ولا يتأثر بـ MVCC الجداول الأصلية.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * الحفاظ على نقاء وثبات جداول المحتوى ومنع انتفاخها بالـ Dead Tuples.
  * تحرير قاعدة البيانات من ضريبة النبضات المتزامنة لمئات المحققين في نفس اللحظة.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * تحرير القفل آلياً فور انقطاع اتصال المحقق أو إغلاقه للمتصفح بانتهاء الـ TTL دون الحاجة لأي تدخل صيانة يدوي.

---

### ADR-010: التمييز بين التسلسل التشغيلي وقيد الإيداع الأرشيفي (Serial Sequence vs Archival Accession)
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً (Accepted & Enforced).
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  المطالبة بترقيم تسلسلي صلب غير منقطع (Gapless Sequence) للأصول والعقد يتطلب قفل الصفوف أو الجداول حصرياً (`SELECT FOR UPDATE`) عند كل عملية إدراج، مما يشل التوازي ويدمر قدرة المنصة على استيعاب عمليات الإدخال المتزامنة؛ بينما الاعتماد الأعمى على Sequences قد يترك فجوات رقمية ترفضها بعض معايير الإيداع الأرشيفي والتوثيق القانوني.
* **القرار المعماري السيادي (Sovereign Decision):**
  الفصل الهندسي الصارم بين مفهومين:
  1. **التسلسل التشغيلي الداخلي (`serial_number BIGSERIAL`):** يُعتمد لكافة الكيانات والأصول كمعرف ترتيبي عالي الأداء لا يضمن خلوه من الفجوات عند التراجع عن المعاملات (Rollback) أو الحذف.
  2. **رقم الإيداع الأرشيفي الحاكم (Archival Accession Number):** يُفوض عند الاشتراط الأرشيفي أو القانوني الصارم إلى جدول ترقيم مستقل ومعزول، يُدار بإجراء ذري محكم يضمن عدم وجود أي فجوة رقمية، ويُولد حصراً عند نقطة الاعتماد النهائي للأصل (Archival Deposition Milestone).
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * الجمع بين الأداء الفائق لمعاملات الإدخال اليومية، وبين الصرامة الأرشيفية القانونية المعتمدة عالمياً.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * لا يجوز استخدام أرقام الإيداع الأرشيفي كمعرفات أساسية في الربط الداخلي بين الجداول.

---

### ADR-011: التحصين الشامل للحذف الناعم بالأشجار المليارية (Session Flag Cascading Trigger & Threshold Routing)
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً، ومُنفذ ومُتحقق في المرحلة B2 (Accepted, Enforced & Verified — B2).
* **مرجع التنفيذ:** تريجر الكاسكيد المحمي بـ `entity.cascade_in_progress`، وفرز عتبة 500 عقدة إلى `pending_tree_operations`، وعامل المعالجة `fn_process_pending_tree_operations_batch()`.
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  تطبيق الحذف الناعم على عقدة أب في شجرة هرمية عملاقة يتطلب حذف كافة الفروع التابعة تسلسلياً. محاولة تنفيذ ذلك عبر دوال تكرارية بسيطة تتسبب في انهيار المعاملة عند وجود تريجرات تدقيق خارجية (Audit Triggers)، أو تؤدي إلى فقدان الإشعارات عند تجاوز حدود `pg_notify` في الأشجار الضخمة. كما أن استرجاع الشجرة بعد الحذف قد يتسبب في إحياء عقد فرعية كان قد تم حذفها عمداً قبل حذف الأب.
* **القرار المعماري السيادي (Sovereign Decision):**
  1. ضبط قيد `parent_id` على: `ON DELETE NO ACTION DEFERRABLE INITIALLY DEFERRED`.
  2. حماية سريان الحذف الناعم بتريجر ذري محمي بـ **علم المعاملة المحلي** `current_setting('entity.cascade_in_progress')` لمنع استدعاء التريجرات التكرارية المعطلة.
  3. **فرز العتبة الصريح (Threshold Routing):**
     * إذا كان عدد العقد التابعة للفرع $\le 500$ عقدة: يُنفذ الحذف الناعم ذرياً وبلحظته داخل نفس المعاملة.
     * إذا تجاوز الفرع عتبة الـ 500 عقدة: يُلزم التريجر بتسجيل العملية فوراً في جدول الصندوق الصادر المعاملاتي `pending_tree_operations` كبديل قطعي لـ `pg_notify` لمعالجتها خلفياً بالدفعات.
  4. تسجيل الختم الزمني للحذف بدقة الميكروثانية (`TIMESTAMPTZ(6)`)، مع اشتراط مطابقة الختم التامة عند الاسترجاع لضمان عدم إحياء العقد المحذوفة سابقاً بإرادة مستقلة.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * ضمان استقرار خادم قاعدة البيانات ومنع تجمد الجلسات عند حذف فروع تحوي مئات الآلاف من العقد.
  * سلامة ونزاهة البيانات التاريخية عند استرجاع الفروع التالفة.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * يُدار الحذف في الأشجار الضخمة عبر عمال المعالجة الخلفية المستندين إلى الصندوق الصادر.

---

### ADR-012: مواءمة شبكة المعرفة وتتبع أنساب الذرات المحمي من الحلقات (Block Lineage Reconciliation)
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً (Accepted & Enforced).
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  عندما يقوم المحقق في الاستوديو بانشطار فقرة أو دمج عدة فقرات تحتوي على روابط معرفية دقيقة مربوطة بمعرف الذرة (`anchor_id`)، تصبح تلك الروابط فجأة تشير إلى ذرات معدومة (Broken Deep Links)، مما يدمر الشبكة المعرفية. كما أن تسجيل أنساب الذرات المنشطرة والمدمجة قد يقع في فخ الحلقات اللانهائية المتبادلة (Cyclic Graph Pit) عند التعديلات المتكررة.
* **القرار المعماري السيادي (Sovereign Decision):**
  1. تأسيس جدول سيادي لأنساب الذرات باسم `block_lineage` محصن بقيد فريد مركب وفهرس عكسي جزئي `idx_block_lineage_reverse`.
  2. غرس محفز وقائي `trg_prevent_cyclic_block_lineage` يمنع منعاً باتاً نشوء أي علاقة نسب تكرارية أو دائرية عند حفظ الكتل.
  3. غرس محفز مواءمة آلي `trg_auto_reconcile_knowledge_links` يتكفل بتحويل وتحديث الروابط المعرفية العميقة فور حدوث انشطار أو دمج للكتل، مع الحفاظ على تسلسل النسب للأغراض الأرشيفية.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * القضاء التام والمطلق على ظاهرة الروابط المعرفية الميتة (Zero Broken Deep Links) في كامل المنصة.
  * حماية النظام ومحركات البحث البياني من التوقف المفاجئ الناتج عن حلقات الاستعلام اللانهائية.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * تلتزم واجهة الاستوديو بتمرير بيانات مصفوفة النسب (`lineage_payload`) ضمن حمولة الحفظ عند إجراء أي انشطار أو دمج للكتل.

---

### ADR-013: أقفال الاستوديو ذاتية الشفاء وتجريد أقفال الاستشارة 64-بت (64-Bit Advisory Locks & Self-Healing)
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً، ومُنفذ ومُتحقق في المرحلة B3 (Accepted, Enforced & Verified — B3).
* **مرجع التنفيذ:** `StudioLockService` يدير صفوف `studio_locks` بـ `lockForUpdate` مع TTL 45 ثانية ونبضة 30 ثانية وإعادة حيازة بعد الانتهاء؛ و`fn_generate_entity_lock_key()` تعتمد `hashtextextended` للأقفال الاستشارية في عمليات الشجرة.
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  استخدام دالة `hashtext()` لتوليد مفاتيح الأقفال الاستشارية (Advisory Locks) في PostgreSQL يعتمد على مخرجات 32-بت، مما يرفع احتمالية تصادم المفاتيح (Hash Collision) بين أصول غير مترابطة ويؤدي إلى تجمد تحرير مستند لا علاقة له بالمستند المقفول. بالإضافة إلى ذلك، فإن جداول `UNLOGGED` في PostgreSQL تحظر تعريف مفاتيح أجنبية (`FOREIGN KEY`)، مما يهدد ببقاء أقفال يتيمة عند انقطاع الاتصال المفاجئ.
* **القرار المعماري السيادي (Sovereign Decision):**
  1. استبدال دالة التجزئة بدالة سيادية 64-بت `fn_generate_entity_lock_key()` تستخدم `pg_catalog.hashtextextended()` لتصفير احتمالية التصادم نهائياً.
  2. تجريد جدول `studio_locks` من أي قيود مفاتيح أجنبية للامتثال الصارم لقواعد محرك PostgreSQL، مع تعويض ذلك بمهمة تنظيف ذاتي مجدولة `cleanup_orphaned_locks()` كل دقيقة.
  3. تطبيق نمط الشفاء الذاتي (Self-Healing Reacquisition) في طبقة خدمة `StudioLockService` في Laravel؛ بحيث يتمكن المحقق الأصلي من استعادة قفله بسلاسة فور استعادة الاتصال دون أن يفقد صلاحية الكتابة، مع تعميم هذا النمط على كل من عُقد `content_nodes` وعُقد `matn_nodes`.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * منع التعارض غير المبرر بين جلسات التحرير المستقلة.
  * ضمان موثوقية تشغيلية فائقة في بيئات العمل الحية ذات الاتصالات غير المستقرة.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * تلتزم كافة آليات الأقفال البرمجية في المنصة بالاعتماد الحصري على دالة التجزئة 64-بت.

---

### ADR-014: تجريد القراءة صفرية التكلفة ونمط الصندوق الصادر المعاملاتي (Zero-Cost Read & Transactional Outbox)
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً (Accepted & Enforced).
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  تطبيق أغطية الحذف الناعم الهرمية التقليدية في نماذج القراءة (`AncestorSoftDeleteScope`) يفرض على قاعدة البيانات تنفيذ عمليات ربط ذاتية متداخلة (Self-Joins) وفحص أسلاف الشجرة عبر امتداد GiST/ltree عند كل عملية قراءة، مما يدمر زمن الاستجابة في الجداول ذات الملايين من السجلات. كما أن معالجة المهام الخلفية الحساسة كحذف الأشجار العملاقة عبر مجمعات اتصالات PgBouncer في وضعية المعاملات (Transaction Pooling) قد يؤدي إلى تسريب أقفال الجلسات وفشل المعالجة.
* **القرار المعماري السيادي (Sovereign Decision):**
  1. **تجريد القراءة صفرية التكلفة ($O(1)$ Read Abstraction):** إلغاء أغطية الاستعلام الهرمية في نماذج القراءة؛ العقدة المحذوفة ناعماً محذوفة في ذاتها، والاستعلام مجرد فحص مباشر وسريع لفهرس `WHERE deleted_at IS NULL` دون أدنى فحص للأسلاف.
  2. **نمط الصندوق الصادر المعاملاتي (Transactional Outbox Pattern):** تفويض معالجة دفعات الأشجار الهرمية العملاقة (> 500 عقدة) إلى جدول الصندوق الصادر `pending_tree_operations`، ومعالجتها خلفياً عبر Common Table Expression (CTE) ذري ثنائي الاتجاه (`soft_delete` و `restore`) محمي بـ `FOR UPDATE SKIP LOCKED` وواجهة التفريد المعاملاتي `ShouldBeUnique`.
  3. **حماية فضاء الأسماء وتسطيح المسارات:** حماية عناوين الفصول في `node_redirects` بقيد تفرد مركب رباعي الأطراف (`scheme, entity_type, entity_id, old_identifier`) لمنع تصادم الأسماء المستعارة، مع تسطيح سلاسل التحويل واستئصال الحلقات الذاتية دورياً.
  4. تكفل `EntityLifecycleObserver` بالحذف الفيزيائي التام للعلاقات البوليمورفية لحظر الأيتام الشبحية.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * الوصول بأداء قراءة المحتوى إلى السرعة القصوى النظرية الممكنة لمحرك PostgreSQL.
  * ضمان المعالجة الخلفية الآمنة للأشجار دون إجهاد خوادم الويب أو تسريب أقفال الجلسات في بيئات PgBouncer المعقدة.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * خلو نماذج Eloquent البرمجية من أي قيود قراءة هرمية باهظة التكلفة.

---

### ADR-015: اعتماد معمارية السجلات المعيارية الحاكمة وميثاق العقد البرمجي الموحد (The Canonical Registries & Unified Node Contract)
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً (Accepted & Enforced).
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  يمتلك المصحف الشريف قدسية وضوابط لغوية ورسمية صارمة (الرسم العثماني والرسم الإملائي، والترقيم التوقيفي للآيات والسور)، كما تمثل متون التراث التأسيسية العريقة (المنظومات والأراجيز والنصوص النثرية المحكمة) ركائز مرجعية استدلالية ثابتة لقرون من شروح وتحقيقات العلماء. محاولة حشر هذه السجلات التأسيسية كصفوف عادية في جدول `content_nodes` المخصص للكتب المطبوعة والمسودات ومسارات العمل التحريرية يؤدي إلى مخاطر جسيمة:
  1. تجريدها من خصائصها العلمية المتخصصة كحقول الرسمين والتصنيف النظمي.
  2. تعريضها لتقلبات الحذف الناعم والمسودات والأخطاء التحريرية العابرة.
  3. وفي المقابل، فإن عزلها في جداول مستقلة تماماً دون ميثاق واجهات مشترك يؤدي إلى انكسار استوديو التحقيق، واستحالة بناء محرك بحث واستعراض موحد، وعجز شبكة المعرفة عن التعامل معها كعقد أصيلة.
* **القرار المعماري السيادي (Sovereign Decision):**
  1. **تشريع استقلال السجلات المعيارية الحاكمة في جداول سيادية متخصصة ومحصنة:**
     * **سجل المصحف الشريف المعياري:** جدول `quran_surahs` للسور، وجدول `quran_ayahs` للآيات بكامل حقول الرسم العثماني المنقح، والرسم الإملائي، والبيانات التوقيفية.
     * **سجل المتون التراثية المعياري:** جدول `matn_nodes` لجمل ومنظومات المتون التأسيسية، مزوداً بحقول التمييز البنيوي وحقل الشروح المدمجة `commentaries JSONB`.
  2. **سن ميثاق العقد البرمجي الموحد (`Unified Node Contract / INodeContract`):**
     إلزام كافة فئات وعقد المحتوى في المنصة (عقد المحتوى التشغيلي `ContentNode`، آيات القرآن الكريم `QuranAyah`، وعُقد المتون `MatnNode`) بتطبيق واجهة برمجية موحدة تُجرد الاختلافات الفيزيائية وتقدم واجهة دلالية متطابقة:
     ```typescript
     interface INodeContract {
       id: string | number;
       urn: string;                 // e.g., "urn:entity:quran:ayah:2:255" or "urn:entity:matn:alfiyyah:node:1"
       entityType: string;          // "quran" | "matn" | "book" | "manuscript" | "audio" | "video"
       entityId: string | number;
       nodeType: string;            // "ayah" | "verse" | "prose" | "chapter"
       title: string;
       bodyContent: NodeContentPayload;
       treePath: string;            // ltree path e.g., "quran.2.255"
       orderIndex: number;
       semanticMetadata: Record<string, any>;
     }
     ```
  3. **العنونة الكونية القياسية (Universal URN Addressability):**
     تخضع كافة العقد (سواء كانت آية قرآنية، أو بيت شعر في متن، أو فصلاً في كتاب مطبوع، أو لوحة في مخطوط) لنظام عنونة URN موحد يضمن استهدافها الدقيق والمطلق في كامل واجهات الاستوديو وشبكة المعرفة.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * صيانة حرمة وضبط النص القرآني ومتون التراث التأسيسية في بنى بيانات معيارية لا تقبل العبث أو التشويه.
  * تحقيق مبدأ الفصل بين الاهتمامات (Separation of Concerns): عزل الأصول التأسيسية الخالدة عن المحتوى التحريري التشغيلي العابر.
  * تحقيق أعلى درجات التناغم البرمجي عبر تمكين واجهات الاستوديو ومحرك الروابط البيانية من استهلاك أي عقدة في النظام بنفس الطريقة الموحدة دون الحاجة لكتابة كود شرطي مخصص (`if/else`) لكل نوع من أنواع الأصول.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * يُحظر حظراً باتاً إنشاء جداول جديدة للمتون أو المصحف خارج السجلات المعيارية الحاكمة.
  * تلتزم كافة طبقات العرض والخدمات بالتعامل مع العقد من خلال الواجهة الموحدة `INodeContract`.

---

### ADR-016: حظر تفريغ شروح المتون في شبكة المعرفة والفرز الدلالي للحواف (Semantic Edge Routing & Micro-Commentary Bloat Prevention)
* **الحالة (Status):** مُعتمد سيادياً ومُلزم برمجياً (Accepted & Enforced).
* **السياق والمشكلة الهندسية (Context & Problem Statement):**
  تتكون متون التراث الكبرى (مثل ألفية ابن مالك، أو الشاطبية، أو زاد المستقنع) من آلاف الأبيات والجمل المنظومة. ويدور حول البيت الواحد أو اللفظة الواحدة عشرات الشروح المرجعية والحواشي والتعليقات النقدية من أئمة مختلفين عبر القرون. إذا تم التعامل مع كل شرح وتعليق ميكروي كحافة معرفية منفصلة تُسقط في جدول `knowledge_links`، فستواجه المنصة كارثة معمارية:
  1. انفجار حجم جدول `knowledge_links` بمئات الملايين من الحواف الميكروية الهامشية، مما يشل فهارس B-Tree ويعطل استعلامات الـ Graph التكرارية.
  2. اختلاط الحواشي اللفظية الموضعية البسيطة بالروابط المعرفية الاستدلالية الكبرى بين المصنفات، مما يشوه جودة الرسم البياني المعرفي (Knowledge Graph Degradation).
  3. بطء خانق في شاشة الاستوديو عند استدعاء المتن التأسيسي وشروحه المتقابلة.
* **القرار المعماري السيادي (Sovereign Decision):**
  1. **حظر قطعي:** يُحظر حظراً تاماً تفريغ الشروح والحواشي الميكروية التراثية كحواف مستقلة في جدول شبكة المعرفة الموحد `knowledge_links`.
  2. **التخزين الموضعي للشروح (Local Micro-Commentary Storage):**
     * تُخزن الشروح والحواشي الموضعية المتعلقة ببيت أو جملة المتن حصراً داخل مستودع `commentaries JSONB` المدمج في سجل المتن بجدول `matn_nodes`، أو ضمن اللحاء الداخلي للعقدة الشارحة.
     * يحتوي كل شرح في المصفوفة على معرف الشارح، واسم المصنف الشارح، ونص الشرح بصيغة AST، والوسم الدلالي، والختم الزمني.
  3. **قصر `knowledge_links` على الحواف المعرفية الفوقية الكبرى (Macro-Semantic Edges):**
     يُقتصر جدول `knowledge_links` حصراً على الروابط العلمية البينية الكبرى بين المصنفات، مثل:
     * الاقتباس النصي الصريح بين الكتب والمؤلفات.
     * الاستدلال الفقهي والأصولي بالآيات والأحاديث.
     * التخريج الإسنادي والمقابلة النقدية بين النسخ الخطية.
     * المعارضات الشعرية والمناظرات العلمية الموثقة.
  4. **الفرز الدلالي الآلي عبر خطاف الحفظ (`Semantic Edge Routing Save Hook`):**
     يتكفل محرك الحفظ في الاستوديو بفرز الروابط أثناء تحليل شجرة AST: فإذا كان الرابط يُمثل شرحاً موضعياً لمتن، يُوجه مباشرة إلى مصفوفة `commentaries JSONB`؛ وإذا كان رابطاً معرفياً فوقياً، يُسقط كحافة في `knowledge_links`.
* **التعليل والبرهان التقني (Rationale & Invariants):**
  * تخفيض حجم وحواف جدول `knowledge_links` بنسبة تفوق 90%، وحمايته من التضخم الملاييني غير المنضبط.
  * تحقيق سرعة خاطفة ($O(1)$) في استدعاء المتن وكافة شروحه المقارنة في واجهة الاستوديو المتزامنة من سجل واحد دون الحاجة لـ JOINs مجهدة.
  * رفع نقاء وجودة شبكة المعرفة البيانية واقتصارها على الروابط العلمية ذات القيمة الاستدلالية العليا.
* **الآثار والتبعات الهندسية (Consequences & Compliance):**
  * تعتمد واجهة "وضع الشروح المقارنة المتزامنة للمتون" في الاستوديو على قراءة مستودع `commentaries JSONB` مباشرة.
  * يُلزم خطاف الحفظ برفض أي معاملة تحاول إدراج شرح موضعي كحافة في `knowledge_links`.

---

## 📋 11. جدول استدراك الجزء الخامس: سجل القرارات المعمارية السيادية (الأسطر 1491 – 1562)

| # | الخلل | بيان الخلل | التصحيح | الخطوة العملية |
| :---: | :--- | :--- | :--- | :--- |
| 1 | **الأسطر (1493 – 1496):**<br>[ADR-001: اعتماد الجدول الموحد السيادي `content_nodes`]. | إطلاق عبارة التوحيد لتوهم حشر كامل المحتوى قسراً في جدول `content_nodes` دون أي استثناء، مما يوقع القرار في تناقض دستوري صريح مع عزل المصحف الشريف والمتون التأسيسية في سجلات معيارية حاكمة. | تحصين ADR-001 بالنص الصريح على استثناء السجلات المعيارية الحاكمة (`quran_ayahs` و `matn_nodes`)، وإلزام جميع الكيانات (التشغيلية والمعيارية) بالامتثال لـ **العقد البرمجي الموحد (`INodeContract`)**. | تعديل نص القرار والسبب في ADR-001 لإدراج استثناء السجلات المعيارية وإلزام العقد الموحد. |
| 2 | **الأسطر (1501 – 1508):**<br>[ADR-003 و ADR-004: شبكة المعرفة ونمط الإسقاط البياني]. | قصر وصف أطراف العلاقات في ADR-003 و ADR-004 على دمج `node_links` بـ `entity_relations` دون بيان كيفية ربط السجلات المعيارية الحاكمة أو تقييد خطاف الحفظ لحماية الجدول من تضخم شروح المتون. | 1. توسيع نطاق ADR-003 ليشمل استهداف السجلات المعيارية الحاكمة عبر المعرّف الكوني URN.<br>2. تقييد ADR-004 بـ **الفرز الدلالي للحواف**، بحيث تُستثنى شروح المتون وتُخزن موضعياً في مستودع الشروح، وتُقصر الروابط على الحواف الكبرى. | تحديث نصي القرارين ADR-003 و ADR-004 لتأصيل التكامل مع السجلات المعيارية والفرز الدلالي. |
| 3 | **السطر 1544:**<br>[ADR-013: أقفال الاستوديو ذاتية الشفاء]. | قصر صياغة الأقفال اللحظية في ADR-013 على عُقد `content_nodes`، وإغفال شمولها لعُقد المتون التأسيسية (`matn_nodes`) التي تخضع لتحقيق وتعديل متزامن من فرق التحقيق. | تعميم حماية الأقفال التحريرية اللحظية وعزلها عن MVCC ليشمل عُقد `content_nodes` وعُقد `matn_nodes` بنفس آليات الشفاء الذاتي وتجزئة 64-بت. | تعديل نص قرار ADR-013 لينص صراحة على حماية عُقد المتون بجانب عقد المحتوى التشغيلي. |
| 4 | **بعد السطر 1556:**<br>[خلو السجل من قرار يؤصل للسجلات المعيارية والعقد الموحد]. | فراغ تشريعي في الجزء الخامس لغياب قرار معماري سيادي يؤصل لـ "معمارية السجلات المعيارية الحاكمة وميثاق العقد البرمجي الموحد". | سن قرار معماري سيادي جديد برقم **`ADR-015: اعتماد معمارية السجلات المعيارية الحاكمة وميثاق العقد البرمجي الموحد (The Canonical Registries & Unified Node Contract Architecture)`**. | إضافة صياغة ADR-015 متضمنة ميثاق العقد البرمجي الموحد والعنونة الكونية URN. |
| 5 | **بعد السطر 1556:**<br>[خلو السجل من قرار يحكم حواف شروح المتون ويمنع تضخم شبكة المعرفة]. | فراغ تشريعي في الجزء الخامس لغياب قرار معماري سيادي يمنع تفريغ مئات الآلاف من الشروح والتعليقات الميكروية في جدول `knowledge_links`. | سن قرار معماري سيادي جديد برقم **`ADR-016: حظر تفريغ شروح المتون في شبكة المعرفة والفرز الدلالي للحواف (Semantic Edge Routing & Micro-Commentary Bloat Prevention)`**. | إضافة صياغة ADR-016 لحظر تفريغ الشروح الميكروية وإلزام تخزينها في مستودع `commentaries JSONB`. |


