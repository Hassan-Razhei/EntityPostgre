## 9. جلسة المحاكمة الأخيرة (H4) — خارج السجل المرفق

> هذا القسم ليس من السجل المرفق؛ هو خلاصة جلسة الوكلاء التي جرت في هذه المحادثة بعد انتهاء السجل. أُدرج هنا لأنه يفسر الخلاف ويوثق نتيجته.

### 9.1 السؤال

هل `UnifiedNodeContract` (§3.5) و`INodeContract` (ADR-015) عقد واحد له اسمان/نسختان، أم عقدان/طبقتان مختلفتان؟

### 9.2 الموقفان

| | الوكيل A — حارس الوحدة | الوكيل B — حارس الطبقتين |
|---|---|---|
| الموقف | عقد واحد في الالتزام/التسمية، ونسختان في الحقول | لواء واحد، توقيعان؛ الوجود محسوم، والعلاقة غير محسومة |
| الثقة | 74–80/100 (تتغير بتعريف العقد) | 60/100 للأنطولوجيا، 90/100 لوجود توقيعين، 85/100 للصيغة المدمجة |
| أقوى دليل | 92، 153، 2418، 2663، 2664، 2687، 2725 | §3.5 موجه لـTiptap/Vue، و`origin_table` مقابل `urn`، و`plain_text` مقابل رسمي القرآن |
| أخطر اعتراف | فارق الحقول مادي، `NodeContentPayload` غير معرّف، `entityType='matn'` شاهد خطير | «عقدان» وصف قصدي لا نصي؛ الطبقيّة استنتاج لا نص |

### 9.3 الحكم

**H4 — عقد واحد بالالتزام والتسمية، مزدوج التوقيع، غير محكوم العلاقة.**

- **ثبت:** وحدة الاسم/الالتزام، ووجود توقيعين، واختلافهما المادي، وغياب معيار الهوية، وغياب قاعدة الأسبقية الداخلية.
- **لم يثبت:** وحدة التوقيع، وطبقيّة معلنة، وأسبقية ADR-015 على §3.5، و«نسخة لاحقة».
- **الشرط التعريفي:** «عقد واحد» صحيح إذا عُرّف العقد بالالتزام/الاسم؛ و«عقدان» صحيح إذا عُرّف بالتوقيع/الحقول. النص لا يختار.
- **الثقة:** H4 = 88/100؛ توقيع واحد = 45/100؛ طبقتان = 55/100؛ الثقة الإجمالية = 86/100.

### 9.4 أكبر فجوة

`INodeContract` يطلب `urn: string` و`title: string` و`treePath: string` غير قابلة للعدم، بينما `canonical_urn` قابل للعدم، و`quran_ayahs` بلا `title`/`treePath`، و`NodeContentPayload` غير معرّف. ودعوى الامتثال الصارم لا تتحقق على `quran_ayahs` إلا بطبقة تحويل غير منصوصة.

### 9.5 العقد المقترح (اقتراح لا نص)

```ts
interface INodeContract {
  id: string;
  urn: string;                 // بعد تعبئة/توليد
  originTable: 'content_nodes' | 'matn_nodes' | 'quran_ayahs';
  entityType: 'book' | 'manuscript' | 'audio' | 'video' | 'quran';
  entityId: string;
  nodeType: string;
  parentId: string | null;
  treePath: string | null;     // الفيزيائي
  title: string | null;
  content: NodeContentPayload;
  plainText: string;
  orderIndex: number;
  metadata: Record<string, unknown>;
}
```

**قرارات المصالحة:** `originTable='matn_nodes'` + `entityType='book'|'manuscript'` (لا `entityType='matn'`)؛ `treePath` nullable؛ `plainText` للمصحف من `text_imlaei`؛ `title` nullable؛ تعريف `NodeContentPayload` كاتحاد `tiptap | matn | quran-ayah`؛ إصلاح `1912/1916`.

---
