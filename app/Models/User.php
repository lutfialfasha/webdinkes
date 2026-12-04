<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function submittedApplications(): HasMany
    {
        return $this->hasMany(InternApplication::class, 'applicant_id');
    }

    public function decidedApplications(): HasMany
    {
        return $this->hasMany(InternApplication::class, 'decided_by_id');
    }

    public function internshipsAsStudent(): HasMany
    {
        return $this->hasMany(Internship::class, 'student_id');
    }

    public function internshipsAsPrimarySupervisor(): HasMany
    {
        return $this->hasMany(Internship::class, 'primary_supervisor_id');
    }

    public function internshipsAsFieldSupervisor(): HasMany
    {
        return $this->hasMany(Internship::class, 'field_supervisor_id');
    }

    public function authoredReportVersions(): HasMany
    {
        return $this->hasMany(ReportVersion::class, 'author_id');
    }

    public function reviewedReportReviews(): HasMany
    {
        return $this->hasMany(ReportReview::class, 'reviewer_id');
    }

    public function evaluationsAsEvaluator(): HasMany
    {
        return $this->hasMany(InternshipEvaluation::class, 'evaluator_id');
    }

    public function reviewedAttendanceRequests(): HasMany
    {
        return $this->hasMany(AttendanceRequest::class, 'reviewer_id');
    }
}
