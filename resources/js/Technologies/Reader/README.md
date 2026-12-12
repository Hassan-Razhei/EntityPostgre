# Reader Technology

**الحالة:** ✅ قيد الاستخدام (V2)

**الهدف:** واجهة قراءة عامة للكتب والمخطوطات، مع تنقل هرمي، بحث للمستخدمين المسجلين، وحفظ موضع القراءة.

## البنية الفعلية

### نقطة الدخول
- `ReaderClient.vue`: المكون الرئيسي الذي يعرضه `ReaderController@show`.
- `resources/js/Pages/Reader/Show.vue`: صفحة قديمة **غير مستخدمة**؛ لا تعتمد عليها.

### الحالة والخدمات
- `Core/ReaderStore.js`: الحالة (الكيان، التسلسل الهرمي، البحث، التقدم، المظهر، المراجع).
- `readerContract.js`: تطبيع `timeupdate`.
- `readerShortcuts.js`: اختصارات لوحة المفاتيح.
- `readerAuth.js`: `canUseReaderSearch(user)`.
- `readerPlaylist.js`: إعادة تحميل props بعد حذف مقطع.
- `rafCoalesce.js`: دمج أحداث التمرير في إطار واحد.
- `Core/useTheme.js`: سمات `light/dark/sepia` مع حفظ المفتاح `reader_theme`.

### الواجهة
- `UI/ContentView.vue`, `MediaSync.vue`, `ProgressBar.vue`, `ReadingControls.vue`, `SearchPanel.vue`, `TableOfContents.vue`.
- لا يوجد `BookReader.vue` ولا `PageView.vue` ولا مجلد `Themes/`.

## المسارات
- `GET /reader/{type}/{slug}/{childId?}` (`reader.show`) — عام.
- `GET /reader/{type}/{slug}/search` (`reader.search`) — **داخل auth/active**.
- `POST /api/reader/position` (`reader.save-position`) — **داخل auth/active**.

## البحث
- زر البحث واختصار `/` يظهران للمستخدمين المسجلين فقط.
- الضيف لا يرى `SearchPanel` ولا يمكنه تفعيله.
- الطلب يستخدم debounce 500ms ويتجاهل الردود القديمة.

## حفظ موضع القراءة
- يُحفظ للمستخدمين المسجلين فقط، مع debounce 600ms.
- يُستعاد `readingPosition.scroll_offset` بعد تحميل المحتوى.
- لا يوجد حفظ للموضع في `localStorage` أو `sessionStorage`.

## حذف مقاطع التشغيل
- `PlayerClient` يطلب تأكيدًا ثم `DELETE api.segments.destroy`.
- يُصدر `deleted`، و`ReaderClient` يعيد تحميل props فقط.
- **لا** ينتقل القارئ إلى Studio.

## الاختصارات الفعلية
| المفتاح | الوظيفة |
|---|---|
| `/` | فتح/إغلاق البحث (للمسجلين) |
| `F` | تبديل علم `isFullscreen` في المتجر (لا يوجد تطبيق Fullscreen API) |
| `T` | فتح/إغلاق جدول المحتويات |
| `ArrowLeft/ArrowRight` | السابق/التالي (RTL) |
| `Ctrl/Cmd + ,` | إعدادات القراءة |

لا توجد اختصارات `+`/`-` أو `Ctrl+F` أو `B` في الكود الحالي.

## ملاحظات
- `Pages/Reader/Show.vue` غير مستخدم.
- لا يوجد `.cursorrules` أو `.ai/rules` في المشروع رغم ذكرها في بعض المواصفات القديمة.
- البحث لا يبرز النتائج داخل النص؛ النتائج تُعرض في لوحة جانبية.
