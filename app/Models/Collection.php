<?php

namespace App\Models;

use App\Traits\HasPolymorphicRelations;
use App\Traits\TaxonomyRelationships;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $name
 * @property string $user_id
 * @property string|null $description
 * @property bool $is_public
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read \Illuminate\Support\Collection $entities
 */
class Collection extends Model
{
    use HasFactory;
    use HasPolymorphicRelations;
    use HasUuids, TaxonomyRelationships;

    protected function getTaxonomyPivotTable(): string
    {
        return 'collectables';
    }

    protected $fillable = ['name', 'user_id', 'description', 'is_public'];

    /**
     * Get the user that owns the collection.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Accessor للـ Entities
     */
    public function getEntitiesAttribute()
    {
        return $this->getEntitiesFromCollections();
    }

    /**
     * إضافة entity مع order_column
     */
    public function addEntity($entity)
    {
        $currentMax = $this->entities->max(function ($entity) {
            return $entity->pivot_data['order_column'] ?? 0;
        }) ?? 0;

        return $this->attachToEntity($entity, 'collections', [
            'order_column' => $currentMax + 1,
            'added_at' => now(),
        ]);
    }
}
