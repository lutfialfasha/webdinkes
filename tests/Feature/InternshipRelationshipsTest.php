<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\DailyReport;
use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class InternshipRelationshipsTest extends TestCase
{
    public function test_internship_relations_use_their_declared_foreign_keys(): void
    {
        $internship = new Internship;
        $relations = [
            [$internship->application(), BelongsTo::class, InternApplication::class, 'intern_application_id'],
            [$internship->student(), BelongsTo::class, User::class, 'student_id'],
            [$internship->primarySupervisor(), BelongsTo::class, User::class, 'primary_supervisor_id'],
            [$internship->fieldSupervisor(), BelongsTo::class, User::class, 'field_supervisor_id'],
            [$internship->attendanceRecords(), HasMany::class, AttendanceRecord::class, 'internship_id'],
            [$internship->dailyReports(), HasMany::class, DailyReport::class, 'internship_id'],
        ];

        foreach ($relations as [$relation, $relationType, $relatedModel, $foreignKey]) {
            $this->assertInstanceOf($relationType, $relation);
            $this->assertSame($relatedModel, $relation->getRelated()::class);
            $this->assertSame($foreignKey, $relation->getForeignKeyName());
        }

        $this->assertSame('internships', $internship->getTable());
        $this->assertSame('field_supervisor_id', (new User)->internshipsAsFieldSupervisor()->getForeignKeyName());
    }
}
