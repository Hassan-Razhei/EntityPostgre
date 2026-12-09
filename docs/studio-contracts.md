# عقود أنواع وواجهات الاستوديو (Studio Contracts)

| البند | القيمة |
| --- | --- |
| رقم العقد | `1.0.0` |
| تاريخ التجميد | 2026-12-07 |
| المرحلة | B5 — تجميد العقود دون تغيير سلوكي |
| ملف الأنواع | `resources/js/types/studioContracts.ts` |
| المرجع الحاكم | ADR-005، ADR-009، ADR-013، 3.8، 4.5.1 |

هذه الوثيقة تجمّد الأنواع والواجهات التي يستهلكها الاستوديو. لا تعيد تعريف السلوك، ولا تغيّر Controllers أو Services أو Models أو Migrations. أي تعديل لاحق على مصفوفة أو حقل في هذا العقد يستوجب رفع رقم العقد.

---

## 1. مصفوفات الأنواع الثلاث

### 1.1 أنواع عُقد المحتوى (`ContentNodeType`)

القيم القابلة للحفظ كأسطر في `content_nodes` حصراً:

```ts
export const CONTENT_NODE_TYPES = [
    'sub-book',
    'volume',
    'part',
    'bab',
    'chapter',
    'folio',
    'page',
    'segment',
    'scene',
] as const;
```

### 1.2 أنواع عُقد المحرر (`EditorNodeType`)

القيم التي تعيش داخل `content_json` حصراً:

```ts
export const EDITOR_NODE_TYPES = [
    'section',
    'qism',
    'masalah',
    'paragraph',
    'page_break_anchor',
    'quranic_verse',
    'hadith',
    'athar',
    'heritage_poetry',
    'scientific_footnote',
    'blockquote',
    'isnad_chain',
    'segment_link',
    'cross_entity_link',
    'matn',
    'sharh',
    'hashiyah',
    'taqrir',
] as const;
```

### 1.3 أنواع عُقد المتون (`MatnNodeType`)

القيم القابلة للحفظ كأسطر في `matn_nodes` حصراً:

```ts
export const MATN_NODE_TYPES = [
    'sub-book',
    'bab',
    'fasl',
    'matn_sentence',
    'matn_bayt',
] as const;
```

---

## 2. مسارات الأقفال الثلاثة

جميع المسارات تتطلب مستخدماً مصادقاً ونشطاً، وأحد الأدوار: `transcriber` أو `editor` أو `chief_editor` أو `super_admin`.

| العملية | الطريقة | المسار | الطلب | النجاح |
| --- | --- | --- | --- | --- |
| الاستحواذ أو التجديد | `POST` | `/api/studio/locks` | `LockAcquireRequest` | `200` + `StudioLockPayload` |
| النبضة | `POST` | `/api/studio/locks/{nodeId}/heartbeat` | `LockHeartbeatRequest` | `200` + `StudioLockPayload` |
| التحرير | `DELETE` | `/api/studio/locks/{nodeId}` | `LockReleaseRequest` | `204` بلا محتوى |

### 2.1 دلالات القفل

- `lock_token` رمز عشوائي بطول 64 حرفاً.
- `expires_at` بتنسيق ISO 8601، وصلاحية القفل 45 ثانية (`STUDIO_LOCK_TTL_SECONDS`).
- `heartbeat_interval` قيمته 30 ثانية (`STUDIO_LOCK_HEARTBEAT_SECONDS`).
- الاستحواذ المتكرر من المستخدم نفسه يعيد الرمز نفسه ويمدد الصلاحية، ولا ينشئ رمزاً جديداً.
- النبضة برمز غير مطابق أو قفل منتهٍ تعيد `423`. التحرير يتحقق من مطابقة المستخدم والرمز فقط، ويقبل تحرير قفل انتهت صلاحيته ما دام الرمز مطابقاً.
- القفل المنتهي لا يمنع الاستحواذ: يُستبدل برمز جديد عند المحاولة التالية، وتُنظف الأقفال المنتهية دورياً.

### 2.2 أشكال الأقفال

```ts
export interface LockAcquireRequest {
    node_id: string;
}

export interface LockHeartbeatRequest {
    lock_token: string;
}

export interface LockReleaseRequest {
    lock_token: string;
}

export interface StudioLockPayload {
    lock_token: string;
    expires_at: string;
    heartbeat_interval: number;
}

export interface StudioLockConflict {
    message: string;
    code: 'lock_conflict';
    locked_by: string | null;
    expires_at: string | null;
}
```

