<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'institution_name',
    'institution_address',
    'number_prefix',
    'signer_name',
    'signer_title',
    'signer_nip',
    'require_submitted_evaluation',
    'show_final_score',
])]
class CertificateSetting extends Model
{
    protected function casts(): array
    {
        return [
            'require_submitted_evaluation' => 'boolean',
            'show_final_score' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    public static function current(): self
    {
        if (! Schema::hasTable('certificate_settings')) {
            return self::defaultAttributesInstance();
        }

        return self::query()->orderBy('id')->first() ?? self::defaultAttributesInstance();
    }

    private static function defaultAttributesInstance(): self
    {
        return new self([
            'institution_name' => 'Dinas Kesehatan Kota Banjarmasin',
            'number_prefix' => 'SERTIFIKAT/MAGANG/DINKES-BJM',
            'require_submitted_evaluation' => true,
            'show_final_score' => true,
        ]);
    }
}
