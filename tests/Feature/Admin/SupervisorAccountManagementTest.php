<?php

namespace Tests\Feature\Admin;

use App\Mail\AccountActivationMail;
use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class SupervisorAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_supervisor_account_and_send_activation_email(): void
    {
        Mail::fake();
        $admin = $this->createUser('admin@example.test', 'Admin Kepegawaian');

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.accounts.create'))
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertDontSee('name="role"', false);

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.accounts.store'), [
                'name' => 'Pengawas Satu',
                'email' => '  PENGAWAS@example.test ',
                'role' => 'admin',
            ])
            ->assertRedirect(route('dashboard.admin.accounts.index'))
            ->assertSessionHas('status', 'Akun Pengawas Bidang dibuat. Tautan aktivasi telah dikirim melalui email.');

        $supervisor = User::query()->where('email', 'pengawas@example.test')->sole();
        $this->assertSame('Pengawas Satu', $supervisor->name);
        $this->assertSame($this->roleCode('Pengawas Bidang'), $supervisor->role);
        $this->assertFalse($supervisor->is_active);
        $this->assertNull($supervisor->email_verified_at);
        Mail::assertSent(AccountActivationMail::class);

        $mail = Mail::sent(AccountActivationMail::class)->sole();
        $this->assertSame('pengawas@example.test', $mail->to[0]['address']);
        $this->assertStringContainsString('/aktivasi-pengawas/', $mail->activationUrl);
        $this->assertSame(60, $mail->expiresInMinutes);
        $this->assertArrayNotHasKey('password', get_object_vars($mail));

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.accounts.index'))
            ->assertOk()
            ->assertSee('Manajemen Akun')
            ->assertSee('Pengawas Satu')
            ->assertSee('Menunggu aktivasi');
    }

    public function test_supervisor_can_activate_account_with_its_one_time_link(): void
    {
        Mail::fake();
        $admin = $this->createUser('admin@example.test', 'Admin Kepegawaian');
        $this->actingAs($admin, 'web')->post(route('dashboard.admin.accounts.store'), [
            'name' => 'Pengawas Satu',
            'email' => 'pengawas@example.test',
        ]);
        $mail = Mail::sent(AccountActivationMail::class)->sole();
        $token = $this->activationToken($mail->activationUrl);

        $this->get($mail->activationUrl)
            ->assertOk()
            ->assertSee('Aktivasi akun pengawas bidang')
            ->assertSee('name="token"', false);

        $this->post(route('supervisor-activation.store'), [
            'token' => $token,
            'email' => 'pengawas@example.test',
            'password' => 'New-Supervisor-Password-2026',
            'password_confirmation' => 'New-Supervisor-Password-2026',
        ])->assertRedirect(route('login'));

        $supervisor = User::query()->where('email', 'pengawas@example.test')->sole();
        $this->assertTrue($supervisor->is_active);
        $this->assertNotNull($supervisor->email_verified_at);
        $this->assertTrue(Hash::check('New-Supervisor-Password-2026', $supervisor->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $supervisor->email]);
    }

    public function test_student_activation_token_cannot_activate_supervisor_account(): void
    {
        $student = $this->createUser('student@example.test', 'Mahasiswa', ['is_active' => false]);
        $token = Password::broker('users')->createToken($student);

        $this->post(route('supervisor-activation.store'), [
            'token' => $token,
            'email' => $student->email,
            'password' => 'New-Supervisor-Password-2026',
            'password_confirmation' => 'New-Supervisor-Password-2026',
        ])->assertSessionHasErrors('activation');

        $this->assertFalse($student->fresh()->is_active);
    }

    public function test_non_admin_cannot_access_supervisor_account_management(): void
    {
        $this->get(route('dashboard.admin.accounts.index'))->assertRedirect(route('login'));

        foreach (['Mahasiswa', 'Pengawas Bidang'] as $roleLabel) {
            $user = $this->createUser(strtolower(str_replace(' ', '-', $roleLabel)).'@example.test', $roleLabel);
            $this->actingAs($user, 'web')
                ->get(route('dashboard.admin.accounts.index'))
                ->assertForbidden();
            $this->post(route('dashboard.admin.accounts.store'), [
                'name' => 'Akun Tidak Sah',
                'email' => 'forged@example.test',
            ])->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'forged@example.test']);
    }

    public function test_admin_can_update_toggle_and_safely_delete_supervisor_account(): void
    {
        $admin = $this->createUser('admin@example.test', 'Admin Kepegawaian');
        $supervisor = $this->createUser('pengawas@example.test', 'Pengawas Bidang', ['name' => 'Pengawas Awal']);

        // Edit & update nama + email.
        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.accounts.edit', $supervisor))
            ->assertOk()
            ->assertSee('Pengawas Awal');

        $this->put(route('dashboard.admin.accounts.update', $supervisor), [
            'name' => 'Pengawas Baru',
            'email' => '  PENGAWAS.BARU@example.test ',
        ])->assertRedirect(route('dashboard.admin.accounts.index'))
            ->assertSessionHasNoErrors();

        $supervisor->refresh();
        $this->assertSame('Pengawas Baru', $supervisor->name);
        $this->assertSame('pengawas.baru@example.test', $supervisor->email);

        // Nonaktifkan & aktifkan kembali.
        $this->post(route('dashboard.admin.accounts.toggle', $supervisor))
            ->assertRedirect(route('dashboard.admin.accounts.index'));
        $this->assertFalse($supervisor->fresh()->is_active);

        $this->post(route('dashboard.admin.accounts.toggle', $supervisor))
            ->assertRedirect(route('dashboard.admin.accounts.index'));
        $this->assertTrue($supervisor->fresh()->is_active);

        // Tidak boleh mengedit atau menghapus user non-supervisor.
        $student = $this->createUser('student-target@example.test', 'Mahasiswa');
        $this->get(route('dashboard.admin.accounts.edit', $student))->assertNotFound();
        $this->delete(route('dashboard.admin.accounts.destroy', $student))->assertNotFound();

        // Hapus supervisor yang belum memiliki riwayat bimbingan berhasil.
        $this->delete(route('dashboard.admin.accounts.destroy', $supervisor))
            ->assertRedirect(route('dashboard.admin.accounts.index'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('users', ['id' => $supervisor->id]);
    }

    public function test_supervisor_with_assigned_internship_cannot_be_deleted_and_unactivated_cannot_be_toggled_active(): void
    {
        $admin = $this->createUser('admin@example.test', 'Admin Kepegawaian');
        $student = $this->createUser('student@example.test', 'Mahasiswa');
        $assignedSupervisor = $this->createUser('assigned@example.test', 'Pengawas Bidang');
        $unactivatedSupervisor = $this->createUser('pending@example.test', 'Pengawas Bidang', ['is_active' => false]);

        $application = new InternApplication;
        $application->applicant_id = $student->id;
        $application->applicant_name = $student->name;
        $application->applicant_email = $student->email;
        $application->applicant_phone = '08123456789';
        $application->institution_name = 'Poltekkes';
        $application->status = config('intern-applications.codes.accepted');
        $application->submitted_at = now();
        $application->save();

        $internship = new Internship;
        $internship->intern_application_id = $application->id;
        $internship->student_id = $student->id;
        $internship->primary_supervisor_id = $admin->id;
        $internship->field_supervisor_id = $assignedSupervisor->id;
        $internship->start_date = '2026-11-01';
        $internship->end_date = '2026-11-30';
        $internship->unit_name = 'Bidang Kesmas';
        $internship->save();

        // Hapus diblokir karena memiliki penugasan bimbingan.
        $this->actingAs($admin, 'web')
            ->delete(route('dashboard.admin.accounts.destroy', $assignedSupervisor))
            ->assertRedirect(route('dashboard.admin.accounts.index'))
            ->assertSessionHasErrors('account');
        $this->assertDatabaseHas('users', ['id' => $assignedSupervisor->id]);

        // Akun belum aktivasi tidak bisa dipaksa aktif lewat toggle.
        $this->post(route('dashboard.admin.accounts.toggle', $unactivatedSupervisor))
            ->assertRedirect(route('dashboard.admin.accounts.index'))
            ->assertSessionHasErrors('account');
        $this->assertFalse($unactivatedSupervisor->fresh()->is_active);
    }

    private function createUser(string $email, string $roleLabel, array $attributes = []): User
    {
        $isActive = $attributes['is_active'] ?? true;

        return User::factory()->create([
            'name' => $attributes['name'] ?? 'Pengguna Uji',
            'email' => $email,
            'role' => $this->roleCode($roleLabel),
            'is_active' => $isActive,
            'email_verified_at' => $isActive ? now() : null,
        ]);
    }

    private function roleCode(string $label): string
    {
        $role = array_search($label, config('roles.internal', []), true);
        $this->assertIsString($role);

        return $role;
    }

    private function activationToken(string $activationUrl): string
    {
        $token = basename((string) parse_url($activationUrl, PHP_URL_PATH));
        $this->assertNotSame('', $token);

        return $token;
    }
}
