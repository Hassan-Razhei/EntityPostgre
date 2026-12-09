---

## 3.4 ميثاق العقد البرمجي الموحد للعُقد (The Unified Node Contract Specification)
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

## 3.5 جدول العُقد الموحد والسيادي (`content_nodes`)
هو الجدول المركزي الذي يستوعب شجرة كافة الأصول التفسيرية (كتب، مخطوطات، صوتيات، مرئيات)، مدمجاً به الأعمدة الصريحة للخصائص الحرجة مع الانضباط الصارم بقانون عتبة التفكيك الهيكلي:

```sql
CREATE TABLE content_nodes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    canonical_urn VARCHAR(255) UNIQUE,                  -- المعرف الكوني الدائم للعقدة (e.g., urn:entity:node:{id})
