<?php

namespace Tests\Feature;

use App\Mail\StudentAccountActivationMail;
use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StudentAccountProvisioningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('mail.default', 'array');
    }

    public function test_accepting_a_pending_application_creates_an_inactive_student_account_and_sends_activation_mail(): void
    {
        $this->fakeActivationMail();
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication();

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.applications.decide', $application), [
                'decision' => config('intern-applications.codes.accepted'),
            ])
            ->assertRedirect(route('dashboard.admin.applications.show', $application))
            ->assertSessionHas('status', 'Pendaftaran diterima dan akun mahasiswa dibuat. Tautan aktivasi telah dikirim melalui email.');

        $application->refresh();
        $student = User::query()->where('email', 'calon@example.test')->sole();

        $this->assertSame(config('intern-applications.codes.accepted'), $application->status);
        $this->assertSame($admin->id, $application->decided_by_id);
        $this->assertSame($student->id, $application->applicant_id);
        $this->assertSame('Calon Peserta', $student->name);
        $this->assertSame($this->studentRole(), $student->role);
        $this->assertFalse($student->is_active);
        $this->assertNotSame('calon@example.test', $student->password);
        $this->assertSame(0, Internship::query()->count());
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $student->email]);
        Mail::assertSent(StudentAccountActivationMail::class);
    }

    public function test_activation_email_contains_link_and_expiration_but_no_password(): void
    {
        $this->fakeActivationMail();
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication();

        $this->decideAsAccepted($admin, $application);

        $mail = Mail::sent(StudentAccountActivationMail::class)->sole();
        $this->assertSame('Calon Peserta', $mail->studentName);
        $this->assertStringContainsString('/aktivasi-akun/', $mail->activationUrl);
        $this->assertSame(60, $mail->expiresInMinutes);
        $this->assertArrayNotHasKey('password', get_object_vars($mail));

        $token = $this->activationToken($mail->activationUrl);
        $storedToken = (string) \DB::table('password_reset_tokens')->where('email', 'calon@example.test')->value('token');
        $this->assertNotSame($token, $storedToken);
        $this->assertTrue(Hash::check($token, $storedToken));
    }

    public function test_rejecting_an_application_does_not_create_or_change_a_student_account(): void
    {
        $this->fakeActivationMail();
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication();

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.applications.decide', $application), [
                'decision' => config('intern-applications.codes.rejected'),
            ])
            ->assertRedirect(route('dashboard.admin.applications.show', $application));

        $application->refresh();
        $this->assertSame(config('intern-applications.codes.rejected'), $application->status);
        $this->assertNull($application->applicant_id);
        $this->assertDatabaseCount('users', 1);
        Mail::assertNothingSent();
    }

    public function test_opening_detail_or_dashboard_does_not_provision_accounts_or_backfill_accepted_legacy_applications(): void
    {
        $this->fakeActivationMail();
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $pending = $this->makeInternApplication();
        $acceptedLegacy = $this->makeInternApplication([
            'status' => config('intern-applications.codes.accepted'),
            'applicant_email' => 'legacy@example.test',
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin'))
            ->assertOk();
        $this->get(route('dashboard.admin.applications.show', $pending))->assertOk();
        $this->get(route('dashboard.admin.applications.show', $acceptedLegacy))->assertOk();

        $this->assertDatabaseCount('users', 1);
        $this->assertNull($acceptedLegacy->fresh()->applicant_id);
        Mail::assertNothingSent();
    }

    public function test_email_conflict_keeps_application_pending_and_does_not_change_existing_user(): void
    {
        $this->fakeActivationMail();
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $existingUser = $this->createUser('calon@example.test', $this->studentRole(), [
            'name' => 'Akun yang sudah ada',
            'is_active' => true,
        ]);
        $application = $this->makeInternApplication();

        $this->actingAs($admin, 'web')
            ->from(route('dashboard.admin.applications.show', $application))
            ->post(route('dashboard.admin.applications.decide', $application), [
                'decision' => config('intern-applications.codes.accepted'),
            ])
            ->assertRedirect(route('dashboard.admin.applications.show', $application))
            ->assertSessionHasErrors('decision');

        $this->assertSame(config('intern-applications.codes.pending'), $application->fresh()->status);
        $this->assertNull($application->fresh()->applicant_id);
        $this->assertSame('Akun yang sudah ada', $existingUser->fresh()->name);
        $this->assertSame($this->studentRole(), $existingUser->fresh()->role);
        $this->assertTrue($existingUser->fresh()->is_active);
        $this->assertDatabaseCount('users', 2);
        Mail::assertNothingSent();
    }

    public function test_pending_application_with_a_matching_student_relation_is_provisioned_idempotently(): void
    {
        $this->fakeActivationMail();
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $student = $this->createUser('calon@example.test', $this->studentRole(), ['is_active' => false]);
        $application = $this->makeInternApplication(['applicant_id' => $student->id]);

        $this->decideAsAccepted($admin, $application);

        $this->assertDatabaseCount('users', 2);
        $this->assertSame($student->id, $application->fresh()->applicant_id);
        Mail::assertSent(StudentAccountActivationMail::class);
    }

    public function test_student_can_activate_account_once_with_a_valid_password(): void
    {
        $this->fakeActivationMail();
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication();
        $this->decideAsAccepted($admin, $application);
        $activationUrl = Mail::sent(StudentAccountActivationMail::class)->sole()->activationUrl;
        $token = $this->activationToken($activationUrl);

        $this->get($activationUrl)
            ->assertOk()
            ->assertSee('Aktivasi akun mahasiswa')
            ->assertSee('name="token"', false);

        $this->post(route('student-activation.store'), [
            'token' => $token,
            'email' => 'calon@example.test',
            'password' => 'New-Student-Password-2026',
            'password_confirmation' => 'New-Student-Password-2026',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Akun berhasil diaktifkan. Silakan masuk menggunakan password baru.');

        $student = User::query()->where('email', 'calon@example.test')->sole();
        $this->assertTrue($student->is_active);
        $this->assertNotNull($student->email_verified_at);
        $this->assertTrue(Hash::check('New-Student-Password-2026', $student->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $student->email]);
    }

    public function test_activation_token_cannot_be_used_twice(): void
    {
        $this->fakeActivationMail();
        $token = $this->issueActivationToken();

        $this->activate($token)->assertRedirect(route('login'));
        $this->activate($token)->assertSessionHasErrors('activation');
    }

    public function test_expired_activation_token_is_rejected(): void
    {
        $this->fakeActivationMail();
        Config::set('auth.passwords.users.expire', 1);
        $token = $this->issueActivationToken();
        $this->travelTo(now()->addMinutes(2));

        $this->activate($token)->assertSessionHasErrors('activation');
        $this->assertFalse(User::query()->where('email', 'calon@example.test')->sole()->is_active);
        $this->travelBack();
    }

    public function test_activation_rejects_weak_or_unconfirmed_passwords(): void
    {
        $this->fakeActivationMail();
        $token = $this->issueActivationToken();

        $this->post(route('student-activation.store'), [
            'token' => $token,
            'email' => 'calon@example.test',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->post(route('student-activation.store'), [
            'token' => $token,
            'email' => 'calon@example.test',
            'password' => 'Long-Student-Password-2026',
            'password_confirmation' => 'Different-Student-Password-2026',
        ])->assertSessionHasErrors('password');

        $this->assertFalse(User::query()->where('email', 'calon@example.test')->sole()->is_active);
    }

    public function test_inactive_student_cannot_login_or_open_student_dashboard(): void
    {
        $student = $this->createUser('calon@example.test', $this->studentRole(), ['is_active' => false]);

        $this->post(route('login.store'), [
            'email' => $student->email,
            'password' => 'NotTheRandomStoredSecret',
        ])->assertSessionHasErrors('email');

        $this->get(route('dashboard.student'))->assertRedirect(route('login'));
    }

    public function test_admin_can_resend_activation_and_old_token_is_invalidated(): void
    {
        $this->fakeActivationMail();
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication();
        $this->decideAsAccepted($admin, $application);
        $firstUrl = Mail::sent(StudentAccountActivationMail::class)->sole()->activationUrl;
        $firstToken = $this->activationToken($firstUrl);

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.applications.activation.resend', $application))
            ->assertRedirect(route('dashboard.admin.applications.show', $application))
            ->assertSessionHas('status', 'Tautan aktivasi baru berhasil dikirim. Tautan sebelumnya sudah tidak berlaku.');

        $mails = Mail::sent(StudentAccountActivationMail::class);
        $this->assertCount(2, $mails);
        $secondToken = $this->activationToken($mails->last()->activationUrl);
        $this->assertNotSame($firstToken, $secondToken);

        $this->activate($firstToken)->assertSessionHasErrors('activation');
        $this->activate($secondToken)->assertRedirect(route('login'));
    }

    public function test_only_admin_can_resend_activation_link(): void
    {
        $this->fakeActivationMail();
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication();
        $this->decideAsAccepted($admin, $application);
        $this->actingAs($this->createUser('other-student@example.test', $this->studentRole()), 'web')
            ->post(route('dashboard.admin.applications.activation.resend', $application))
            ->assertForbidden();

        $this->assertCount(1, Mail::sent(StudentAccountActivationMail::class));
    }

    public function test_activation_resend_is_rate_limited_per_admin_and_application(): void
    {
        $this->fakeActivationMail();
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication();
        $this->decideAsAccepted($admin, $application);

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->actingAs($admin, 'web')
                ->post(route('dashboard.admin.applications.activation.resend', $application))
                ->assertRedirect(route('dashboard.admin.applications.show', $application));
        }

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.applications.activation.resend', $application))
            ->assertTooManyRequests();
    }

    public function test_mail_failure_does_not_roll_back_accepted_application_or_created_inactive_account(): void
    {
        $this->fakeActivationMail();
        Config::set('mail.default', 'log');
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication();

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.applications.decide', $application), [
                'decision' => config('intern-applications.codes.accepted'),
            ])
            ->assertRedirect(route('dashboard.admin.applications.show', $application))
            ->assertSessionHas('status', 'Pendaftaran diterima dan akun mahasiswa dibuat, tetapi email aktivasi gagal dikirim. Periksa konfigurasi mail lalu kirim ulang melalui detail pendaftaran.');

        $this->assertSame(config('intern-applications.codes.accepted'), $application->fresh()->status);
        $this->assertFalse(User::query()->where('email', 'calon@example.test')->sole()->is_active);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'calon@example.test']);
        Mail::assertNothingSent();
    }

    public function test_activation_routes_do_not_require_login_but_other_roles_cannot_access_admin_resend(): void
    {
        $this->get(route('student-activation.create', [
            'token' => 'not-a-valid-token',
            'email' => 'calon@example.test',
        ]))->assertOk();

        $application = $this->makeInternApplication([
            'status' => config('intern-applications.codes.accepted'),
        ]);
        $this->get(route('dashboard.admin.applications.show', $application))
            ->assertRedirect(route('login'));
    }

    private function decideAsAccepted(User $admin, InternApplication $application): void
    {
        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.applications.decide', $application), [
                'decision' => config('intern-applications.codes.accepted'),
            ])
            ->assertRedirect(route('dashboard.admin.applications.show', $application));
    }

    private function fakeActivationMail(): void
    {
        Config::set('mail.default', 'array');
        Mail::fake();
    }

    private function issueActivationToken(): string
    {
        $admin = $this->createUser('admin@example.test', $this->adminRole());
        $application = $this->makeInternApplication();
        $this->decideAsAccepted($admin, $application);

        return $this->activationToken(Mail::sent(StudentAccountActivationMail::class)->sole()->activationUrl);
    }

    private function activate(string $token): TestResponse
    {
        return $this->post(route('student-activation.store'), [
            'token' => $token,
            'email' => 'calon@example.test',
            'password' => 'New-Student-Password-2026',
            'password_confirmation' => 'New-Student-Password-2026',
        ]);
    }

    private function activationToken(string $activationUrl): string
    {
        $path = parse_url($activationUrl, PHP_URL_PATH);
        $token = basename((string) $path);

        $this->assertNotSame('', $token);

        return $token;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeInternApplication(array $attributes = []): InternApplication
    {
        $application = new InternApplication;
        $application->applicant_name = $attributes['applicant_name'] ?? 'Calon Peserta';
        $application->applicant_email = $attributes['applicant_email'] ?? 'calon@example.test';
        $application->applicant_phone = $attributes['applicant_phone'] ?? '08123456789';
        $application->institution_name = 'Institusi Test';
        $application->status = $attributes['status'] ?? config('intern-applications.codes.pending');
        $application->submitted_at = now();
        $application->applicant_id = $attributes['applicant_id'] ?? null;
        $application->save();

        return $application;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUser(string $email, string $role, array $attributes = []): User
    {
        $user = new User;
        $user->name = $attributes['name'] ?? 'Test User';
        $user->email = $email;
        $user->password = 'Random-Secret-Not-Emailed-2026';
        $user->role = $role;
        $user->is_active = $attributes['is_active'] ?? true;
        $user->save();

        return $user;
    }

    private function adminRole(): string
    {
        $role = array_search('Admin Kepegawaian', config('roles.internal', []), true);

        $this->assertIsString($role);

        return $role;
    }

    private function studentRole(): string
    {
        $role = array_search('Mahasiswa', config('roles.internal', []), true);

        $this->assertIsString($role);

        return $role;
    }
}
