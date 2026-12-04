<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'description',
    'weight',
    'is_active',
    'sort_order',
])]
class EvaluationComponent extends Model
{
    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function evaluationItems(): HasMany
    {
        return $this->hasMany(
            InternshipEvaluationItem::class,
            'evaluation_component_id'
        );
    }
}
