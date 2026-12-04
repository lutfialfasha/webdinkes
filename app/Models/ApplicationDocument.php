<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationDocument extends Model
{
    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
            'file_size_bytes' => 'integer',
        ];
    }

    public function internApplication(): BelongsTo
    {
        return $this->belongsTo(InternApplication::class, 'intern_application_id');
    }
}
