<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $title
 * @property string $slug
 * @property string $author
 * @property string|null $isbn
 * @property string|null $description
 * @property string|null $cover_path
 * @property string|null $file_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $display_name
 */
class Book extends Entity
{
    use HasFactory;

    protected $table = 'books';

    protected $fillable = [
        'title',
        'slug',
        'author',
        'isbn',
        'status',
        'is_restricted',
        'description',
        'cover_path',
        'file_path',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'is_restricted' => 'boolean',
        ];
    }

    /**
     * الخصائص الخاصة بالكتاب
     */
    public function getDisplayNameAttribute(): string
    {
        return "{$this->title} - {$this->author}";
    }

    /**
     * العلاقة مع المواضيع (Topics)
     */
    public function topics()
    {
        return $this->belongsToMany(Topic::class, 'book_topic');
    }
}
