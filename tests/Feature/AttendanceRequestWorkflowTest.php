<?php

namespace Tests\Feature;

use App\Models\AttendanceRequest;
use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-04 09:00:00', 'Asia/Makassar'));
    }

    public function test_student_can_submit_permission_with_private_evidence_and_supervisor_can_approve(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student');
        $this->createInternship($student, $admin, $supervisor);

        $evidence = UploadedFile::fake()->create('surat-izin.pdf', 150, 'application/pdf');

        $this->actingAs($student, 'web')
            ->post(route('dashboard.student.attendance-requests.store'), [
                'request_type' => 'permission',
                'start_date' => '2026-12-05',
                'end_date' => '2026-12-06',
                'reason' => 'Mengikuti ujian seminar proposal di kampus asal.',
                'evidence' => $evidence,
            ])
            ->assertRedirect(route('dashboard.student.attendance-requests.index'))
            ->assertSessionHasNoErrors();

        $attendanceRequest = AttendanceRequest::query()->sole();
        $this->assertSame('pending', $attendanceRequest->status);
        $this->assertNotNull($attendanceRequest->evidence_path);
        Storage::disk('private')->assertExists($attendanceRequest->evidence_path);

        // Pengajuan sejenis pada tanggal bertumpang tindih ditolak saat masih pending.
        $this->from(route('dashboard.student.attendance-requests.create'))
            ->post(route('dashboard.student.attendance-requests.store'), [
                'request_type' => 'permission',
                'start_date' => '2026-12-06',
                'end_date' => '2026-12-07',
                'reason' => 'Pengajuan ganda pada tanggal yang sama.',
            ])
            ->assertSessionHasErrors('start_date');

        // Pengawas Bidang yang ditugaskan dapat melihat, mengunduh bukti, dan menyetujui.
        $this->actingAs($supervisor, 'web')
            ->get(route('dashboard.supervisor.attendance-requests.show', $attendanceRequest->id))
            ->assertOk()
            ->assertSee('Mengikuti ujian seminar proposal di kampus asal.');

        $this->get(route('dashboard.supervisor.attendance-requests.evidence', $attendanceRequest->id))
            ->assertOk();

        $this->post(route('dashboard.supervisor.attendance-requests.decide', $attendanceRequest->id), [
            'decision' => 'approved',
            'reviewer_note' => 'Izin disetujui sesuai surat kampus.',
        ])->assertRedirect(route('dashboard.supervisor.attendance-requests.show', $attendanceRequest->id))
            ->assertSessionHasNoErrors();

        $attendanceRequest->refresh();
        $this->assertSame('approved', $attendanceRequest->status);
        $this->assertSame($supervisor->id, $attendanceRequest->reviewer_id);
        $this->assertNotNull($attendanceRequest->reviewed_at);
    }

    public function test_unassigned_supervisor_and_other_roles_cannot_decide_attendance_requests(): void
    {
        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $otherSupervisor = $this->createUser('supervisor', 'Pengawas Lain');
        $student = $this->createUser('student');
        $internship = $this->createInternship($student, $admin, $supervisor);

        $attendanceRequest = $internship->attendanceRequests()->create([
            'request_type' => 'sick',
            'start_date' => '2026-12-04',
            'end_date' => '2026-12-04',
            'reason' => 'Demam tinggi sejak semalam dan perlu istirahat.',
        ]);

        // Pengawas lain tidak dapat melihat atau memutuskan.
        $this->actingAs($otherSupervisor, 'web')
            ->get(route('dashboard.supervisor.attendance-requests.show', $attendanceRequest->id))
            ->assertNotFound();

        $this->post(route('dashboard.supervisor.attendance-requests.decide', $attendanceRequest->id), [
            'decision' => 'approved',
        ])->assertNotFound();

        // Mahasiswa dan Admin tidak dapat mengakses route pengawas.
        $this->actingAs($student, 'web')
            ->get(route('dashboard.supervisor.attendance-requests.index'))
            ->assertForbidden();

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.supervisor.attendance-requests.index'))
            ->assertForbidden();

        // Penolakan tanpa alasan oleh Pengawas yang berhak ditolak validasi.
        $this->actingAs($supervisor, 'web')
            ->from(route('dashboard.supervisor.attendance-requests.show', $attendanceRequest->id))
            ->post(route('dashboard.supervisor.attendance-requests.decide', $attendanceRequest->id), [
                'decision' => 'rejected',
                'reviewer_note' => '',
            ])
            ->assertSessionHasErrors('reviewer_note');

        $this->assertSame('pending', $attendanceRequest->fresh()->status);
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
        $application->institution_name = 'STIKES Sari Mulia';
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
        $internship->unit_name = 'Bidang SDK';
        $internship->save();

        return $internship;
    }
}
