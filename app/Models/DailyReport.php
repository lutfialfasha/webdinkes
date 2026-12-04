<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'internship_id',
    'report_date',
    'status',
])]
class DailyReport extends Model
{
    protected function casts(): array
    {
        return [
            'report_date' => 'date',
        ];
    }

    public function internship(): BelongsTo
    {
        return $this->belongsTo(Internship::class, 'internship_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ReportVersion::class, 'daily_report_id');
    }
}