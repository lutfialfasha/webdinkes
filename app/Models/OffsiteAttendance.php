<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'internship_id',
    'activity_date',
    'activity_name',
    'activity_location',
    'activity_description',
    'check_in_at',
    'check_out_at',
    'status',
    'submitted_at',
    'reviewer_id',
    'reviewer_note',
    'reviewed_at',
])]
class OffsiteAttendance extends Model
{
    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function internship(): BelongsTo
    {
        return $this->belongsTo(Internship::class, 'internship_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(
            OffsiteAttendanceAttachment::class,
            'offsite_attendance_id'
        );
    }
}