<?php

namespace Tests\Feature;

use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\OffsiteAttendance;
use App\Models\OffsiteAttendanceAttachment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OffsiteAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-04 09:30:00', 'Asia/Makassar'));
    }

    public function test_student_can_complete_offsite_attendance_lifecycle_and_admin_can_approve(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student');
        $this->createInternship($student, $admin, $supervisor);

        // Deskripsi dikosongkan untuk memastikan kolom nullable berfungsi.
        $createResponse = $this->actingAs($student, 'web')
            ->post(route('dashboard.student.offsite-attendance.store'), [
                'activity_date' => '2026-12-04',
                'activity_name' => 'Penyuluhan Kesehatan Masyarakat',
                'activity_location' => 'Puskesmas Banjarmasin Selatan',
                'activity_description' => null,
            ]);

        $offsite = OffsiteAttendance::query()->sole();
        $createResponse->assertRedirect(route('dashboard.student.offsite-attendance.show', $offsite->id));
        $this->assertSame('in_progress', $offsite->status);
        $this->assertNull($offsite->activity_description);
        $this->assertSame('2026-12-04 09:30:00', $offsite->check_in_at?->format('Y-m-d H:i:s'));

        // Tidak boleh kirim sebelum Check-Out.
        $this->post(route('dashboard.student.offsite-attendance.submit', $offsite->id))
            ->assertSessionHasErrors('attendance');

        // Check-Out dicatat pada waktu server lebih akhir.
        $this->travelTo(CarbonImmutable::parse('2026-12-04 14:15:00', 'Asia/Makassar'));
        $this->post(route('dashboard.student.offsite-attendance.check-out', $offsite->id))
            ->assertRedirect(route('dashboard.student.offsite-attendance.show', $offsite->id))
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-12-04 14:15:00', $offsite->fresh()->check_out_at?->format('Y-m-d H:i:s'));

        // Tidak boleh kirim sebelum ada minimal satu foto dokumentasi.
        $this->post(route('dashboard.student.offsite-attendance.submit', $offsite->id))
            ->assertSessionHasErrors('attachments');

        // Unggah foto dokumentasi setelah Check-Out.
        $photo = UploadedFile::fake()->image('kegiatan-lapangan.jpg', 800, 600);
        $this->post(route('dashboard.student.offsite-attendance.attachments.store', $offsite->id), [
            'attachments' => [$photo],
        ])->assertRedirect(route('dashboard.student.offsite-attendance.show', $offsite->id))
            ->assertSessionHasNoErrors();

        $attachment = OffsiteAttendanceAttachment::query()->sole();
        Storage::disk('private')->assertExists($attachment->storage_path);

        // Final submission berhasil.
        $this->post(route('dashboard.student.offsite-attendance.submit', $offsite->id))
            ->assertRedirect(route('dashboard.student.offsite-attendance.show', $offsite->id))
            ->assertSessionHasNoErrors();

        $this->assertSame('pending_review', $offsite->fresh()->status);

        // Mahasiswa pemilik dapat mengunduh lampirannya sendiri.
        $this->get(route('dashboard.student.offsite-attendance.attachments.download', [$offsite->id, $attachment->id]))
            ->assertOk();

        // Admin yang ditugaskan dapat melihat, pratinjau, unduh, dan menyetujui.
        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.offsite-attendance.show', $offsite->id))
            ->assertOk()
            ->assertSee('Penyuluhan Kesehatan Masyarakat');

        $this->get(route('dashboard.admin.offsite-attendance.attachments.preview', [$offsite->id, $attachment->id]))
            ->assertOk();

        $this->post(route('dashboard.admin.offsite-attendance.decision', $offsite->id), [
            'decision' => 'approved',
            'reviewer_note' => 'Dokumentasi sesuai jadwal kegiatan.',
        ])->assertRedirect(route('dashboard.admin.offsite-attendance.show', $offsite->id))
            ->assertSessionHasNoErrors();

        $offsite->refresh();
        $this->assertSame('approved', $offsite->status);
        $this->assertSame($admin->id, $offsite->reviewer_id);
        $this->assertNotNull($offsite->reviewed_at);
    }

    public function test_offsite_attendance_rejects_activity_date_different_from_today(): void
    {
        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student');
        $this->createInternship($student, $admin, $supervisor);

        $this->actingAs($student, 'web')
            ->from(route('dashboard.student.offsite-attendance.create'))
            ->post(route('dashboard.student.offsite-attendance.store'), [
                'activity_date' => '2026-12-03',
                'activity_name' => 'Kegiatan Kemarin',
                'activity_location' => 'Lokasi Uji',
            ])
            ->assertSessionHasErrors('activity_date');

        $this->assertDatabaseCount('offsite_attendances', 0);
    }

    public function test_supervisor_cannot_verify_offsite_attendance_and_other_users_are_isolated(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin');
        $otherAdmin = $this->createUser('admin', 'Admin Lain');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student');
        $otherStudent = $this->createUser('student', 'Mahasiswa Lain');
        $internship = $this->createInternship($student, $admin, $supervisor);

        $offsite = $internship->offsiteAttendances()->create([
            'activity_date' => '2026-12-04',
            'activity_name' => 'Kegiatan Resmi',
            'activity_location' => 'Balai Kota',
            'activity_description' => null,
            'check_in_at' => now('Asia/Makassar'),
            'check_out_at' => now('Asia/Makassar')->addHours(2),
            'status' => 'pending_review',
            'submitted_at' => now('Asia/Makassar')->addHours(2),
            'reviewer_id' => $admin->id,
        ]);

        // Pengawas Bidang tidak boleh mengakses endpoint verifikasi tugas luar Admin.
        $this->actingAs($supervisor, 'web')
            ->get(route('dashboard.admin.offsite-attendance.index'))
            ->assertForbidden();

        $this->post(route('dashboard.admin.offsite-attendance.decision', $offsite->id), [
            'decision' => 'approved',
        ])->assertForbidden();

        // Admin lain yang tidak ditugaskan tidak boleh mengakses.
        $this->actingAs($otherAdmin, 'web')
            ->get(route('dashboard.admin.offsite-attendance.show', $offsite->id))
            ->assertNotFound();

        // Mahasiswa lain tidak boleh melihat detail.
        $this->actingAs($otherStudent, 'web')
            ->get(route('dashboard.student.offsite-attendance.show', $offsite->id))
            ->assertNotFound();
    }

    public function test_admin_rejection_requires_reviewer_note(): void
    {
        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student');
        $internship = $this->createInternship($student, $admin, $supervisor);

        $offsite = $internship->offsiteAttendances()->create([
            'activity_date' => '2026-12-04',
            'activity_name' => 'Kegiatan Resmi',
            'activity_location' => 'Balai Kota',
            'activity_description' => 'Keterangan kegiatan',
            'check_in_at' => now('Asia/Makassar'),
            'check_out_at' => now('Asia/Makassar')->addHours(2),
            'status' => 'pending_review',
            'submitted_at' => now('Asia/Makassar')->addHours(2),
            'reviewer_id' => $admin->id,
        ]);

        $offsite->attachments()->create([
            'storage_path' => 'offsite-attendance/'.$internship->id.'/dummy.jpg',
            'original_filename' => 'dummy.jpg',
            'mime_type' => 'image/jpeg',
            'file_size_bytes' => 1024,
            'uploaded_at' => now('Asia/Makassar'),
        ]);

        $this->actingAs($admin, 'web')
            ->from(route('dashboard.admin.offsite-attendance.show', $offsite->id))
            ->post(route('dashboard.admin.offsite-attendance.decision', $offsite->id), [
                'decision' => 'rejected',
                'reviewer_note' => '   ',
            ])
            ->assertSessionHasErrors('reviewer_note');

        $this->assertSame('pending_review', $offsite->fresh()->status);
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
        $application->institution_name = 'Poltekkes Banjarmasin';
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
        $internship->unit_name = 'Bidang Kesmas';
        $internship->save();

        return $internship;
    }
}
