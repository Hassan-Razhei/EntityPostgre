<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $entity_type
 * @property string $entity_id
 * @property string|null $parent_id
 * @property string $type
 * @property string $title
 * @property string $slug
 * @property int $order
 * @property string|null $content_html
 * @property string|null $plain_text
 * @property array|null $content_json
 * @property array|null $metadata
 * @property array|null $versions
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read Model|\Eloquent $entity
 * @property-read ContentNode|null $parent
 * @property-read \Illuminate\Database\Eloquent\Collection|ContentNode[] $children
 */
class ContentNode extends Model
{
    use HasFactory, HasUuids, SoftDeletes, \App\Traits\HasNodeMetadata;

    protected $table = 'content_nodes';

    protected $fillable = [
        'entity_type',
        'entity_id',
        'parent_id',
        'type',
        'title',
        'slug',
        'order',
        'content',
        'content_html',
        'plain_text',
        'content_json',
        'content_blocks',
        'json_content',
        'metadata',
        'is_manually_edited',
        'last_editor_id',
        'last_updated',
        'start_time',
        'end_time',
        'folio_number',
        'image_url',
        'description',
        'resource_url',
        'transcription_status',
        'page_number',
        'book_id',
        'manuscript_id',
        'audio_id',
        'video_id',
        'duration',
    ];

    protected $casts = [
        'order' => 'integer',
        'content_json' => 'array',
        'metadata' => 'array',
    ];

    protected $appends = ['_id', 'start_time', 'end_time', 'image_url', 'folio_number', 'content', 'html_content'];

    /**
     * تطبيع entity_type: يقبل اسم الصنف الكامل (Book::class) ويحوّله إلى alias الـ morphMap،
     * توافقاً مع قيد chk_entity_type الذي يفرض (book|manuscript|audio|video).
     */
    public function setEntityTypeAttribute($value): void
    {
        $aliases = array_flip(\Illuminate\Database\Eloquent\Relations\Relation::morphMap());

        $this->attributes['entity_type'] = $aliases[$value] ?? $value;
    }

    protected static function booted()
    {
        static::creating(function ($node) {
            if (empty($node->type)) {
                $node->type = match ($node->entity_type) {
                    'book' => 'chapter',
                    'manuscript' => 'folio',
                    'audio', 'video' => 'segment',
                    default => 'paragraph',
                };
            }

            if (empty($node->slug)) {
                $node->slug = \App\Helpers\SlugHelper::generate($node->title) ?: Str::uuid()->toString();
            }
        });
    }

    /**
     * العلاقة مع الكيان الأصلي (كتاب، مخطوطة، صوت، فيديو)
     */
    public function entity()
    {
        return $this->morphTo();
    }

    public function book()
    {
        return $this->belongsTo(Book::class, 'entity_id');
    }

    public function audio()
    {
        return $this->belongsTo(Audio::class, 'entity_id');
    }

    public function video()
    {
        return $this->belongsTo(Video::class, 'entity_id');
    }

    public function manuscript()
    {
        return $this->belongsTo(Manuscript::class, 'entity_id');
    }

    public function getBookIdAttribute(): ?string
    {
        return $this->entity_type === 'book' ? $this->entity_id : null;
    }

    public function setBookIdAttribute($value): void
    {
        $this->attributes['entity_id'] = $value;
        $this->attributes['entity_type'] = 'book';
    }

    public function getAudioIdAttribute(): ?string
    {
        return $this->entity_type === 'audio' ? $this->entity_id : null;
    }

    public function setAudioIdAttribute($value): void
    {
        $this->attributes['entity_id'] = $value;
        $this->attributes['entity_type'] = 'audio';
    }

    public function getVideoIdAttribute(): ?string
    {
        return $this->entity_type === 'video' ? $this->entity_id : null;
    }

    public function setVideoIdAttribute($value): void
    {
        $this->attributes['entity_id'] = $value;
        $this->attributes['entity_type'] = 'video';
    }

    public function getManuscriptIdAttribute(): ?string
    {
        return $this->entity_type === 'manuscript' ? $this->entity_id : null;
    }

    public function setManuscriptIdAttribute($value): void
    {
        $this->attributes['entity_id'] = $value;
        $this->attributes['entity_type'] = 'manuscript';
    }


    /**
     * العقدة الأب
     */
    public function parent()
    {
        return $this->belongsTo(ContentNode::class, 'parent_id');
    }

