<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'report_version_id',
    'storage_path',
    'original_filename',
    'mime_type',
    'file_size_bytes',
    'uploaded_at',
])]
class ReportAttachment extends Model
{
    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
            'file_size_bytes' => 'integer',
        ];
    }

    public function reportVersion(): BelongsTo
    {
        return $this->belongsTo(ReportVersion::class, 'report_version_id');
    }
}