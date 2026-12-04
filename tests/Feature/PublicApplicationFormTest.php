<?php

namespace Tests\Feature;

use App\Models\ApplicationDocument;
use App\Models\InternApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicApplicationFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');
    }

    public function test_guest_can_view_the_public_registration_form(): void
    {
        $this->get(route('applications.create'))
            ->assertOk()
            ->assertSee('Nama lengkap')
            ->assertSee('Email')
            ->assertSee('Nomor telepon')
            ->assertSee('Nama instansi/sekolah')
            ->assertSee('Surat Rekomendasi')
            ->assertSee('Dokumen tambahan')
            ->assertSee(route('login'));

        $this->assertGuest('web');
    }

    public function test_valid_submission_saves_application_and_required_document_privately(): void
    {
        $this->post(route('applications.store'), $this->validSubmission())
            ->assertRedirect(route('applications.create'))
            ->assertSessionHas('application_submitted', true);

        $application = InternApplication::query()->sole();

        $this->assertSame('Rina Peserta', $application->applicant_name);
        $this->assertSame('rina@example.test', $application->applicant_email);
        $this->assertSame('081234567890', $application->applicant_phone);
        $this->assertSame('SMA Negeri 1 Banjarmasin', $application->institution_name);
        $this->assertSame(config('intern-applications.codes.pending'), $application->status);
        $this->assertNull($application->applicant_id);
        $this->assertNull($application->decided_by_id);
        $this->assertNull($application->decided_at);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('internships', 0);

        $document = ApplicationDocument::query()->sole();

        $this->assertSame('Surat Rekomendasi', $document->document_type);
        $this->assertSame('surat-rekomendasi.pdf', $document->original_filename);
        $this->assertSame('application/pdf', $document->mime_type);
        Storage::disk('private')->assertExists($document->storage_path);
        Storage::disk('public')->assertMissing($document->storage_path);
    }

    public function test_each_identity_field_is_required(): void
    {
        foreach (['applicant_name', 'applicant_email', 'applicant_phone', 'institution_name'] as $field) {
            $submission = $this->validSubmission();
            unset($submission[$field]);

            $this->post(route('applications.store'), $submission)
                ->assertSessionHasErrors($field);
        }

        $this->assertDatabaseCount('intern_applications', 0);
    }

    public function test_invalid_email_is_rejected_and_other_input_is_flashed(): void
    {
        $submission = $this->validSubmission();
        $submission['applicant_email'] = 'bukan-email';

        $this->from(route('applications.create'))
            ->post(route('applications.store'), $submission)
            ->assertRedirect(route('applications.create'))
            ->assertSessionHasErrors('applicant_email')
            ->assertSessionHas('_old_input.applicant_name', 'Rina Peserta')
            ->assertSessionMissing('_old_input.recommendation_document');

        $this->assertDatabaseCount('intern_applications', 0);
    }

    public function test_recommendation_document_is_required(): void
    {
        $submission = $this->validSubmission();
        unset($submission['recommendation_document']);

        $this->post(route('applications.store'), $submission)
            ->assertSessionHasErrors('recommendation_document');

        $this->assertDatabaseCount('intern_applications', 0);
    }

    public function test_duplicate_email_is_allowed_while_duplicate_policy_is_pending(): void
    {
        $submission = $this->validSubmission();
        $this->post(route('applications.store'), $submission)->assertRedirect(route('applications.create'));

        $submission['applicant_name'] = 'Rina Peserta Kedua';
        $this->post(route('applications.store'), $submission)->assertRedirect(route('applications.create'));

        $this->assertDatabaseCount('intern_applications', 2);
    }

    public function test_internal_status_and_decision_fields_cannot_be_set_by_public_submission(): void
    {
        $submission = $this->validSubmission();
        $submission['status'] = config('intern-applications.codes.accepted');
        $submission['applicant_id'] = 1;
        $submission['decided_by_id'] = 1;
        $submission['decided_at'] = now()->toDateTimeString();
        $submission['decision_note'] = 'Paksakan keputusan';

        $this->post(route('applications.store'), $submission)->assertRedirect(route('applications.create'));

        $application = InternApplication::query()->sole();
        $this->assertSame(config('intern-applications.codes.pending'), $application->status);
        $this->assertNull($application->applicant_id);
        $this->assertNull($application->decided_by_id);
        $this->assertNull($application->decided_at);
        $this->assertNull($application->decision_note);
    }

    public function test_upload_accepts_pdf_doc_and_docx_documents(): void
    {
        $files = [
            ['recommendation.pdf', 'application/pdf'],
            ['recommendation.doc', 'application/msword'],
            ['recommendation.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        ];

        foreach ($files as [$filename, $mimeType]) {
            $submission = $this->validSubmission();
            $submission['recommendation_document'] = UploadedFile::fake()->create($filename, 10, $mimeType);

            $this->post(route('applications.store'), $submission)
                ->assertRedirect(route('applications.create'))
                ->assertSessionHas('application_submitted', true);
        }

        $this->assertDatabaseCount('intern_applications', 3);
        $this->assertDatabaseCount('application_documents', 3);
    }

    public function test_supporting_documents_are_optional_and_multiple_files_can_be_saved(): void
    {
        $submission = $this->validSubmission();
        unset($submission['supporting_documents']);
        $this->post(route('applications.store'), $submission)->assertRedirect(route('applications.create'));

        $submission = $this->validSubmission();
        $submission['supporting_documents'] = [
            UploadedFile::fake()->createWithContent('dokumen-satu.pdf', $this->pdfContents()),
            UploadedFile::fake()->createWithContent('dokumen-dua.pdf', $this->pdfContents()),
        ];
        $this->post(route('applications.store'), $submission)->assertRedirect(route('applications.create'));

        $this->assertDatabaseCount('intern_applications', 2);
        $this->assertDatabaseCount('application_documents', 4);
        $this->assertSame(2, ApplicationDocument::query()->where('document_type', 'Dokumen Tambahan')->count());
    }

    public function test_executable_uploads_are_rejected(): void
    {
        $submission = $this->validSubmission();
        $submission['recommendation_document'] = UploadedFile::fake()->createWithContent('malware.php', '<?php echo "bad";');

        $this->post(route('applications.store'), $submission)
            ->assertSessionHasErrors('recommendation_document');

        $this->assertDatabaseCount('intern_applications', 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_database_failure_rolls_back_application_and_removes_uploaded_files(): void
    {
        DB::unprepared("CREATE TRIGGER fail_document_insert BEFORE INSERT ON application_documents BEGIN SELECT RAISE(ABORT, 'test failure'); END;");

        $this->from(route('applications.create'))
            ->post(route('applications.store'), $this->validSubmission())
            ->assertRedirect(route('applications.create'))
            ->assertSessionHas('submission_error');

        $this->assertDatabaseCount('intern_applications', 0);
        $this->assertDatabaseCount('application_documents', 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_total_upload_size_uses_the_configured_operational_limit(): void
    {
        Config::set('intern-applications.uploads.max_total_size_kilobytes', 1);
        $submission = $this->validSubmission();
        $submission['supporting_documents'] = [
            UploadedFile::fake()->createWithContent('tambahan.pdf', $this->pdfContents()),
        ];

        $this->post(route('applications.store'), $submission)
            ->assertSessionHasErrors('recommendation_document');

        $this->assertDatabaseCount('intern_applications', 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_public_submission_is_rate_limited(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from(route('applications.create'))
                ->post(route('applications.store'), [])
                ->assertSessionHasErrors('applicant_name');
        }

        $this->post(route('applications.store'), [])->assertTooManyRequests();
        $this->assertDatabaseCount('intern_applications', 0);
    }

    public function test_landing_page_login_and_admin_route_security_remain_unchanged(): void
    {
        $this->get('/')->assertOk()->assertSee(route('applications.create'));
        $this->get(route('login'))->assertOk();
        $this->get(route('dashboard.admin'))->assertRedirect(route('login'));
    }

    public function test_there_is_no_public_get_or_put_submission_endpoint(): void
    {
        $storeRoute = app('router')->getRoutes()->getByName('applications.store');

        $this->assertNotNull($storeRoute);
        $this->assertSame(['POST'], $storeRoute->methods());
        $this->put('/pendaftaran')->assertStatus(405);
    }

    /**
     * @return array<string, mixed>
     */
    private function validSubmission(): array
    {
        return [
            'applicant_name' => 'Rina Peserta',
            'applicant_email' => 'rina@example.test',
            'applicant_phone' => '081234567890',
            'institution_name' => 'SMA Negeri 1 Banjarmasin',
            'recommendation_document' => UploadedFile::fake()->createWithContent(
                'surat-rekomendasi.pdf',
                $this->pdfContents(),
            ),
        ];
    }

    private function pdfContents(): string
    {
        return "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF";
    }
}
