# Manuscripter Technology (V2 Modular) 📜

**الحالة:** ✅ مستقر (Stable)
**الإصدار:** 2.0 (Modular Refactor)

تقنية "المانسكريبتر" هي نظام متقدم لعرض وتصفح المخطوطات، يدعم القراءة المتسلسلة والمقارنة بين النسخ. تم إعادة بنائها بمعيارية (Modular) وتعتمد على Pinia لإدارة الحالة.

---

## 🏗️ الهيكلية (Architecture)

### 1. الذاكرة (The Brain) 🧠
**المسار:** `resources/js/Technologies/Store/ManuscriptStore.js`
إدارة مركزية للحالة باستخدام Pinia.
- **State:** `shotNumber`, `viewMode` (List/Grid/Default), `isCompareMode`.
- **Reset:** `setResource()` ينادي `reset()` أولًا، ويعمل عند mount وعند تغيير `manuscript.id`؛ لا تتسرب حالة كيان إلى كيان آخر.
- **Logic:** حساب الصفحات، إدارة النسخ المتعددة (Siblings)، ومنطق المقارنة.

### 2. المنطق (The Logic) ⚙️
**المسار:** `Composables/useManuscript.js`
منطق خالص مفصول عن الواجهة:
- `parseFilename(url)`: استخراج أسماء الملفات بأمان.
- `calculateResize(...)`: معادلات تغيير حجم النوافذ في وضع المقارنة.

### 3. الواجهة (The UI) 🎨
**المسار:** `UI/*.vue`
مكونات عرض تعتمد على الـ Store.

| المكون | الوصف |
|--------|-------|
| `ManuscriptHeader` | الشريط العلوي: التنقل، اختيار النسخ، تبديل الأوضاع. |
| `ManuscriptFooter` | الشريط السفلي: Filmstrip وأدوات تكبير **عرضية فقط** (أزرار +/- بلا handlers). |
| `DefaultView` | الوضع الافتراضي. |
| `SingleView` | قراءة عمودية تقليدية. |
| `CompareView` | مقارنة نسختين أو أكثر مع تغيير الحجم. |
| `GridView` | شبكة مصغرات. |
| **`DetailViewer`** | **موسوم `@deprecated P1d` وغير مركّب.** لا يوجد Pan/Zoom فعال في الواجهة الحية. |

---

## 🚀 الاستخدام (Usage)

### العارض الرئيسي (Full Reader)
```html
<script setup>
import ManuscriptClient from '@/Technologies/Manuscripter/ManuscriptClient.vue';
</script>

<template>
    <ManuscriptClient
        :manuscript="manuscriptData"
        :siblings="siblingsData"
        :active-child-id="activePageId"
        @navigate="handlePageNavigate"
    />
</template>
```

- الخاصية الفعلية هي `activeChildId` وليست `activeSlug`.
- التنقل يصدر **معرّفات الصفحات** (`pageId`)، وليس slugs.

### العارض الدقيق (Detail Viewer) — قديم
`UI/DetailViewer.vue` موسوم `@deprecated P1d` وغير مستورد في الكود الحي. لا توثّقه كميزة حالية.

---

## 🛠️ دليل المطور (Developer Guide)

- **لإضافة ميزة جديدة:** ابدأ بها في `ManuscriptStore`، ثم اعرضها في المكون المناسب في `UI/`.
- **تصحيح الأخطاء:** راقب الحالة في Vue DevTools تحت اسم المتجر `manuscript`.
- **الاتجاه (RTL):** النظام مصمم ليدعم `dir="rtl"` افتراضيًا.
- **لا تفترض Pan/Zoom:** الموجود حاليًا هو تغيير حجم CompareView فقط.
