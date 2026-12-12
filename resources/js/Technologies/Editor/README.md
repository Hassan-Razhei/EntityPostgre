# Editor Technology

**الحالة:** ✅ قيد الاستخدام

**الهدف:** محرر نصوص غني بالميزات باستخدام Tiptap مع إضافات مخصصة للتراث الإسلامي.

## نقطة الدخول

- `EditorClient.vue`: تركيب المحرر داخل Studio والتحكم في التمرير والتنبيهات.
- `Sandbox.vue`: بيئة تجريبية مستقلة تعمل على `/dev/editor` (خلف `auth` + `active` + دور Studio).
- `routes/web.php`: `studio.show` يحمّل صفحة Studio، بينما `/editor-test` بوابة تطوير فقط.
  - `/editor-test` محجوب خارج `local/testing`.
  - `EditorTestController` يحاول عرض `Editor/EditorPage` **غير الموجود**؛ لا تعتبره مسارًا عاملًا.
  - استخدم `Sandbox.vue` أو اختبارات Vitest بدلًا منه.

## البنية الفعلية

### Core/
- `TiptapEditor.vue`: المحرر الرئيسي، إعداد Tiptap، ومعالجة `update:modelValue`.
- `TiptapStore.js`: أوامر Tiptap وحالة `isActive`.
- `splitFullView.js`: تقسيم العرض الكامل إلى مقاطع.
- `Constants/`: ثوابت مساعدة (بعضها مستخدم من ملفات موسومة فقط).

### Store/
الحالة الفعلية موجودة خارج مجلد Editor:
- `resources/js/Technologies/Store/EditorStore.js`: `currentEntity`, `currentContentNode`, `content`, `isSaving`, `lastSaveMessage`, `snapshotEditor()`.
- لا يوجد `Core/EditorStore.js` ولا `EditorConfig.js`.

### Composables/
- `useEditorSave.js`: autosave كل 30 ثانية، ويتخطى العقد المؤقتة/غير UUID. يبدأ من `StudioLayout.vue`، وليس من `EditorStore`.
- `useEditorNavigation.js`: **موسوم `@deprecated P1d` وغير مستورد**.

### UI/
- `UI/Toolbar/EditorToolbar.vue`: شريط الأدوات الحالي.
- `UI/Modals/*.vue`: أربع نوافذ قديمة موسومة `@deprecated P1d` (Export/Footnote/Poetry/QuranicVerse).
- `UI/EditorFloatingMenu.vue`, `EditorBubbleMenu.vue`, `TableBubbleMenu.vue`: موسومة `@deprecated P1d`.
- لا يوجد `Modals/` في جذر Editor ولا `SearchReplaceModal.vue` / `SpecialCharsModal.vue`.

### Extensions/
- `Commands/`: قائمة `/` و`SuggestionUtils`.
- `DragAndDrop/`: استقبال الملفات ورفعها إلى `POST /studio/uploads`.
- `DragHandle/`: مقبض السحب.
- `Footnotes/`: حاشية علمية + `FootnoteStore`.
- `Poetry/`: `PoetryExtension` + `PoetryNodeView`.
- `Quran/`: `QuranExtension` + `QuranicVerseView`.
- `SegmentLink.js`: mark للربط بالمقاطع.
- لا يوجد `Timestamp/` ولا `QuranNodeView.vue` / `FootnoteNodeView.vue`.

### Nodes/
- `Nodes/File/FileNode.js` + `FileComponent.vue`: مرفقات الملفات.

## الرفع
- المسار: `POST /studio/uploads` باسم `studio.uploads.store`.
- الحد: **10MB** (`max:10240`).
- الأنواع: `jpg, jpeg, png, webp, gif, pdf, docx`.
- التخزين: قرص `public` تحت `uploads/{user_id}`.
- الواجهة: `uploadFile.js` يستورد `axios` و`route` صراحةً، ويعرض خطأ مرئيًا عند الفشل.

## الحفظ والقفل
- المسار: `POST /studio/{type}/{slug}/{childId?}/save`.
- الحفظ لعقدة واحدة يتطلب قفلًا صالحًا (`lock_token`).
- العرض الكامل (`childId=full`) لا يفرض قفل عقدة، لكنه يرسل `segments` و`base_content_hashes` لرفض الدفعات القديمة بـ`409`.
- `EditorStore.snapshotEditor()` يأخذ `getHTML/getText/getJSON/doc` مرة واحدة لكل حفظ.
- autosave في `useEditorSave.js`؛ لا يوجد `startAutoSave()` داخل `EditorStore`.

## الميزات الحالية
- تنسيق أساسي (Bold/Italic من StarterKit)، عناوين، قوائم.
- جداول، صور، ومرفقات ملفات.
- إدراج شعر وقوالب قرآنية كعقد مخصصة.
- حواشٍ علمية.
- أوامر `/` وسحب/إفلات للملفات.
- لا تفترض أن `Underline` و`Link` مفعّلان: الاستيراد موجود لكن التسجيل معلّق في `TiptapEditor.vue`.

## التنسيق (Styling)
- لا يوجد `index.css` داخل Editor.
- لا توجد تبعية `@tailwindcss/typography`.
- التنسيقات في `<style>` داخل `TiptapEditor.vue` و`resources/css/app.css`.

## ملفات موسومة `@deprecated P1d` (لم تُحذف)
`Core/VideoSceneEditor.vue`, `Core/AudioSegmentEditor.vue`, `UI/EditorFloatingMenu.vue`, `UI/EditorBubbleMenu.vue`, `UI/TableBubbleMenu.vue`, `UI/Modals/ExportModal.vue`, `UI/Modals/FootnoteModal.vue`, `UI/Modals/PoetryModal.vue`, `UI/Modals/QuranicVerseModal.vue`, `Composables/useEditorNavigation.js`.

## الاستخدام
```javascript
import EditorClient from '@/Technologies/Editor/EditorClient.vue'
import TiptapEditor from '@/Technologies/Editor/Core/TiptapEditor.vue'
```
