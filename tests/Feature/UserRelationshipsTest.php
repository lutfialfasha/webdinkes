<?php

namespace Tests\Feature;

use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\ReportReview;
use App\Models\ReportVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class UserRelationshipsTest extends TestCase
{
    public function test_user_relations_use_their_declared_foreign_keys(): void
    {
        $user = new User;
        $relations = [
            [$user->submittedApplications(), InternApplication::class, 'applicant_id'],
            [$user->decidedApplications(), InternApplication::class, 'decided_by_id'],
            [$user->internshipsAsStudent(), Internship::class, 'student_id'],
            [$user->internshipsAsPrimarySupervisor(), Internship::class, 'primary_supervisor_id'],
            [$user->authoredReportVersions(), ReportVersion::class, 'author_id'],
            [$user->reviewedReportReviews(), ReportReview::class, 'reviewer_id'],
        ];

        foreach ($relations as [$relation, $relatedModel, $foreignKey]) {
            $this->assertInstanceOf(HasMany::class, $relation);
            $this->assertSame($relatedModel, $relation->getRelated()::class);
            $this->assertSame($foreignKey, $relation->getForeignKeyName());
        }

        $this->assertSame('users', $user->getTable());
    }
}
