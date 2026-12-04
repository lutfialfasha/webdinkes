<?php

namespace Tests\Feature;

use App\Models\DailyReport;
use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\ReportAttachment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DailyReportWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-04 15:00:00', 'Asia/Makassar'));
    }

    public function test_student_can_submit_report_revise_after_supervisor_feedback_and_get_approved(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student');
        $this->createInternship($student, $admin, $supervisor);

        $attachmentFile = UploadedFile::fake()->image('laporan-v1.png', 640, 480);

        // Mahasiswa mengirim laporan versi 1.
        $this->actingAs($student, 'web')
            ->post(route('dashboard.student.daily-reports.store'), [
                'report_date' => '2026-12-04',
                'activity_description' => 'Melakukan input data rekapitulasi imunisasi balita dan arsip surat masuk.',
                'attachments' => [$attachmentFile],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $report = DailyReport::query()->sole();
        $attachment = ReportAttachment::query()->sole();
        $this->assertSame('pending_review', $report->status);
        $this->assertSame(1, $report->versions()->count());
        Storage::disk('private')->assertExists($attachment->storage_path);

        // Tidak boleh membuat laporan baru pada tanggal yang sama saat masih pending_review.
        $this->from(route('dashboard.student.daily-reports.create'))
            ->post(route('dashboard.student.daily-reports.store'), [
                'report_date' => '2026-12-04',
                'activity_description' => 'Percobaan mengirim laporan ganda pada tanggal yang sama.',
            ])
            ->assertSessionHasErrors('report_date');

        // Pengawas Bidang dapat mengunduh & pratinjau lampiran serta meminta revisi.
        $this->actingAs($supervisor, 'web')
            ->get(route('dashboard.supervisor.daily-reports.attachments.download', [$report->id, $attachment->id]))
            ->assertOk();

        $this->get(route('dashboard.supervisor.daily-reports.attachments.preview', [$report->id, $attachment->id]))
            ->assertOk();

        $this->post(route('dashboard.supervisor.daily-reports.decision', $report->id), [
            'decision' => 'revision_requested',
            'reviewer_note' => 'Mohon lengkapi jumlah data yang direkap.',
        ])->assertRedirect(route('dashboard.supervisor.daily-reports.show', $report->id))
            ->assertSessionHasNoErrors();

        $this->assertSame('revision_requested', $report->fresh()->status);

        // Mahasiswa mengirim versi revisi (versi 2).
        $this->actingAs($student, 'web')
            ->post(route('dashboard.student.daily-reports.store'), [
                'daily_report_id' => $report->id,
                'report_date' => '2026-12-04',
                'activity_description' => 'Melakukan input 45 data rekapitulasi imunisasi balita dan mengarsipkan 12 surat masuk.',
            ])
            ->assertRedirect(route('dashboard.student.daily-reports.show', $report->id))
            ->assertSessionHasNoErrors();

        $report->refresh();
        $this->assertSame('pending_review', $report->status);
        $this->assertSame(2, $report->versions()->count());

        // Pengawas Bidang menyetujui versi 2.
        $this->actingAs($supervisor, 'web')
            ->post(route('dashboard.supervisor.daily-reports.decision', $report->id), [
                'decision' => 'approved',
                'reviewer_note' => 'Sudah lengkap dan sesuai.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('approved', $report->fresh()->status);
    }

    public function test_unassigned_supervisor_and_other_students_cannot_access_report_or_attachments(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $otherSupervisor = $this->createUser('supervisor', 'Pengawas Lain');
        $student = $this->createUser('student');
        $otherStudent = $this->createUser('student', 'Mahasiswa Lain');
        $this->createInternship($student, $admin, $supervisor);

        $this->actingAs($student, 'web')
            ->post(route('dashboard.student.daily-reports.store'), [
                'report_date' => '2026-12-04',
                'activity_description' => 'Kegiatan harian mahasiswa yang bersifat privat.',
                'attachments' => [UploadedFile::fake()->image('privat.jpg')],
            ])
            ->assertSessionHasNoErrors();

        $report = DailyReport::query()->sole();
        $attachment = ReportAttachment::query()->sole();

        $this->actingAs($otherStudent, 'web')
            ->get(route('dashboard.student.daily-reports.show', $report->id))
            ->assertNotFound();

        $this->get(route('dashboard.student.daily-reports.attachments.download', [$report->id, $attachment->id]))
            ->assertNotFound();

        $this->actingAs($otherSupervisor, 'web')
            ->get(route('dashboard.supervisor.daily-reports.show', $report->id))
            ->assertNotFound();

        $this->post(route('dashboard.supervisor.daily-reports.decision', $report->id), [
            'decision' => 'approved',
        ])->assertNotFound();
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
        $application->institution_name = 'Politeknik Negeri Banjarmasin';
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
        $internship->unit_name = 'Subbag Umum';
        $internship->save();

        return $internship;
    }
}
