<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'attendance_appeal_id',
    'storage_path',
    'original_filename',
    'mime_type',
    'file_size_bytes',
    'uploaded_at',
])]
class AttendanceAppealAttachment extends Model
{
    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    public function attendanceAppeal(): BelongsTo
    {
        return $this->belongsTo(
            AttendanceAppeal::class,
            'attendance_appeal_id'
        );
    }
}