مثال استجابة استحواذ ناجحة:

```json
{
    "lock_token": "64-character-token",
    "expires_at": "2026-12-07T12:00:45+00:00",
    "heartbeat_interval": 30
}
```

مثال استجابة تعارض `423`:

```json
{
    "message": "القفل محجوز لمستخدم آخر",
    "code": "lock_conflict",
    "locked_by": "user-uuid",
    "expires_at": "2026-12-07T12:00:45+00:00"
}
```

---

## 3. مسارا الحفظ

| الوضع | الطريقة | المسار | تحديد العقدة | الاستجابة |
| --- | --- | --- | --- | --- |
| عقدة واحدة | `POST` | `/studio/{type}/{slug}/{childId}/save` | `childId` في المسار أو `child_id` في الجسم | `SaveNodeResponse` |
| العرض الكامل | `POST` | `/studio/{type}/{slug}/full/save` | `childId = full` أو `child_id = full` | `FullViewSaveResponse` |

في وضع العقدة الواحدة يُقبل `childId` كـ UUID أو slug. إذا لم يُحدد أي معرّف للعقدة تعاد استجابة `422` بالشكل `{ "error": "Child ID is required for saving" }`.

---

## 4. أشكال طلب الحفظ

```ts
export type SaveMode = 'autosave' | 'milestone';

export interface SaveNodeRequest {
    child_id?: string;
    title?: string;
    lock_token?: string;
    lock_node_id?: string;
    save_mode?: SaveMode;
    summary?: string;
    change_summary?: string;
    content?: string | { html?: string; json?: unknown; text?: string };
    content_html?: string;
    content_json?: unknown;
    plain_text?: string;
}
```

قواعد الحقول:

- `content` يقبل نصاً (يُعامل كـ HTML)، أو كائناً يحمل `html` و`json` و`text`.
- `title` اختياري، والحد الأقصى 255 حرفاً.
- `summary` و`change_summary` اختياريان، والحد الأقصى 1000 حرف، ويُستخدمان في المراجعات فقط.
- `save_mode` افتراضياً `autosave`.
- `lock_node_id` يخص العرض الكامل، ويُقرأ فقط عند تمرير `lock_token`؛ تمريره وحده دون `lock_token` يُتجاهل في B4/E ولا يُفحص.

### 4.1 مطابقة الأسماء السلكية بالحقول القانونية

العقد المجمد هو الشكل القانوني، بينما تستخدم واجهات الحفظ الحالية مرادفات سلكية تُطبع داخلياً إلى الحقول نفسها:

| الاسم السلكي | الحقل القانوني |
| --- | --- |
| `html_content` | `content_html` |
| `json_content` | `content_json` |
| `content.html` | `content_html` |
| `content.json` | `content_json` |
| `content.text` | `plain_text` |

`content_blocks` ليس حقلاً في عقد `/studio`، ولا تقرأه واجهتا الحفظ في `UnifiedEditorController`؛ وجوده في الوثيقة السابقة كان خطأً. وهو مقبول حصراً في `POST /api/book-children/{id}/save` حيث يُطبع داخلياً إلى `content_json`، ويُمثَّل بالنوع المستقل `BookChildSaveRequest` أدناه.

`segments` حمولة إضافية اختيارية خاصة بالعرض الكامل (عنوان كل مقطع وJSON الخاص به)، ولا تدخل في العقد المجمد `1.0.0`.

### 4.2 حمولة مسار book-children

```ts
export interface BookChildSaveRequest {
    content_blocks?: unknown[] | null;
    content_html?: string | null;
    plain_text?: string | null;
    title?: string;
    summary?: string;
    change_summary?: string;
    lock_token?: string;
    save_mode?: SaveMode;
}
```

- هذا النوع يخص `POST /api/book-children/{id}/save` فقط، ولا ينطبق على `/studio/{type}/{slug}/{childId?}/save`.
- `content_blocks` يُطبع إلى `content_json` قبل الحفظ، و`content_html` و`plain_text` يمرران كما هما.
- `lock_token` اختياري في B4، و**إلزامي في E** لحفظ العقدة الواحدة، ويُتحقق منه على العقدة نفسها؛ لا يوجد `lock_node_id` في هذا المسار.
- الاستجابة `{ "message": "Saved" }` مع `revision` عند إنشاء مراجعة كبرى.

مثال طلب حفظ عقدة واحدة:

