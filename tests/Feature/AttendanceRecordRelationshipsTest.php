<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Internship;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\TestCase;

class AttendanceRecordRelationshipsTest extends TestCase
{
    public function test_attendance_record_belongs_to_its_internship(): void
    {
        $attendanceRecord = new AttendanceRecord;
        $relation = $attendanceRecord->internship();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertSame(Internship::class, $relation->getRelated()::class);
        $this->assertSame('internship_id', $relation->getForeignKeyName());
        $this->assertSame('attendance_records', $attendanceRecord->getTable());
    }
}
