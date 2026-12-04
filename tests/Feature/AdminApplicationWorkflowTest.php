<?php

namespace Tests\Feature;

use App\Models\ApplicationDocument;
use App\Models\InternApplication;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PDO;
use Tests\TestCase;

class AdminApplicationWorkflowTest extends TestCase
{
    private const TEST_CONNECTION = 'admin_application_test';

    private bool $testConnectionConfigured = false;

    private ?string $originalConfiguredDefault = null;

    private ?string $originalManagerDefault = null;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('PDO SQLite driver is required for isolated Admin workflow tests.');
        }

        $this->originalConfiguredDefault = config('database.default');
        $this->originalManagerDefault = DB::getDefaultConnection();

        Config::set('database.connections.'.self::TEST_CONNECTION, [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        DB::purge(self::TEST_CONNECTION);
        Config::set('database.default', self::TEST_CONNECTION);
        DB::setDefaultConnection(self::TEST_CONNECTION);
        $this->testConnectionConfigured = true;

        Schema::connection(self::TEST_CONNECTION)->create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role', 32);
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::connection(self::TEST_CONNECTION)->create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::connection(self::TEST_CONNECTION)->create('intern_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('applicant_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('applicant_name', 255);
            $table->string('applicant_email', 255)->nullable();
            $table->string('applicant_phone', 32)->nullable();
            $table->string('institution_name')->nullable();
            $table->string('status', 32);
            $table->dateTime('submitted_at');
            $table->foreignId('decided_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
        });

        Schema::connection(self::TEST_CONNECTION)->create('application_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('intern_application_id')->constrained('intern_applications')->restrictOnDelete();
            $table->string('document_type', 64);
            $table->string('storage_path', 1024);
            $table->string('original_filename', 255);
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('file_size_bytes');
            $table->dateTime('uploaded_at');
            $table->timestamps();
        });
    }

    public function test_admin_dashboard_shows_database_counts_and_recent_applications(): void
    {
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $pending = $this->makeInternApplication(['applicant_name' => 'Peserta Menunggu']);
        $this->makeInternApplication([
            'applicant_name' => 'Peserta Diterima',
            'status' => config('intern-applications.codes.accepted'),
        ]);
        $this->makeInternApplication([
            'applicant_name' => 'Peserta Ditolak',
            'status' => config('intern-applications.codes.rejected'),
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertSee('Total pendaftaran')
            ->assertSee('3')
            ->assertSee('Menunggu verifikasi')
            ->assertSee('Peserta Menunggu')
            ->assertSee(route('dashboard.admin.applications.show', $pending));
    }

    public function test_admin_dashboard_shows_an_empty_state_without_applications(): void
    {
        $admin = $this->createUser('admin@example.test', $this->adminRole());

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertSee('Belum ada pendaftaran magang.');
    }

    public function test_admin_can_open_the_application_list(): void
    {
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $this->makeInternApplication([
            'applicant_name' => 'Dewi Pendaftar',
            'applicant_email' => 'dewi@example.test',
            'applicant_phone' => '08123456789',
            'institution_name' => 'Universitas Banjarmasin',
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.applications.index'))
            ->assertOk()
            ->assertSee('Dewi Pendaftar')
            ->assertSee('dewi@example.test')
            ->assertSee('08123456789')
            ->assertSee('Universitas Banjarmasin');
    }

    public function test_application_search_matches_name_and_email(): void
    {
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $this->makeInternApplication([
            'applicant_name' => 'Nama yang Dicari',
            'applicant_email' => 'alamat-biasa@example.test',
        ]);
        $this->makeInternApplication([
            'applicant_name' => 'Nama Lain',
            'applicant_email' => 'email-yang-dicari@example.test',
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.applications.index', ['q' => 'Nama yang Dicari']))
            ->assertOk()
            ->assertSee('Nama yang Dicari')
            ->assertDontSee('email-yang-dicari@example.test');

        $this->get(route('dashboard.admin.applications.index', ['q' => 'email-yang-dicari@example.test']))
            ->assertOk()
            ->assertSee('email-yang-dicari@example.test')
            ->assertDontSee('alamat-biasa@example.test');
    }

    public function test_application_list_filters_by_status(): void
    {
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $this->makeInternApplication(['applicant_name' => 'Masih Menunggu']);
        $this->makeInternApplication([
            'applicant_name' => 'Sudah Diterima',
            'status' => config('intern-applications.codes.accepted'),
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.applications.index', [
                'status' => config('intern-applications.codes.accepted'),
            ]))
            ->assertOk()
            ->assertSee('Sudah Diterima')
            ->assertDontSee('Masih Menunggu');
    }

    public function test_invalid_status_filter_is_rejected(): void
    {
        $admin = $this->createUser('admin@example.test', $this->adminRole());

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.applications.index', ['status' => 'not-a-status']))
            ->assertSessionHasErrors('status');
    }

    public function test_application_list_paginates_results(): void
    {
        $admin = $this->createUser('admin@example.test', $this->adminRole());

        for ($index = 1; $index <= 16; $index++) {
            $this->makeInternApplication(['applicant_name' => 'Peserta '.$index]);
        }

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.applications.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Peserta 1')
            ->assertDontSee('Peserta 16')
            ->assertSee('dari 16 pendaftaran');
    }

    public function test_admin_can_open_application_details_and_see_linked_documents(): void
    {
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication([
            'applicant_name' => 'Calon Detail',
            'applicant_email' => 'detail@example.test',
            'applicant_phone' => '08123456789',
        ]);
        $document = $this->createDocument($application, [
            'document_type' => 'Surat pengantar',
            'original_filename' => 'surat-pengantar.pdf',
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.applications.show', $application))
            ->assertOk()
            ->assertSee('Calon Detail')
            ->assertSee('detail@example.test')
            ->assertSee('Surat pengantar')
            ->assertSee('surat-pengantar.pdf')
            ->assertSee(route('dashboard.admin.applications.documents.download', [
                'internApplication' => $application,
                'document' => $document,
            ]));
    }

    public function test_admin_can_download_a_pdf_from_private_storage(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication();
        $document = $this->createDocument($application, [
            'storage_path' => 'applications/1/berkas.pdf',
            'original_filename' => 'berkas-asli.pdf',
        ]);
        Storage::disk('private')->put($document->storage_path, $this->pdfContents());

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.applications.documents.download', [
                'internApplication' => $application,
                'document' => $document,
            ]))
            ->assertDownload('berkas-asli.pdf');
    }

    public function test_admin_can_download_doc_and_docx_from_private_storage(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication();

        foreach ([['.doc', 'surat-asli.doc'], ['.docx', 'surat-asli.docx']] as [$extension, $filename]) {
            $document = $this->createDocument($application, [
                'storage_path' => 'applications/'.$application->id.'/random'.$extension,
                'original_filename' => $filename,
                'mime_type' => 'application/octet-stream',
            ]);
            Storage::disk('private')->put($document->storage_path, 'test document bytes');

            $this->actingAs($admin, 'web')
                ->get(route('dashboard.admin.applications.documents.download', [
                    'internApplication' => $application,
                    'document' => $document,
                ]))
                ->assertDownload($filename);
        }
    }

    public function test_document_from_another_application_cannot_be_downloaded(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $firstApplication = $this->makeInternApplication(['applicant_name' => 'Pemilik Dokumen']);
        $otherApplication = $this->makeInternApplication(['applicant_name' => 'Permohonan Lain']);
        $document = $this->createDocument($otherApplication);
        Storage::disk('private')->put($document->storage_path, $this->pdfContents());

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.applications.documents.download', [
                'internApplication' => $firstApplication,
                'document' => $document,
            ]))
            ->assertNotFound();
    }

    public function test_missing_document_file_redirects_with_a_safe_message(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication();
        $document = $this->createDocument($application);

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.applications.documents.download', [
                'internApplication' => $application,
                'document' => $document,
            ]))
            ->assertRedirect(route('dashboard.admin.applications.show', $application))
            ->assertSessionHas('status', 'File dokumen tidak tersedia.');
    }

    public function test_unsafe_document_storage_path_is_rejected(): void
    {
        Storage::fake('private');

        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication();
        $document = $this->createDocument($application, ['storage_path' => '../outside.pdf']);

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.applications.documents.download', [
                'internApplication' => $application,
                'document' => $document,
            ]))
            ->assertRedirect(route('dashboard.admin.applications.show', $application))
            ->assertSessionHas('status', 'Dokumen ini tidak dapat diakses.');
    }

    public function test_admin_acceptance_creates_an_inactive_student_account(): void
    {
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $otherUser = $this->createUser('other@example.test', 'student');
        $application = $this->makeInternApplication();

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.applications.decide', $application), [
                'decision' => config('intern-applications.codes.accepted'),
                'decision_note' => 'Dokumen telah diperiksa.',
                'decided_by_id' => $otherUser->id,
            ])
            ->assertRedirect(route('dashboard.admin.applications.show', $application))
            ->assertSessionHas('status');

        $application->refresh();

        $this->assertSame(config('intern-applications.codes.accepted'), $application->status);
        $this->assertSame($admin->id, $application->decided_by_id);
        $this->assertNotNull($application->decided_at);
        $this->assertSame('Dokumen telah diperiksa.', $application->decision_note);
        $this->assertNotNull($application->applicant_id);
        $student = User::query()->findOrFail($application->applicant_id);
        $this->assertSame('student', $student->role);
        $this->assertFalse($student->is_active);
        $this->assertDatabaseCount('users', 3);
    }

    public function test_admin_can_reject_application_and_store_a_decision_note(): void
    {
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication();

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.applications.decide', $application), [
                'decision' => config('intern-applications.codes.rejected'),
                'decision_note' => 'Dokumen belum memenuhi persyaratan.',
            ])
            ->assertRedirect(route('dashboard.admin.applications.show', $application));

        $application->refresh();

        $this->assertSame(config('intern-applications.codes.rejected'), $application->status);
        $this->assertSame($admin->id, $application->decided_by_id);
        $this->assertNotNull($application->decided_at);
        $this->assertSame('Dokumen belum memenuhi persyaratan.', $application->decision_note);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_a_decided_application_cannot_be_decided_again(): void
    {
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication([
            'status' => config('intern-applications.codes.accepted'),
            'decided_by_id' => $admin->id,
            'decided_at' => now()->subMinute(),
            'decision_note' => 'Keputusan awal.',
        ]);

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.applications.decide', $application), [
                'decision' => config('intern-applications.codes.rejected'),
                'decision_note' => 'Percobaan mengganti keputusan.',
            ])
            ->assertSessionHasErrors('decision');

        $application->refresh();

        $this->assertSame(config('intern-applications.codes.accepted'), $application->status);
        $this->assertSame('Keputusan awal.', $application->decision_note);
    }

    public function test_guests_cannot_access_admin_dashboard_or_application_list(): void
    {
        $this->get(route('dashboard.admin'))
            ->assertRedirect(route('login'));

        $this->get(route('dashboard.admin.applications.index'))
            ->assertRedirect(route('login'));
    }

    public function test_students_and_supervisors_cannot_access_admin_pages_or_decide_applications(): void
    {
        $application = $this->makeInternApplication();

        foreach (['student', 'supervisor'] as $role) {
            $user = $this->createUser($role.'@example.test', $role);

            $this->actingAs($user, 'web')
                ->get(route('dashboard.admin'))
                ->assertForbidden();

            $this->get(route('dashboard.admin.applications.index'))
                ->assertForbidden();

            $this->post(route('dashboard.admin.applications.decide', $application), [
                'decision' => config('intern-applications.codes.accepted'),
            ])->assertForbidden();
        }
    }

    public function test_non_admin_cannot_download_a_private_document(): void
    {
        Storage::fake('private');

        $student = $this->createUser('student@example.test', 'student');
        $application = $this->makeInternApplication();
        $document = $this->createDocument($application);
        Storage::disk('private')->put($document->storage_path, $this->pdfContents());

        $this->actingAs($student, 'web')
            ->get(route('dashboard.admin.applications.documents.download', [
                'internApplication' => $application,
                'document' => $document,
            ]))
            ->assertForbidden();
    }

    public function test_guest_cannot_download_a_private_document(): void
    {
        Storage::fake('private');

        $application = $this->makeInternApplication();
        $document = $this->createDocument($application);
        Storage::disk('private')->put($document->storage_path, $this->pdfContents());

        $this->get(route('dashboard.admin.applications.documents.download', [
            'internApplication' => $application,
            'document' => $document,
        ]))->assertRedirect(route('login'));
    }

    protected function tearDown(): void
    {
        if ($this->testConnectionConfigured) {
            try {
                Schema::connection(self::TEST_CONNECTION)->dropIfExists('application_documents');
                Schema::connection(self::TEST_CONNECTION)->dropIfExists('intern_applications');
                Schema::connection(self::TEST_CONNECTION)->dropIfExists('password_reset_tokens');
                Schema::connection(self::TEST_CONNECTION)->dropIfExists('users');
            } finally {
                Auth::forgetGuards();

                try {
                    DB::disconnect(self::TEST_CONNECTION);
                    DB::purge(self::TEST_CONNECTION);
                } finally {
                    Config::set('database.connections.'.self::TEST_CONNECTION, null);
                    Config::set('database.default', $this->originalConfiguredDefault);
                    DB::setDefaultConnection($this->originalManagerDefault);
                }
            }
        }

        parent::tearDown();
    }

    private function adminRole(): string
    {
        $role = array_search('Admin Kepegawaian', config('roles.internal', []), true);

        $this->assertIsString($role);

        return $role;
    }

    private function createUser(string $email, string $role): User
    {
        $user = new User;
        $user->name = 'Admin Test User';
        $user->email = $email;
        $user->password = Hash::make('test-password-only');
        $user->role = $role;
        $user->is_active = true;
        $user->save();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeInternApplication(array $attributes = []): InternApplication
    {
        $application = new InternApplication;
        $application->applicant_name = $attributes['applicant_name'] ?? 'Calon Peserta';
        $application->applicant_email = $attributes['applicant_email'] ?? 'calon@example.test';
        $application->applicant_phone = $attributes['applicant_phone'] ?? '08000000000';
        $application->institution_name = $attributes['institution_name'] ?? 'Institusi Test';
        $application->status = $attributes['status'] ?? config('intern-applications.codes.pending');
        $application->submitted_at = $attributes['submitted_at'] ?? now();
        $application->applicant_id = $attributes['applicant_id'] ?? null;
        $application->decided_by_id = $attributes['decided_by_id'] ?? null;
        $application->decided_at = $attributes['decided_at'] ?? null;
        $application->decision_note = $attributes['decision_note'] ?? null;
        $application->save();

        return $application;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createDocument(InternApplication $application, array $attributes = []): ApplicationDocument
    {
        $document = new ApplicationDocument;
        $document->intern_application_id = $application->id;
        $document->document_type = $attributes['document_type'] ?? 'Kartu identitas';
        $document->storage_path = $attributes['storage_path'] ?? 'applications/'.$application->id.'/dokumen.pdf';
        $document->original_filename = $attributes['original_filename'] ?? 'dokumen.pdf';
        $document->mime_type = $attributes['mime_type'] ?? 'application/pdf';
        $document->file_size_bytes = $attributes['file_size_bytes'] ?? 128;
        $document->uploaded_at = $attributes['uploaded_at'] ?? now();
        $document->save();

        return $document;
    }

    private function pdfContents(): string
    {
        return "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF";
    }
}
