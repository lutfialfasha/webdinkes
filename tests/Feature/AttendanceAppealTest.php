<?php

namespace Tests\Feature;

use App\Models\AttendanceAppeal;
use App\Models\AttendanceAppealAttachment;
use App\Models\AttendanceCorrectionAudit;
use App\Models\AttendanceRecord;
use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceAppealTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-04 10:00:00', 'Asia/Makassar'));
    }

    public function test_student_can_submit_appeal_and_admin_approval_records_official_attendance_with_audit(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student');
        $internship = $this->createInternship($student, $admin, $supervisor);

        $photo = UploadedFile::fake()->image('bukti-hadir.png', 640, 480);

        $response = $this->actingAs($student, 'web')
            ->post(route('dashboard.student.attendance-appeals.store'), [
                'attendance_date' => '2026-12-03',
                'reason' => 'Saya hadir di kantor sejak pukul 08:00 WITA namun sinyal GPS bermasalah saat Check-In.',
                'attachments' => [$photo],
            ]);

        $appeal = AttendanceAppeal::query()->sole();
        $attachment = AttendanceAppealAttachment::query()->sole();

        $response->assertRedirect(route('dashboard.student.attendance-appeals.show', $appeal->id))
            ->assertSessionHasNoErrors();
        Storage::disk('private')->assertExists($attachment->storage_path);
        $this->assertSame('pending', $appeal->status);

        // Pengajuan sanggah ganda untuk tanggal yang sama ditolak.
        $this->from(route('dashboard.student.attendance-appeals.create'))
            ->post(route('dashboard.student.attendance-appeals.store'), [
                'attendance_date' => '2026-12-03',
                'reason' => 'Mengajukan ulang sanggahan untuk tanggal yang sama.',
                'attachments' => [UploadedFile::fake()->image('bukti-2.jpg')],
            ])
            ->assertSessionHasErrors('attendance_date');

        // Admin menyetujui sanggah.
        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.attendance-appeals.decision', $appeal->id), [
                'decision' => 'approved',
                'reviewer_note' => 'Terverifikasi pada daftar hadir piket.',
            ])
            ->assertRedirect(route('dashboard.admin.attendance-appeals.show', $appeal->id))
            ->assertSessionHasNoErrors();

        $appeal->refresh();
        $this->assertSame('approved', $appeal->status);
        $this->assertNotNull($appeal->attendance_record_id);

        // Catatan kehadiran resmi terbentuk tanpa koordinat GPS fiktif.
        $record = AttendanceRecord::query()->sole();
        $this->assertSame($internship->id, $record->internship_id);
        $this->assertSame('2026-12-03', $record->attendance_date->toDateString());
        $this->assertSame('appeal_approved', $record->status);
        $this->assertNull($record->check_in_at);
        $this->assertNull($record->check_in_latitude);

        // Audit trail tersimpan.
        $audit = AttendanceCorrectionAudit::query()->sole();
        $this->assertSame($record->id, $audit->attendance_record_id);
        $this->assertSame($admin->id, $audit->actor_admin_id);
        $this->assertSame('appeal_approved', $audit->action_type);
        $this->assertFalse($audit->before_values['exists']);
        $this->assertSame('appeal_approved', $audit->after_values['status']);

        // Dashboard mahasiswa menampilkan status hadir hasil sanggah.
        $this->actingAs($student, 'web')
            ->get(route('dashboard.student'))
            ->assertOk()
            ->assertSee('Hadir (Sanggah Disetujui)');
    }

    public function test_appeal_approval_preserves_original_gps_and_timestamps_when_record_already_exists(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student');
        $internship = $this->createInternship($student, $admin, $supervisor);

        $existingRecord = new AttendanceRecord;
        $existingRecord->internship_id = $internship->id;
        $existingRecord->attendance_date = '2026-12-02';
        $existingRecord->check_in_at = '2026-12-02 08:05:00';
        $existingRecord->check_in_latitude = -3.336911;
        $existingRecord->check_in_longitude = 114.631849;
        $existingRecord->check_in_accuracy_meters = 10;
        $existingRecord->check_in_distance_meters = 0;
        $existingRecord->check_in_location_validated = true;
        $existingRecord->check_in_validation_reason = 'within_geofence';
        $existingRecord->status = 'checked_in';
        $existingRecord->save();

        $this->actingAs($student, 'web')
            ->post(route('dashboard.student.attendance-appeals.store'), [
                'attendance_date' => '2026-12-02',
                'reason' => 'Kendala aplikasi saat hendak melakukan Check-Out sore.',
                'attachments' => [UploadedFile::fake()->image('bukti.jpg')],
            ])
            ->assertSessionHasNoErrors();

        $appeal = AttendanceAppeal::query()->sole();
        $this->assertSame($existingRecord->id, $appeal->attendance_record_id);

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.attendance-appeals.decision', $appeal->id), [
                'decision' => 'approved',
                'reviewer_note' => 'Diterima sesuai konfirmasi unit.',
            ])
            ->assertSessionHasNoErrors();

        $existingRecord->refresh();
        $this->assertSame('appeal_approved', $existingRecord->status);
        $this->assertSame('2026-12-02 08:05:00', $existingRecord->check_in_at?->format('Y-m-d H:i:s'));
        $this->assertSame(-3.336911, (float) $existingRecord->check_in_latitude);

        $audit = AttendanceCorrectionAudit::query()->sole();
        $this->assertSame('checked_in', $audit->before_values['status']);
        $this->assertSame('appeal_approved', $audit->after_values['status']);
    }

    public function test_appeal_rejection_requires_note_and_other_roles_are_blocked(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin');
        $otherAdmin = $this->createUser('admin', 'Admin Lain');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student');
        $otherStudent = $this->createUser('student', 'Mahasiswa Lain');
        $this->createInternship($student, $admin, $supervisor);

        $this->actingAs($student, 'web')
            ->post(route('dashboard.student.attendance-appeals.store'), [
                'attendance_date' => '2026-12-03',
                'reason' => 'Alasan sanggah yang cukup panjang dan valid.',
                'attachments' => [UploadedFile::fake()->image('bukti.jpg')],
            ])
            ->assertSessionHasNoErrors();

        $appeal = AttendanceAppeal::query()->sole();

        // Pengawas Bidang tidak boleh mengakses endpoint verifikasi sanggah Admin.
        $this->actingAs($supervisor, 'web')
            ->get(route('dashboard.admin.attendance-appeals.index'))
            ->assertForbidden();

        // Admin lain yang tidak ditugaskan tidak dapat membuka atau memutuskan.
        $this->actingAs($otherAdmin, 'web')
            ->get(route('dashboard.admin.attendance-appeals.show', $appeal->id))
            ->assertNotFound();

        // Mahasiswa lain tidak dapat mengakses sanggah milik orang lain.
        $this->actingAs($otherStudent, 'web')
            ->get(route('dashboard.student.attendance-appeals.show', $appeal->id))
            ->assertNotFound();

        // Penolakan tanpa catatan ditolak validasi.
        $this->actingAs($admin, 'web')
            ->from(route('dashboard.admin.attendance-appeals.show', $appeal->id))
            ->post(route('dashboard.admin.attendance-appeals.decision', $appeal->id), [
                'decision' => 'rejected',
                'reviewer_note' => '',
            ])
            ->assertSessionHasErrors('reviewer_note');

        $this->assertSame('pending', $appeal->fresh()->status);
        $this->assertDatabaseCount('attendance_records', 0);
    }

    private function createUser(string $role, string $name = 'Pengguna Uji'): User
    {
        return User::factory()->create([
            'name' => $name,
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function createInternship(User $student, User $admin, User $supervisor): Internship
    {
        $application = new InternApplication;
        $application->applicant_id = $student->id;
        $application->applicant_name = $student->name;
        $application->applicant_email = $student->email;
        $application->applicant_phone = '08123456789';
        $application->institution_name = 'Universitas Lambung Mangkurat';
        $application->status = config('intern-applications.codes.accepted');
        $application->submitted_at = now();
        $application->save();

        $internship = new Internship;
        $internship->intern_application_id = $application->id;
        $internship->student_id = $student->id;
        $internship->primary_supervisor_id = $admin->id;
        $internship->field_supervisor_id = $supervisor->id;
        $internship->start_date = '2026-12-01';
        $internship->end_date = '2026-12-31';
        $internship->unit_name = 'Bidang P2P';
        $internship->save();

        return $internship;
    }
}
