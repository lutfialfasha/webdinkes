<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class Internship extends Model
{
    protected static function booted(): void
    {
        static::saving(function (self $internship): void {
            $internship->status = $internship->currentStatus();
        });
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(InternApplication::class, 'intern_application_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function primarySupervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'primary_supervisor_id');
    }

    public function fieldSupervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'field_supervisor_id');
    }

    public function currentStatus(): string
    {
        if (! $this->start_date instanceof CarbonInterface || ! $this->end_date instanceof CarbonInterface) {
            throw new LogicException('Tanggal mulai dan tanggal selesai diperlukan untuk menghitung status internship.');
        }

        $timezone = (string) config('app.timezone', 'UTC');
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $startDate = CarbonImmutable::parse($this->start_date->toDateString(), $timezone);
        $endDate = CarbonImmutable::parse($this->end_date->toDateString(), $timezone);

        if ($today->lt($startDate)) {
            return (string) config('internships.statuses.upcoming.code');
        }

        if ($today->gt($endDate)) {
            return (string) config('internships.statuses.completed.code');
        }

        return (string) config('internships.statuses.active.code');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'internship_id');
    }

    public function dailyReports(): HasMany
    {
        return $this->hasMany(DailyReport::class, 'internship_id');
    }

    public function attendanceRequests(): HasMany
    {
        return $this->hasMany(AttendanceRequest::class, 'internship_id');
    }

    public function offsiteAttendances(): HasMany
    {
        return $this->hasMany(
            OffsiteAttendance::class,
            'internship_id'
        );
    }

    public function attendanceAppeals(): HasMany
    {
        return $this->hasMany(
            AttendanceAppeal::class,
            'internship_id'
        );
    }

    public function evaluation(): HasOne
    {
        return $this->hasOne(
            InternshipEvaluation::class,
            'internship_id'
        );
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(
            InternshipCertificate::class,
            'internship_id'
        );
    }

    public function activeCertificate(): HasOne
    {
        return $this->hasOne(
            InternshipCertificate::class,
            'internship_id'
        )->where('status', 'issued');
    }
}