    /**
     * العقد الفرعية مرتبة
     */
    public function children()
    {
        return $this->hasMany(ContentNode::class, 'parent_id')->orderBy('order');
    }

    /**
     * الشجرة الهرمية العميقة المتتالية
     */
    public function recursiveChildren()
    {
        return $this->children()->with('recursiveChildren');
    }

    /**
     * إنشاء نسخة تاريخية في جدول node_revisions (وفق الوثيقة الحاكمة 3.8).
     * يحل محل حقل versions القديم الذي كان في MongoDB.
     */
    public function createVersion(string $description = 'Manual Edit'): void
    {
        $plain = (string) ($this->plain_text ?? strip_tags((string) $this->content_html));

        \Illuminate\Support\Facades\DB::table('node_revisions')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'node_type' => 'content_node',
            'node_id' => $this->getKey(),
            'version_number' => 0, // يضبطه المحفز trg_auto_version_node_revisions
            'content_hash' => hash('sha256', $plain),
            'title' => (string) $this->title,
            'content_html' => $this->content_html,
            'content_json' => $this->content_json !== null ? json_encode($this->content_json, JSON_UNESCAPED_UNICODE) : null,
            'plain_text' => $this->plain_text,
            'word_count' => (int) ($this->word_count ?? 0),
            'char_count' => (int) ($this->char_count ?? 0),
            'change_summary' => $description,
            'created_by' => auth()->id(),
            'created_at' => now(),
        ]);
    }

    /**
     * توافقية: versions تُقرأ من جدول node_revisions بالترتيب الزمني.
     */
    public function getVersionsAttribute(): ?array
    {
        $rows = \Illuminate\Support\Facades\DB::table('node_revisions')
            ->where('node_id', $this->getKey())
            ->where('node_type', 'content_node')
            ->orderBy('version_number')
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        return $rows->map(fn ($r) => [
                'content_html' => $r->content_html,
                'content_json' => $r->content_json !== null ? json_decode($r->content_json, true) : null,
                'content_blocks' => $r->content_json !== null ? json_decode($r->content_json, true) : [],
                'metadata' => null,
                'created_at' => $r->created_at,
                'description' => $r->change_summary,
                'version_number' => $r->version_number,
            ])
            ->all();
    }

    // ==================== Accessors & Mutators مساعدة للتوافق السلس ====================

    /**
     * خاصية _id متوافقة مع الأنظمة السابقة
     */
    public function getIdAttribute(): ?string
    {
        return isset($this->attributes['id']) ? (string) $this->attributes['id'] : null;
    }

    public function get_IdAttribute(): ?string
    {
        return $this->id;
    }

    public function set_IdAttribute($value): void
    {
        $this->attributes['id'] = $value;
    }

    public function setAttribute($key, $value)
    {
        if ($key === '_id') {
            $key = 'id';
        }
        return parent::setAttribute($key, $value);
    }

    public function getAttribute($key)
    {
        if ($key === '_id') {
            return (string) parent::getAttribute('id');
        }
        return parent::getAttribute($key);
    }

    /**
     * خاصية المحتوى (content) متوافقة مع الأنظمة السابقة
     */
    public function getContentAttribute(): ?string
    {
        return $this->content_html ?? $this->plain_text;
    }

    public function setContentAttribute(?string $value): void
    {
        $this->attributes['content_html'] = $value;
        $this->attributes['plain_text'] = $value ? strip_tags($value) : null;
    }

    public function getHtmlContentAttribute(): ?string
    {
        return $this->content_html;
    }

    public function setHtmlContentAttribute(?string $value): void
    {
        $this->setContentAttribute($value);
    }

    /**
     * خاصية مجموعات المحتوى المنظم (content_blocks) متوافقة مع الأنظمة السابقة
     */
    public function getContentBlocksAttribute(): array
    {
        return $this->content_json ?? [];
    }

    public function setContentBlocksAttribute(?array $value): void
    {
        $this->attributes['content_json'] = json_encode($value ?? []);
    }

    /**
     * خاصية json_content متوافقة مع محرر النصوص الموحد
     */
    public function getJsonContentAttribute(): ?array
    {
        return $this->content_json;
    }

    public function setJsonContentAttribute(?array $value): void
    {
        $this->content_json = $value;
    }
}


