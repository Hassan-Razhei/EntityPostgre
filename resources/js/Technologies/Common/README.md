# Common Components

**الحالة:** ✅ قيد الاستخدام

**الهدف:** عقود ومساعدات مشتركة تُستخدم عبر تقنيات متعددة، مع إبقاء الاعتماد على واجهات صغيرة وواضحة.

## الملفات المشتركة

### `studioLock.js`
العقد القانوني لقفل الاستوديو:
- `isStudioLockableNodeId(value)`: يقبل UUID فقط (ويرفض `full` والمعرّفات المؤقتة).
- `resolveStudioLockNodeId(...)`: يحدد العقدة التي يجوز ربط القفل بها.
- `useStudioLock()`: حالة القفل المشتركة، الحجز، النبضة، والتحرير مع `keepalive`.
- `release()`: يعيد `true/false` ويوفر مهلة تحرير `1500ms`.

`Studio/Composables/useStudioLock.js` إعادة تصدير رقيقة لهذا الملف.

### `visualMapContracts.js`
عقد `visual_map` المشترك:
- `allowedVisualMap(...)` و`isAllowedContentNodeType(...)`.
- يمنع أنواع العقد غير المعروفة قبل الإرسال إلى الخادم.

`Studio/Composables/visualMapGuard.js` إعادة تصدير رقيقة لهذا الملف.

### `keyboard.js`
مساعدات لوحة المفاتيح:
- `isEditableTarget(target)`: يتجاهل الاختصارات داخل `input/textarea/select/contenteditable`.
- `hasModifier(event)`: يتجاهل الاختصارات عند وجود Ctrl/Cmd/Alt.

يُستخدم في `Reader/readerShortcuts.js` و`Player/playerShortcuts.js`.

## مكونات موسومة كـ`@deprecated P1d`

هذه الملفات **لم تُحذف**، لكنها خارج مسار الاستيراد الحي:

- `HierarchySidebar.vue`
- `HierarchyTreeItem.vue` (يُستورد فقط من `HierarchySidebar` الموسوم)
- `ResourceNavigator.vue` (يُستورد فقط من `Manuscripter/UI/DetailViewer.vue` الموسوم وغير المركّب)

لا يوجد `ManuscriptViewer.vue` في المشروع؛ أي توثيق يشير إليه قديم.

## ملاحظات

- المكونات هنا يجب أن تبقى محايدة قدر الإمكان ولا تعتمد على تقنية محددة.
- الاختبارات المشتركة موجودة في `Common/__tests__/`.
- لا تعِد استخدام `window.axios` أو `route()` الضمنية؛ استورد `axios` و`route` صراحةً.
