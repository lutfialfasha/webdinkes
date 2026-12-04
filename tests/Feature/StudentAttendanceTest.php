<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00:00', 'Asia/Makassar'));
    }

    public function test_student_can_check_in_with_valid_gps_and_server_owned_values(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-25 08:30:00', 'Asia/Makassar'));
        $student = $this->createStudent();
        $internship = $this->createInternship($student);

        $response = $this->actingAs($student, 'web')->post(route('dashboard.student.check-in'), [
            ...$this->validGps(),
            'internship_id' => 999,
            'student_id' => 999,
            'attendance_date' => '2000-01-01',
            'timestamp' => '2000-01-01 00:00:00',
            'distance' => 999999,
            'status' => 'completed',
            'location_validated' => false,
        ]);

        $record = AttendanceRecord::query()->sole();
        $response->assertRedirect(route('dashboard.student'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendance_records', [
            'internship_id' => $internship->id,
            'check_in_at' => '2026-11-25 08:30:00',
            'check_in_location_validated' => true,
            'check_in_validation_reason' => 'within_geofence',
            'check_in_office_latitude' => '-3.3369110',
            'check_in_office_longitude' => '114.6318490',
            'check_in_geofence_radius_meters' => (int) config('attendance.office.radius_meters'),
            'status' => 'checked_in',
        ]);
        $this->assertSame('2026-11-25', $record->attendance_date->toDateString());
        $this->assertSame(0, $record->check_in_distance_meters);
        $this->assertSame(-3.336911, $record->check_in_latitude);
    }

    public function test_check_in_is_rejected_outside_the_office_radius(): void
    {
        $student = $this->createStudent();
        $this->createInternship($student);

        $this->actingAs($student, 'web')->from(route('dashboard.student'))
            ->post(route('dashboard.student.check-in'), $this->validGps([
                'latitude' => -3.336911,
                'longitude' => 114.6345,
            ]))
            ->assertSessionHasErrors('latitude');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_check_in_is_rejected_when_gps_accuracy_exceeds_thirty_meters(): void
    {
        $student = $this->createStudent();
        $this->createInternship($student);

        $this->actingAs($student, 'web')->from(route('dashboard.student'))
            ->post(route('dashboard.student.check-in'), $this->validGps(['accuracy' => 30.01]))
            ->assertSessionHasErrors('accuracy');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_check_in_rejects_invalid_coordinates_and_does_not_create_an_attendance_record(): void
    {
        $student = $this->createStudent();
        $this->createInternship($student);

        $this->actingAs($student, 'web')->from(route('dashboard.student'))
            ->post(route('dashboard.student.check-in'), $this->validGps(['latitude' => 91]))
            ->assertSessionHasErrors('latitude');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_student_cannot_check_in_twice_on_the_same_local_date(): void
    {
        $student = $this->createStudent();
        $internship = $this->createInternship($student);
        $this->createAttendanceRecord($internship, '2026-11-25');

        $this->actingAs($student, 'web')->from(route('dashboard.student'))
            ->post(route('dashboard.student.check-in'), $this->validGps())
            ->assertSessionHasErrors('attendance');

        $this->assertDatabaseCount('attendance_records', 1);
    }

    public function test_student_can_check_out_after_a_valid_check_in_using_a_new_location(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-25 17:15:00', 'Asia/Makassar'));
        $student = $this->createStudent();
        $internship = $this->createInternship($student);
        $record = $this->createAttendanceRecord($internship, '2026-11-25', true);

        $this->actingAs($student, 'web')->post(route('dashboard.student.check-out'), $this->validGps([
            'latitude' => -3.33691,
            'longitude' => 114.63184,
            'accuracy' => 7.5,
        ]))->assertRedirect(route('dashboard.student'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'check_out_at' => '2026-11-25 17:15:00',
            'check_out_latitude' => '-3.3369100',
            'check_out_longitude' => '114.6318400',
            'check_out_accuracy_meters' => '7.50',
            'check_out_location_validated' => true,
            'check_out_validation_reason' => 'within_geofence',
            'check_out_office_latitude' => '-3.3369110',
            'check_out_office_longitude' => '114.6318490',
            'check_out_geofence_radius_meters' => (int) config('attendance.office.radius_meters'),
            'status' => 'completed',
        ]);
    }

    public function test_student_cannot_check_out_before_check_in(): void
    {
        $student = $this->createStudent();
        $this->createInternship($student);

        $this->actingAs($student, 'web')->from(route('dashboard.student'))
            ->post(route('dashboard.student.check-out'), $this->validGps())
            ->assertSessionHasErrors('attendance');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_student_cannot_check_out_twice(): void
    {
        $student = $this->createStudent();
        $internship = $this->createInternship($student);
        $record = $this->createAttendanceRecord($internship, '2026-11-25', true);
        $record->check_out_at = '2026-11-25 16:00:00';
        $record->status = 'completed';
        $record->save();

        $this->actingAs($student, 'web')->from(route('dashboard.student'))
            ->post(route('dashboard.student.check-out'), $this->validGps())
            ->assertSessionHasErrors('attendance');

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'check_out_at' => '2026-11-25 16:00:00',
        ]);
    }

    public function test_student_dashboard_displays_only_their_own_periods_and_attendance(): void
    {
        $student = $this->createStudent('Mahasiswa Pemilik');
        $otherStudent = $this->createStudent('Mahasiswa Lain');
        $ownInternship = $this->createInternship($student, 'Unit Pemilik');
        $this->createInternship($student, 'Unit Riwayat', '2026-10-01', '2026-11-24');
        $otherInternship = $this->createInternship($otherStudent, 'Unit Privat');
        $this->createAttendanceRecord($ownInternship, '2026-11-24');
        $this->createAttendanceRecord($otherInternship, '2026-11-24');

        $this->actingAs($student, 'web')->get(route('dashboard.student'))
            ->assertOk()
            ->assertSee('Mahasiswa Pemilik')
            ->assertSee('Unit Pemilik')
            ->assertSee('Unit Riwayat')
            ->assertSee('Ambil Lokasi & Check-In')
            ->assertDontSee('Unit Privat')
            ->assertDontSee('Mahasiswa Lain');

        $this->actingAs($student, 'web')->get(route('dashboard.student.check-in'))
            ->assertMethodNotAllowed();
    }

    public function test_upcoming_and_completed_periods_cannot_record_attendance(): void
    {
        $student = $this->createStudent();
        $upcoming = $this->createInternship($student, 'Periode Mendatang', '2026-11-26', '2026-12-10');
        $completed = $this->createInternship($student, 'Periode Selesai', '2026-11-01', '2026-11-24');

        foreach ([$upcoming, $completed] as $internship) {
            $this->actingAs($student, 'web')->from(route('dashboard.student'))
                ->post(route('dashboard.student.check-in'), $this->validGps())
                ->assertSessionHasErrors('attendance');
        }

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_gps_failure_without_coordinates_does_not_create_a_valid_attendance(): void
    {
        $student = $this->createStudent();
        $this->createInternship($student);

        $this->actingAs($student, 'web')->from(route('dashboard.student'))
            ->post(route('dashboard.student.check-in'), [])
            ->assertSessionHasErrors(['latitude', 'longitude', 'accuracy']);

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_multiple_active_periods_block_attendance_and_show_an_admin_notice(): void
    {
        $student = $this->createStudent();
        $this->createInternship($student, 'Unit Satu');
        $this->createInternship($student, 'Unit Dua');

        $this->actingAs($student, 'web')->get(route('dashboard.student'))
            ->assertOk()
            ->assertSee('Absensi Kantor')
            ->assertSee('Ada lebih dari satu periode magang yang aktif.')
            ->assertSee('Tombol absensi dinonaktifkan.')
            ->assertDontSee('Ambil Lokasi & Check-In');

        $this->actingAs($student, 'web')->from(route('dashboard.student'))
            ->post(route('dashboard.student.check-in'), $this->validGps())
            ->assertSessionHasErrors('attendance');
    }

    public function test_non_student_cannot_access_student_attendance_endpoints(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.student'))
            ->assertForbidden();

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.student.check-in'), $this->validGps())
            ->assertForbidden();
    }

    public function test_inactive_student_cannot_record_attendance(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'is_active' => false,
        ]);
        $this->createInternship($student);

        $this->actingAs($student, 'web')
            ->post(route('dashboard.student.check-in'), $this->validGps())
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('attendance_records', 0);
    }

    /**
     * @return array{latitude: float, longitude: float, accuracy: float}
     */
    private function validGps(array $overrides = []): array
    {
        return array_merge([
            'latitude' => -3.336911,
            'longitude' => 114.631849,
            'accuracy' => 8.5,
        ], $overrides);
    }

    private function createStudent(string $name = 'Mahasiswa Uji'): User
    {
        return User::factory()->create([
            'name' => $name,
            'role' => 'student',
            'is_active' => true,
        ]);
    }

    private function createInternship(
        User $student,
        string $unitName = 'Unit Uji',
        string $startDate = '2026-11-01',
        string $endDate = '2026-12-01',
    ): Internship {
        $application = new InternApplication;
        $application->applicant_id = $student->id;
        $application->applicant_name = $student->name;
        $application->applicant_email = $student->email;
        $application->applicant_phone = '08123456789';
        $application->institution_name = 'Institusi Uji';
        $application->status = config('intern-applications.codes.accepted');
        $application->submitted_at = now();
        $application->save();

        $internship = new Internship;
        $internship->intern_application_id = $application->id;
        $internship->student_id = $student->id;
        $internship->start_date = $startDate;
        $internship->end_date = $endDate;
        $internship->unit_name = $unitName;
        $internship->status = 'active';
        $internship->save();

        return $internship;
    }

    private function createAttendanceRecord(Internship $internship, string $date, bool $withCheckIn = false): AttendanceRecord
    {
        $record = new AttendanceRecord;
        $record->internship_id = $internship->id;
        $record->attendance_date = $date;
        $record->status = 'checked_in';

        if ($withCheckIn) {
            $record->check_in_at = $date.' 08:00:00';
            $record->check_in_latitude = config('attendance.office.latitude');
            $record->check_in_longitude = config('attendance.office.longitude');
            $record->check_in_accuracy_meters = 8;
            $record->check_in_distance_meters = 0;
            $record->check_in_location_validated = true;
            $record->check_in_validation_reason = 'within_geofence';
            $record->check_in_office_latitude = config('attendance.office.latitude');
            $record->check_in_office_longitude = config('attendance.office.longitude');
            $record->check_in_geofence_radius_meters = config('attendance.office.radius_meters');
        }

        $record->save();

        return $record;
    }
}
