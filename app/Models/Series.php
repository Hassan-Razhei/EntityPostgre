<?php

namespace App\Models;

use App\Traits\HasPolymorphicRelations;
use App\Traits\TaxonomyRelationships;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * @property string $id
 * @property string $title
 * @property string|null $description
 * @property int $order_column
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection $entities
 */
class Series extends Model
{
    use HasFactory;
    use HasPolymorphicRelations;
    use HasUuids, TaxonomyRelationships;

    protected function getTaxonomyPivotTable(): string
    {
        return 'seriables';
    }

    protected $fillable = [
        'title',
        'description',
        'order_column',
    ];

    /**
     * Get all entities in this series.
     */
    public function getEntitiesAttribute()
    {
        return $this->getEntitiesFromSeries();
    }

    /**
     * Add entity to series
     */
    public function addEntity($entity, $position = null)
    {
        $currentMax = $this->entities->max(function ($entity) {
            return $entity->pivot_data['position'] ?? 0;
        }) ?? 0;

        return $this->attachToEntity($entity, 'series', [
            'position' => $position ?? ($currentMax + 1),
        ]);
    }
}