```json
{
    "content": {
        "html": "<p>نص الفصل</p>",
        "json": { "type": "doc", "content": [] },
        "text": "نص الفصل"
    },
    "save_mode": "milestone",
    "change_summary": "تصحيح سقط",
    "lock_token": "64-character-token"
}
```

مثال طلب حفظ العرض الكامل:

```json
{
    "child_id": "full",
    "content": "<h2 class=\"structure-marker\" data-id=\"node-uuid\">فصل</h2><p>نص الفصل</p>",
    "html_content": "<h2 class=\"structure-marker\" data-id=\"node-uuid\">فصل</h2><p>نص الفصل</p>",
    "save_mode": "autosave",
    "lock_token": "64-character-token",
    "lock_node_id": "node-uuid"
}
```

### 4.3 قاعدة القفل في العرض الكامل

- تمرير `lock_token` دون `lock_node_id` يعيد `422` بالرمز `lock_node_required`.
- `lock_node_mismatch` لا يحدث إلا عند تمرير `lock_token` **مع** `lock_node_id` لا يطابق أي عقدة تابعة للأصل. إذا مُرر `lock_node_id` وحده دون `lock_token`، يُتجاهل ولا يُفحص في B4.
- في B4 يطبق `lock_token` على العقدة المطابقة لـ `lock_node_id` فقط، وتُحفظ بقية العقد بلا رمز قفل.

---

## 5. أشكال الاستجابة والمراجعات

```ts
export interface NodeRevisionPayload {
    id: string;
    node_type: string;
    node_id: string;
    version_number: number;
    content_hash: string;
    title: string;
    content_html: string | null;
    content_json: unknown;
    plain_text: string | null;
    word_count: number;
    char_count: number;
    change_summary: string | null;
    created_by: string | null;
    created_at: string;
}

export interface SaveNodeResponse {
    message: string;
    last_saved: string;
    revision?: NodeRevisionPayload;
}

export interface FullViewSaveResponse {
    message: string;
    updated_count?: number;
    last_saved: string;
    revisions?: NodeRevisionPayload[];
}
```

- `last_saved` بتنسيق ISO 8601.
- `revision` يوجد في استجابة العقدة الواحدة فقط عند إنشاء مراجعة كبرى.
- `revisions` يوجد في استجابة العرض الكامل فقط عند إنشاء مراجعات كبرى، وترتيبه بحسب ترتيب حفظ العقد.
- `updated_count` عدد العقد التي حُدّثت فعلياً في العرض الكامل، وهو اختياري في النوع لأن استجابة "No segments" تحذفه.
- إذا لم يحتوِ الأصل على عقد تابعة، يعيد العرض الكامل `200` بالشكل `{ "message": "No segments found to update" }` دون `updated_count` أو `last_saved`. هذه استجابة استثنائية لا تلتزم بكامل شكل `FullViewSaveResponse`.
- قد تتضمن استجابة Eloquent حقولاً إضافية غير ملزمة في هذا العقد (مثل `reason`)، ولا يجوز الاعتماد عليها.

مثال استجابة حفظ عقدة واحدة مع مراجعة:

```json
{
    "message": "تم الحفظ بنجاح",
    "last_saved": "2026-12-07T12:00:00+00:00",
    "revision": {
        "id": "revision-uuid",
        "node_type": "content_node",
        "node_id": "node-uuid",
        "version_number": 1,
        "content_hash": "64-hex-characters",
        "title": "فصل",
        "content_html": "<p>نص الفصل</p>",
        "content_json": { "type": "doc", "content": [] },
        "plain_text": "نص الفصل",
        "word_count": 2,
        "char_count": 8,
        "change_summary": "تصحيح سقط",
        "created_by": "user-uuid",
        "created_at": "2026-12-07T12:00:00+00:00"
    }
}
```

### 5.1 ملخص النسخ في صفحة الاستوديو

عند عرض عقدة مفردة (`childId` ليس `full`) تضيف استجابة صفحة `StudioLayout` الخاصيتين التاليتين، دون أي حقل محتوى كامل:

| prop | النوع | الوصف |
| --- | --- | --- |
| `contentVersions` | مصفوفة | آخر 50 مراجعة كحد أقصى، مرتبة تنازلياً بـ `version_number`. |
| `contentVersionsCount` | عدد صحيح | العدد الكلي لمراجعات العقدة. |

في وضع العرض الكامل (`full`) تكون `contentVersions` مصفوفة فارغة و`contentVersionsCount` صفراً.

