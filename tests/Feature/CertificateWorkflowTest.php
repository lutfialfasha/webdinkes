<?php

namespace Tests\Feature;

use App\Models\CertificateSetting;
use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\InternshipCertificate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificateWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-04 10:00:00', 'Asia/Makassar'));
    }

    public function test_admin_can_configure_certificate_settings_and_issue_pdf_for_completed_internship(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student', 'Mahasiswa Sertifikat');
        $internship = $this->createInternship($student, $admin, $supervisor, '2026-11-01', '2026-11-30', true);

        $logo = UploadedFile::fake()->image('logo.png', 150, 150);
        $signature = UploadedFile::fake()->image('ttd.png', 200, 80);

        $this->actingAs($admin, 'web')
            ->put(route('dashboard.admin.certificates.settings.update'), [
                'institution_name' => 'Dinas Kesehatan Kota Banjarmasin',
                'institution_address' => 'Jl. Pramuka No. 1 Banjarmasin',
                'number_prefix' => '420/MAGANG/DINKES-BJM',
                'signer_name' => 'Pejabat Penandatangan Uji',
                'signer_title' => 'Jabatan Penandatangan Uji',
                'signer_nip' => '198001012005011001',
                'require_submitted_evaluation' => '1',
                'show_final_score' => '1',
                'logo' => $logo,
                'signature_image' => $signature,
            ])
            ->assertRedirect(route('dashboard.admin.certificates.settings'))
            ->assertSessionHasNoErrors();

        $settings = CertificateSetting::query()->sole();
        Storage::disk('private')->assertExists($settings->logo_path);
        Storage::disk('private')->assertExists($settings->signature_image_path);

        // Terbitkan sertifikat dari Admin.
        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.certificates.issue', $internship))
            ->assertRedirect(route('dashboard.admin.internships.show', $internship))
            ->assertSessionHasNoErrors();

        $certificate = InternshipCertificate::query()->sole();
        $this->assertSame('issued', $certificate->status);
        $this->assertSame($internship->id, $certificate->active_internship_id);
        $this->assertSame('420/MAGANG/DINKES-BJM/0001/2026', $certificate->certificate_number);
        $this->assertSame('Mahasiswa Sertifikat', $certificate->student_name);
        $this->assertSame('88.50', $certificate->final_score);
        Storage::disk('private')->assertExists($certificate->storage_path);
        $this->assertStringStartsWith('%PDF-', (string) Storage::disk('private')->get($certificate->storage_path));

        // Tidak bisa terbit ganda tanpa reissue.
        $this->from(route('dashboard.admin.internships.show', $internship))
            ->post(route('dashboard.admin.certificates.issue', $internship))
            ->assertSessionHasErrors('certificate');

        // Mahasiswa pemilik dapat melihat status dan mengunduh PDF.
        $this->actingAs($student, 'web')
            ->get(route('dashboard.student.certificates.index'))
            ->assertOk()
            ->assertSee('420/MAGANG/DINKES-BJM/0001/2026')
            ->assertSee('Unduh PDF');

        $downloadResponse = $this->get(route('dashboard.student.certificates.download', $internship->id));
        $downloadResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $downloadResponse->headers->get('content-type'));

        // Admin juga dapat mengunduh PDF dari manajemen sertifikat.
        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.certificates.index'))
            ->assertOk()
            ->assertSee('420/MAGANG/DINKES-BJM/0001/2026');

        $this->get(route('dashboard.admin.certificates.download', $certificate))
            ->assertOk();
    }

    public function test_admin_can_reissue_certificate_and_revokes_previous_one(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student');
        $internship = $this->createInternship($student, $admin, $supervisor, '2026-11-01', '2026-11-30', true);

        $this->actingAs($admin, 'web')
            ->put(route('dashboard.admin.certificates.settings.update'), [
                'institution_name' => 'Dinas Kesehatan Kota Banjarmasin',
                'number_prefix' => 'SERTIFIKAT/DINKES',
                'signer_name' => 'Pejabat Awal',
                'signer_title' => 'Kepala Bidang Uji',
                'require_submitted_evaluation' => '1',
                'show_final_score' => '1',
            ])->assertSessionHasNoErrors();

        $this->post(route('dashboard.admin.certificates.issue', $internship))->assertSessionHasNoErrors();
        $first = InternshipCertificate::query()->sole();

        // Reissue tanpa alasan ditolak.
        $this->from(route('dashboard.admin.internships.show', $internship))
            ->post(route('dashboard.admin.certificates.reissue', $internship), [
                'revoke_reason' => '',
            ])
            ->assertSessionHasErrors('revoke_reason');

        // Reissue dengan alasan valid mencabut sertifikat lama dan menerbitkan nomor baru.
        $this->post(route('dashboard.admin.certificates.reissue', $internship), [
            'revoke_reason' => 'Perbaikan nama penandatangan resmi.',
            'signer_name' => 'Pejabat Baru',
            'signer_title' => 'Kepala Dinas Uji',
        ])->assertRedirect(route('dashboard.admin.internships.show', $internship))
            ->assertSessionHasNoErrors();

        $first->refresh();
        $this->assertSame('revoked', $first->status);
        $this->assertNull($first->active_internship_id);
        $this->assertSame('Perbaikan nama penandatangan resmi.', $first->revoke_reason);

        $active = $internship->fresh()->activeCertificate;
        $this->assertNotNull($active);
        $this->assertSame('issued', $active->status);
        $this->assertSame('SERTIFIKAT/DINKES/0002/2026', $active->certificate_number);
        $this->assertSame('Pejabat Baru', $active->signer_name);
    }

    public function test_certificate_cannot_be_issued_for_active_period_or_missing_evaluation(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student');

        $activeInternship = $this->createInternship($student, $admin, $supervisor, '2026-12-01', '2026-12-31', true);
        $unevaluatedCompleted = $this->createInternship($student, $admin, $supervisor, '2026-10-01', '2026-10-31', false);

        $this->actingAs($admin, 'web')
            ->put(route('dashboard.admin.certificates.settings.update'), [
                'institution_name' => 'Dinas Kesehatan Kota Banjarmasin',
                'number_prefix' => 'SERTIFIKAT/DINKES',
                'signer_name' => 'Pejabat Uji',
                'signer_title' => 'Jabatan Uji',
                'require_submitted_evaluation' => '1',
                'show_final_score' => '1',
            ])->assertSessionHasNoErrors();

        $this->from(route('dashboard.admin.internships.show', $activeInternship))
            ->post(route('dashboard.admin.certificates.issue', $activeInternship))
            ->assertSessionHasErrors('certificate');

        $this->from(route('dashboard.admin.internships.show', $unevaluatedCompleted))
            ->post(route('dashboard.admin.certificates.issue', $unevaluatedCompleted))
            ->assertSessionHasErrors('certificate');

        $this->assertDatabaseCount('internship_certificates', 0);

        // Mahasiswa tidak dapat mengunduh periode aktif.
        $this->actingAs($student, 'web')
            ->get(route('dashboard.student.certificates.download', $activeInternship->id))
            ->assertForbidden();
    }

    public function test_cross_student_and_unauthorized_role_access_to_certificates_is_blocked(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student', 'Pemilik');
        $otherStudent = $this->createUser('student', 'Orang Lain');
        $internship = $this->createInternship($student, $admin, $supervisor, '2026-11-01', '2026-11-30', true);

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.certificates.issue', $internship), [
                'signer_name' => 'Pejabat Uji',
                'signer_title' => 'Jabatan Uji',
            ])->assertSessionHasNoErrors();

        // Mahasiswa lain mendapat 404 saat mencoba mengunduh sertifikat orang lain.
        $this->actingAs($otherStudent, 'web')
            ->get(route('dashboard.student.certificates.download', $internship->id))
            ->assertNotFound();

        // Mahasiswa & Pengawas Bidang tidak boleh mengakses endpoint sertifikat Admin.
        $this->actingAs($student, 'web')
            ->get(route('dashboard.admin.certificates.index'))
            ->assertForbidden();

        $this->actingAs($supervisor, 'web')
            ->get(route('dashboard.admin.certificates.index'))
            ->assertForbidden();

        $this->post(route('dashboard.admin.certificates.issue', $internship))
            ->assertForbidden();
    }

    private function createUser(string $role, string $name = 'Pengguna Uji'): User
    {
        return User::factory()->create([
            'name' => $name,
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function createInternship(
        User $student,
        User $admin,
        User $supervisor,
        string $startDate,
        string $endDate,
        bool $withSubmittedEvaluation,
    ): Internship {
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
        $internship->start_date = $startDate;
        $internship->end_date = $endDate;
        $internship->unit_name = 'Bidang Kesmas';
        $internship->save();

        if ($withSubmittedEvaluation) {
            $internship->evaluation()->create([
                'evaluator_id' => $supervisor->id,
                'status' => 'submitted',
                'final_score' => '88.50',
                'submitted_at' => now('Asia/Makassar'),
            ]);
        }

        return $internship;
    }
}
