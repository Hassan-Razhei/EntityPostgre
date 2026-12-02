    -- التوثيق والموثوقية
    weight NUMERIC(3, 2) DEFAULT 1.00,
    confidence NUMERIC(3, 2) DEFAULT 1.00,
    metadata JSONB DEFAULT '{}'::jsonb,  -- يحمل: timestamp_display, folio_label, notes...
    
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    deleted_at TIMESTAMP WITH TIME ZONE
);

> [!WARNING]
> **التحذير المعماري الحاسم ضد تضخم جدول الروابط:**  
> يُحظر قطيعاً استخدام جدول `knowledge_links` لتخزين شروحات المتون المتكررة؛ حيث تُوجّه الشروحات حصراً إلى حقل `commentaries JSONB` بجدول `matn_nodes`، درءاً لانفجار الفهارس وتدهور أداء استعلامات الشبكة المعرفية.

CREATE UNIQUE INDEX uq_knowledge_link_active ON knowledge_links (
    source_type, source_id, source_block_id, 
    target_type, target_id, target_block_id, 
    relation_type
) NULLS NOT DISTINCT 
WHERE deleted_at IS NULL;

CREATE INDEX idx_klinks_source ON knowledge_links(source_type, source_id, source_block_id);
CREATE INDEX idx_klinks_target ON knowledge_links(target_type, target_id, target_block_id);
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