كل عنصر في `contentVersions` يحوي الحقول السبعة التالية حصراً، ولا يحوي `content_html` أو `content_json` أو `plain_text`:

```json
{
    "contentVersions": [
        {
            "version_number": 2,
            "created_at": "2026-12-07T12:00:00+00:00",
            "change_summary": "تصحيح سقط",
            "title": "فصل",
            "word_count": 2,
            "char_count": 8,
            "content_hash": "64-hex-characters"
        }
    ],
    "contentVersionsCount": 12
}
```

#### 5.1.1 جلب الملخصات عند الطلب

| الطريقة | المسار | الاستجابة |
| --- | --- | --- |
| `GET` | `/studio/{type}/{slug}/{childId}/versions` | نفس شكل `contentVersions` و`contentVersionsCount` أعلاه |

- يُستخدم هذا المسار عندما تحتاج الواجهة إلى تحديث الملخصات بعد تنقل داخلي لا يعيد تحميل props الصفحة.
- يعيد آخر 50 مراجعة كحد أقصى، دون أي حقل محتوى كامل.
- يتطلب مستخدماً مصادقاً وأحد أدوار الاستوديو، ويمر عبر `Gate::authorize('update', $parent)`.
- عقدة غير موجودة تعيد `404`، ومستخدم بلا صلاحية تحديث يعيد `403`.

### 5.2 معاينة نسخة عند الطلب

| الطريقة | المسار | الاستجابة |
| --- | --- | --- |
| `GET` | `/studio/{type}/{slug}/{childId}/versions/{versionNumber}` | `VersionPreviewResponse` |

- `versionNumber` رقم إصدار مستقر وفريد لكل عقدة، وليس مؤشراً في مصفوفة.
- يتطلب مستخدماً مصادقاً وأحد أدوار الاستوديو، ويمر عبر `Gate::authorize('update', $parent)`.
- لا يتطلب قفلاً لأنه قراءة فقط.
- رقم إصدار غير موجود يعيد `404`.

شكل الاستجابة:

```json
{
    "version_number": 1,
    "created_at": "2026-12-07T12:00:00+00:00",
    "change_summary": "تصحيح سقط",
    "title": "فصل",
    "content_html": "<p>نص الفصل</p>",
    "content_json": { "type": "doc", "content": [] },
    "plain_text": "نص الفصل",
    "word_count": 2,
    "char_count": 8,
    "content_hash": "64-hex-characters"
}
```

### 5.3 استرجاع نسخة برقمها المستقر

| الطريقة | المسار | الطلب | النجاح |
| --- | --- | --- | --- |
| `POST` | `/studio/{type}/{slug}/{childId}/versions/{versionNumber}/restore` | `VersionRestoreRequest` | `200` + `VersionRestoreResponse` |

```ts
export interface VersionRestoreRequest {
    lock_token?: string;
}

export interface VersionRestoreResponse {
    message: string;
    restored_content: string | null;
    version_number: number;
}
```

- `lock_token` اختياري في التحقق الشكلي (`nullable|string|max:100`) لكنه **إلزامي عملياً**: أي استرجاع بلا رمز، أو برمز لا يطابق قفلاً نشطاً على العقدة المستهدفة، يعيد `423` بالشكل الموحد `StudioLockConflict` مع `code = lock_conflict`، ولا يتغير المحتوى.
- رقم إصدار غير موجود يعيد `404`.
- الاسترجاع كتابة على عقدة واحدة، ويستعمل `version_number` لا مؤشر المصفوفة.

مثال استجابة ناجحة:

```json
{
    "message": "تم استرجاع النسخة بنجاح",
    "restored_content": "<p>نص الفصل</p>",
    "version_number": 1
}
```

---

## 6. أكواد `423` و`422`

| الحالة | الرمز | الشكل |
| --- | --- | --- |
| قفل محجوز لمستخدم آخر، أو رمز غير مطابق، أو قفل منتهٍ عند النبضة أو الحفظ | `423` | `StudioLockConflict` مع `code = lock_conflict` |
| حفظ عقدة واحدة دون `lock_token` في المرحلة E | `423` | `StudioLockConflict` مع `code = lock_conflict` |
| استرجاع نسخة دون `lock_token` نشط مطابق للعقدة | `423` | `StudioLockConflict` مع `code = lock_conflict` |
| `lock_token` في العرض الكامل دون `lock_node_id` | `422` | `LockNodeError` مع `code = lock_node_required` |
| تمرير `lock_token` مع `lock_node_id` لا ينتمي إلى الأصل | `422` | `LockNodeError` مع `code = lock_node_mismatch` |
| حمولة غير صالحة (حقل ناقص أو نوع خاطئ أو تجاوز الحد) | `422` | `{ "message": string, "errors": Record<string, string[]> }` |
| محتوى فارغ في العرض الكامل | `422` | `{ "error": "Content is required" }` |

