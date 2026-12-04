<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceRecord extends Model
{
    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'check_in_location_validated' => 'boolean',
            'check_out_location_validated' => 'boolean',
            'check_in_geofence_radius_meters' => 'integer',
            'check_out_geofence_radius_meters' => 'integer',
        ];
    }

    public function internship(): BelongsTo
    {
        return $this->belongsTo(Internship::class, 'internship_id');
    }

    public function correctionAudits(): HasMany
    {
        return $this->hasMany(AttendanceCorrectionAudit::class, 'attendance_record_id');
    }
    public function attendanceRequests(): HasMany
    {
    return $this->hasMany(AttendanceRequest::class, 'attendance_record_id');
    }
    public function attendanceAppeals(): HasMany
    {
    return $this->hasMany(
        AttendanceAppeal::class,
        'attendance_record_id'
    );
    }
}
