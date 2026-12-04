<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternshipCertificate extends Model
{
    protected function casts(): array
    {
        return [
            'certificate_year' => 'integer',
            'sequence_number' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'final_score' => 'decimal:2',
            'show_final_score' => 'boolean',
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function internship(): BelongsTo
    {
        return $this->belongsTo(Internship::class, 'internship_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by_id');
    }

    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by_id');
    }
}