```ts
export interface LockNodeError {
    message: string;
    code: 'lock_node_required' | 'lock_node_mismatch';
}
```

---

## 7. الحفظ التلقائي ونقاط الحفظ والمراجعات

| `save_mode` | تحديث العقدة الحية | إنشاء مراجعة |
| --- | --- | --- |
| `autosave` (الافتراضي) | نعم | لا |
| `milestone` | نعم | نعم، بشرط اختلاف البصمة |

- كل حفظ يعيد حساب `plain_text` والإحصاءات وبصمة SHA-256، ويحدّث `content_html` و`content_json` عند إرسال قيم لهما أو يبقي القيم الحالية.
- `autosave` لا ينشئ أي سجل في `node_revisions` (ADR-005).
- `milestone` ينشئ مراجعة واحدة فقط إذا اختلفت بصمة المحتوى عن آخر مراجعة محفوظة. البصمة المطابقة تمنع التكرار.
- `version_number` يُسند ذرياً، والقيد الفريد هو `(node_id, version_number)`.
- `content_hash` هو SHA-256 للنص المعتمد (`plain_text`، أو نص HTML المجرد عند غيابه).
- في العرض الكامل تُنشأ مراجعة لكل عقدة تغيّرت بشرط `milestone`، وتُجمع في `revisions`.

---

## 8. وضع `lock_token` بين B4 وE

- في B4، `lock_token` **اختياري** في طلبات الحفظ. الحفظ بلا رمز مسموح، وإذا مُرر الرمز فيجب أن يطابق قفلاً نشطاً، ويُتحقق منه ذرياً داخل معاملة الحفظ (4.5.1).
- في المرحلة E يصبح `lock_token` **إلزامياً لحفظ العقدة الواحدة**: `/studio/{type}/{slug}/{childId}/save` و`/api/book-children/{id}/save`. أي حفظ مفرد بلا رمز يُرفض بـ `423`.
- **استثناء موثق:** حفظ العرض الكامل `/studio/{type}/{slug}/full/save` يبقى مسموحاً بلا `lock_token` في E، لأنه لا يوجد بعد قفل على مستوى المستند كاملاً. إذا مُرر `lock_token` في العرض الكامل، يبقى شرط `lock_node_id` قائماً.
- هذا العقد يجمّد الشكل الحالي في B4، ويوثّق إلزام E للحفظ المفرد.

### 8.1 الاسترجاع

- المسار المعتمد هو `POST /studio/{type}/{slug}/{childId}/versions/{versionNumber}/restore`، ويستعمل `version_number` المستقر للعقدة.
- المسار القديم `POST /studio/{type}/{slug}/{childId}/restore/{versionIndex}` **Deprecated** لكنه يبقى عاملاً للتوافق: يقرأ المصفوفة الزمنية `versions`، يستخرج `version_number` من العنصر المطلوب، ثم يفوض إلى منطق الاسترجاع المستقر نفسه دون تغيير شكل استجابته (`message` و`restored_content` فقط).
- استرجاع النسخة (`/studio/{type}/{slug}/{childId}/versions/{versionNumber}/restore` و`/studio/{type}/{slug}/{childId}/restore/{versionIndex}` و`/api/book-children/{id}/restore/{version?}`) كتابة على عقدة واحدة، فيتطلب `lock_token` نشطاً مطابقاً للعقدة المستهدفة، ويُتحقق منه ذرياً داخل معاملة الحفظ نفسها.
- أي استرجاع بلا `lock_token`، أو برمز لا يطابق قفلاً نشطاً على العقدة، يعيد `423` بالشكل الموحد `StudioLockConflict` مع `code = lock_conflict`.
- لا ينطبق استثناء العرض الكامل هنا: الاسترجاع يستهدف عقدة واحدة دائماً ولا يوجد مسار استرجاع لعرض كامل.

---

## 9. ثبات العقد

- الإصدار الحالي: `1.0.0`.
- التغيير في أي مصفوفة أو حقل أو رمز خطأ يعد تغييراً كاسراً يستوجب إصدار عقد جديد.
- الاختبار المرجعي: `resources/js/types/__tests__/studioContracts.test.ts`.
