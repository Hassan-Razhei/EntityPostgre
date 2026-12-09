# N7 — النسخة المثالية لـ`ContentNode`

**الهدف:** `app/Models/ContentNode.php` (345 سطراً، blob `46f2c2758689`، 2026-11-30).
**التفصيل الكامل:** `docs/كشف-Node/agents/N7/report.md` · `docs/كشف-Node/تركيب-مثالي.md`.

## الأساس

- **`46f2c27586893bb56ce5d9b6a2ed326d6e49653d`** — `weighted_valid = 119/119 = 1.0000`، `raw_valid = 59/59 = 1.0000`.
- لا تعادل: يليه `356bb0` بـ`0.9664`. وهو الأحدث أيضاً.
- **`ContentNode extends Model` في 8/8 — لم يُغيَّر إلى `Entity`.**

## الحصيلة

- الكون 99 عضواً (وزن 199) · **الصالح 59** (وزن 119) · **المضاف 0** · **المستبعد 40**.
- المستبعد: 24 دالة انتقلت إلى `HasNodeMetadata` + 15 مفتاح `fillable` بلا عمود + 1 `casts` بلا عمود.
- `$fillable` 30 → **16** (حُذف: `content`, `content_blocks`, `json_content`, `last_updated`, `start_time`, `end_time`, `image_url`, `description`, `resource_url`, `book_id`, `manuscript_id`, `audio_id`, `video_id`, `duration`).
- العلاقات الثماني باقية: `entity`, `book`, `audio`, `video`, `manuscript`, `parent`, `children`, `recursiveChildren`. لا `chunks()`/`revisions()`/`redirects()`.

## أهم 3 تعارضات

1. `$fillable` يضم 14 مفتاحاً بلا أعمدة → حُذفت؛ كلها accessors/mutators أو بقايا `versions`.
2. `HasNodeMetadata` تظلّل 5 أعمدة (`folio_number`, `page_number`, `transcription_status`, `is_manually_edited`, `last_editor_id`) → السمة تبقى (ضرورة تشغيلية)، والتظليل موثّق في `shadowing.md`.
3. `implements INodeContract` غير منفّذ → لم يُضف؛ الفجوة في `contract-gap.md`.

## الملف

- `docs/كشف-Node/Node-المثالي.php` — **329 سطراً** · 9,826 بايت · `sha256 = bf19d7311040ab6f363a34d5959edac81cc8b3074e23e06699611b1e8736865e` · `php -l` **نجح**.
- المخرجات: `تركيب-مثالي.md` · `members-matrix.csv` (101 صفاً) · `completeness.json` · `استبعادات.md` (40 صفاً) · `shadowing.md` · `contract-gap.md`.

## ما تعذّر

- القياس السلوكي الحي للتظليل: `content_nodes` بها **0 صف** الآن (كانت 51)؛ الأرقام من `traits.md`/`schema.md`.
- تنفيذ `createVersion`/`getVersionsAttribute`: `node_revisions` فارغ.
- رفض PG لـ17 alias من `morphMap`: يحتاج إدخالاً فعلياً. تحقق N7 حياً من 31 عموداً و12 قيداً.
