<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRequest extends Model
{
    /**
     * Kolom yang boleh diisi melalui mass assignment.
     * Status dan data verifikasi tidak boleh diisi langsung
     * oleh mahasiswa.
     */
    protected $fillable = [
        'internship_id',
        'attendance_record_id',
        'request_type',
        'start_date',
        'end_date',
        'requested_check_in_at',
        'requested_check_out_at',
        'reason',
        'evidence_path',
        'evidence_original_name',
        'evidence_mime_type',
        'evidence_size_bytes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Periode magang yang terkait dengan pengajuan.
     */
    public function internship(): BelongsTo
    {
        return $this->belongsTo(Internship::class, 'internship_id');
    }

    /**
     * Catatan absensi yang disengketakan.
     */
    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(
            AttendanceRecord::class,
            'attendance_record_id'
        );
    }

    /**
     * Pengawas yang memberikan keputusan.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
