# المصفوفة العائلية الموحّدة — README

> Preflight ناجح: الكشوف الأربعة كاملة.

## قيم الخلايا الست
`معلن` · `موروث` · `مظلَّل` · `منقول` · `غائب` · `غير متاح`. لا خلية فارغة.

## أ) family-matrix.csv
`member,kind,Entity,Book,Manuscript,Audio,Video,source`
الصفوف = `members-index.csv` + أعضاء Entity.

## ب) ownership.csv
`field,books,manuscripts,audios,videos,content_nodes,owner,status,used_in_code,evidence`
`status`: مالك / مكرر / متنازع / غائب.

## ج) polymorphic.csv
`value,content_nodes,knowledge_links,versions,comments,activities,deletions,used_in_code,evidence`

## د) timeline-drift.csv
`capability,model,first_seen,first_commit,last_change,last_commit,status,evidence`
ممنوع دمج تواريخ postgre مع zaidd/hassan.

## قواعد
لا إعادة اشتقاق؛ كل صف بدليل. لا Patch/كود. لا تعديل كشوف/كود/مستودعات. **ممنوع `rm -rf` أو حذف أي ملف؛ اكتب ملفاتك فقط.**

## النتيجة النهائية

| البند | القيمة |
|---|---|
| Preflight | 4/4 كشوف مكتملة |
| القدرات في المصفوفة | **150 صفاً** × 5 نماذج |
| التظليل | **6/196 = 3.06%** وظيفياً؛ 10/236 = 4.24% مع التوثيق |
| الملكية | 147 حقلاً: 86 مالكاً، 44 مكرراً، **5 متنازعة**، 12 غائباً |
| البوليمورفي | 21 قيمة: 6 مستخدمة، 14 غير مستخدمة، 1 مسموحة |
| فجوات 3/4 | **8**: 2 قرار + 6 إهمال |
| الانحراف الزمني | 100 صفاً / 23 قدرة: 43 متسقاً، 31 drift، 18 غائباً، 8 غير متاح |
| الانتقال إلى Entity | **0 أعضاء** |
| التعارضات | 8 صفوف في `contradictions.csv` |

**الملفات:** `المصفوفة-العائلية.md` · `المصفوفة-العائلية.html` · `family-matrix.csv` · `ownership.csv` · `polymorphic.csv` · `inheritance.csv` · `timeline-drift.csv` · `parity-gaps.md` · `relation-graph.md` · `الحد-الفاصل.md` · `قرارات.md` · `contradictions.csv`.
