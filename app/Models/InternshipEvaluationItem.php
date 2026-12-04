<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'internship_evaluation_id',
    'evaluation_component_id',
    'component_name',
    'weight',
    'score',
    'note',
])]
class InternshipEvaluationItem extends Model
{
    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'score' => 'decimal:2',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(
            InternshipEvaluation::class,
            'internship_evaluation_id'
        );
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(
            EvaluationComponent::class,
            'evaluation_component_id'
        );
    }
}
