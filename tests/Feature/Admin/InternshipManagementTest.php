<?php

namespace Tests\Feature\Admin;

use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InternshipManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_the_internship_list_and_create_form(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.internships.index'))
            ->assertOk()
            ->assertSee('Manajemen Data Magang')
            ->assertSee('Tambah periode magang');

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.internships.create'))
            ->assertOk()
            ->assertSee('Tanggal mulai')
            ->assertSee('Tanggal selesai')
            ->assertSee('Unit/bidang penempatan')
            ->assertSee('Simpan periode magang')
            ->assertSee('name="_token"', false)
            ->assertDontSee('name="status"', false);
    }

    public function test_internship_form_lists_only_accepted_applications_with_active_students_and_active_admins(): void
    {
        $admin = $this->createAdmin('Admin Aktif');
        $inactiveAdmin = $this->createAdmin('Admin Nonaktif', false);
        $activeSupervisor = $this->createSupervisor('Pengawas Aktif');
        $this->createSupervisor('Pengawas Nonaktif', false);
        $eligibleStudent = $this->createStudent('Mahasiswa Aktif');
        $inactiveStudent = $this->createStudent('Mahasiswa Nonaktif', false);

        $this->createApplicationRecord($eligibleStudent, config('intern-applications.codes.accepted'), 'Institusi Eligible');
        $this->createApplicationRecord($eligibleStudent, config('intern-applications.codes.pending'), 'Institusi Pending');
        $this->createApplicationRecord($eligibleStudent, config('intern-applications.codes.rejected'), 'Institusi Ditolak');
        $this->createApplicationRecord($inactiveStudent, config('intern-applications.codes.accepted'), 'Institusi Akun Nonaktif');

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.internships.create'))
            ->assertOk()
            ->assertSee('Mahasiswa Aktif')
            ->assertSee($eligibleStudent->email)
            ->assertSee('Institusi Eligible')
            ->assertSee('Admin Aktif')
            ->assertSee($activeSupervisor->name)
            ->assertDontSee('Institusi Pending')
            ->assertDontSee('Institusi Ditolak')
            ->assertDontSee('Mahasiswa Nonaktif')
            ->assertDontSee('Admin Nonaktif')
            ->assertDontSee('Pengawas Nonaktif');
    }

    public function test_admin_can_create_an_internship_with_derived_status_and_no_side_effects(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-20 10:00:00', 'Asia/Makassar'));
        $admin = $this->createAdmin();
        $fieldSupervisor = $this->createSupervisor();
        $student = $this->createStudent();
        $application = $this->createApplicationRecord($student, config('intern-applications.codes.accepted'));
        $userCount = User::query()->count();

        $response = $this->actingAs($admin, 'web')->post(route('dashboard.admin.internships.store'), [
            'intern_application_id' => $application->id,
            'start_date' => '2026-11-20',
            'end_date' => '2026-12-01',
            'unit_name' => 'Bidang Pelayanan',
            'primary_supervisor_id' => $admin->id,
            'field_supervisor_id' => $fieldSupervisor->id,
            'field_supervisor_name' => 'Pengawas Bidang',
            'status' => 'rejected',
            'student_id' => 999,
        ]);

        $internship = Internship::query()->sole();
        $response->assertRedirect(route('dashboard.admin.internships.show', $internship));
        $this->assertSame(config('internships.statuses.active.code'), $internship->status);
        $this->assertSame($student->id, $internship->student_id);
        $this->assertSame($application->id, $internship->intern_application_id);
        $this->assertSame($admin->id, $internship->primary_supervisor_id);
        $this->assertSame($fieldSupervisor->id, $internship->field_supervisor_id);
        $this->assertSame('Pengawas Bidang', $internship->field_supervisor_name);
        $this->assertSame($userCount, User::query()->count());
        $this->assertSame(config('intern-applications.codes.accepted'), $application->fresh()->status);
        $this->assertSame(0, DB::table('attendance_records')->count());
        $this->assertSame(0, DB::table('daily_reports')->count());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
    }

    public function test_internship_status_uses_confirmed_codes_and_inclusive_date_boundaries(): void
    {
        $admin = $this->createAdmin();
        $fieldSupervisor = $this->createSupervisor();
        $student = $this->createStudent();
        $application = $this->createApplicationRecord($student, config('intern-applications.codes.accepted'));

        $cases = [
            ['2026-11-21', '2026-11-25', '2026-11-20', 'upcoming'],
            ['2026-11-20', '2026-11-25', '2026-11-20', 'active'],
            ['2026-11-15', '2026-11-20', '2026-11-20', 'active'],
            ['2026-11-15', '2026-11-19', '2026-11-20', 'completed'],
        ];

        foreach ($cases as [$startDate, $endDate, $today, $expectedStatus]) {
            $this->travelTo(CarbonImmutable::parse($today.' 12:00:00', 'Asia/Makassar'));
            $this->actingAs($admin, 'web')->post(route('dashboard.admin.internships.store'), [
                'intern_application_id' => $application->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'unit_name' => 'Unit Uji',
                'primary_supervisor_id' => $admin->id,
                'field_supervisor_id' => $fieldSupervisor->id,
            ])->assertSessionHasNoErrors();

            $this->assertSame($expectedStatus, Internship::query()->latest('id')->firstOrFail()->status);
        }
    }

    public function test_status_is_recalculated_by_application_timezone_without_saving_the_record(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-19 23:59:00', 'Asia/Makassar'));
        $admin = $this->createAdmin();
        $fieldSupervisor = $this->createSupervisor();
        $student = $this->createStudent();
        $application = $this->createApplicationRecord($student, config('intern-applications.codes.accepted'));

        $this->actingAs($admin, 'web')->post(route('dashboard.admin.internships.store'), [
            'intern_application_id' => $application->id,
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-20',
            'unit_name' => 'Unit Uji',
            'primary_supervisor_id' => $admin->id,
            'field_supervisor_id' => $fieldSupervisor->id,
        ])->assertSessionHasNoErrors();

        $internship = Internship::query()->sole();
        $this->assertSame('upcoming', $internship->status);

        $this->travelTo(CarbonImmutable::parse('2026-11-20 00:01:00', 'Asia/Makassar'));
        $this->assertSame('active', $internship->fresh()->currentStatus());
        $this->assertSame('upcoming', $internship->fresh()->status);
    }

    public function test_saving_a_changed_date_recalculates_the_stored_status(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-20 10:00:00', 'Asia/Makassar'));
        $admin = $this->createAdmin();
        $fieldSupervisor = $this->createSupervisor();
        $student = $this->createStudent();
        $application = $this->createApplicationRecord($student, config('intern-applications.codes.accepted'));

        $this->actingAs($admin, 'web')->post(route('dashboard.admin.internships.store'), [
            'intern_application_id' => $application->id,
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-25',
            'unit_name' => 'Unit Uji',
            'primary_supervisor_id' => $admin->id,
            'field_supervisor_id' => $fieldSupervisor->id,
        ])->assertSessionHasNoErrors();

        $internship = Internship::query()->sole();
        $internship->start_date = '2026-11-21';
        $internship->end_date = '2026-11-30';
        $internship->save();

        $this->assertSame('upcoming', $internship->fresh()->status);
    }

    public function test_internship_creation_rejects_invalid_date_range_and_does_not_accept_forged_status(): void
    {
        $admin = $this->createAdmin();
        $fieldSupervisor = $this->createSupervisor();
        $student = $this->createStudent();
        $application = $this->createApplicationRecord($student, config('intern-applications.codes.accepted'));

        $this->actingAs($admin, 'web')->from(route('dashboard.admin.internships.create'))
            ->post(route('dashboard.admin.internships.store'), [
                'intern_application_id' => $application->id,
                'start_date' => '2026-11-21',
                'end_date' => '2026-11-20',
                'unit_name' => 'Unit Uji',
                'primary_supervisor_id' => $admin->id,
                'field_supervisor_id' => $fieldSupervisor->id,
                'status' => 'active',
            ])
            ->assertSessionHasErrors('end_date');

        $this->assertSame(0, Internship::query()->count());
    }

    public function test_only_accepted_applications_and_active_student_and_admin_accounts_can_be_assigned(): void
    {
        $admin = $this->createAdmin();
        $fieldSupervisor = $this->createSupervisor();
        $inactiveAdmin = $this->createAdmin('Admin Nonaktif', false);
        $activeStudent = $this->createStudent();
        $inactiveStudent = $this->createStudent('Mahasiswa Nonaktif', false);
        $accepted = $this->createApplicationRecord($activeStudent, config('intern-applications.codes.accepted'));
        $pending = $this->createApplicationRecord($activeStudent, config('intern-applications.codes.pending'));
        $rejected = $this->createApplicationRecord($activeStudent, config('intern-applications.codes.rejected'));
        $inactiveStudentApplication = $this->createApplicationRecord($inactiveStudent, config('intern-applications.codes.accepted'));

        foreach ([
            [$pending, $admin, 'intern_application_id'],
            [$rejected, $admin, 'intern_application_id'],
            [$inactiveStudentApplication, $admin, 'intern_application_id'],
            [$accepted, $inactiveAdmin, 'primary_supervisor_id'],
        ] as [$application, $supervisor, $errorKey]) {
            $this->actingAs($admin, 'web')->post(route('dashboard.admin.internships.store'), [
                'intern_application_id' => $application->id,
                'start_date' => '2026-11-20',
                'end_date' => '2026-11-25',
                'unit_name' => 'Unit Uji',
                'primary_supervisor_id' => $supervisor->id,
                'field_supervisor_id' => $fieldSupervisor->id,
            ])->assertSessionHasErrors($errorKey);
        }

        $this->assertSame(0, Internship::query()->count());
    }

    public function test_student_cannot_be_selected_as_the_primary_supervisor(): void
    {
        $admin = $this->createAdmin();
        $fieldSupervisor = $this->createSupervisor();
        $student = $this->createStudent();
        $application = $this->createApplicationRecord($student, config('intern-applications.codes.accepted'));

        $this->actingAs($admin, 'web')->post(route('dashboard.admin.internships.store'), [
            'intern_application_id' => $application->id,
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-25',
            'unit_name' => 'Unit Uji',
            'primary_supervisor_id' => $student->id,
            'field_supervisor_id' => $fieldSupervisor->id,
        ])->assertSessionHasErrors('primary_supervisor_id');

        $this->assertSame(0, Internship::query()->count());
    }

    public function test_one_student_can_have_multiple_internship_history_records(): void
    {
        $admin = $this->createAdmin();
        $fieldSupervisor = $this->createSupervisor();
        $student = $this->createStudent();
        $application = $this->createApplicationRecord($student, config('intern-applications.codes.accepted'));

        foreach (['Unit Pertama', 'Unit Kedua'] as $unitName) {
            $this->actingAs($admin, 'web')->post(route('dashboard.admin.internships.store'), [
                'intern_application_id' => $application->id,
                'start_date' => '2026-11-20',
                'end_date' => '2026-11-25',
                'unit_name' => $unitName,
                'primary_supervisor_id' => $admin->id,
                'field_supervisor_id' => $fieldSupervisor->id,
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame(2, $student->internshipsAsStudent()->count());
    }

    public function test_admin_can_view_the_dynamic_status_badge(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-20 10:00:00', 'Asia/Makassar'));
        $admin = $this->createAdmin();
        $fieldSupervisor = $this->createSupervisor();
        $student = $this->createStudent();
        $application = $this->createApplicationRecord($student, config('intern-applications.codes.accepted'));
        $internship = new Internship;
        $internship->intern_application_id = $application->id;
        $internship->student_id = $student->id;
        $internship->primary_supervisor_id = $admin->id;
        $internship->field_supervisor_id = $fieldSupervisor->id;
        $internship->start_date = '2026-11-20';
        $internship->end_date = '2026-11-25';
        $internship->unit_name = 'Unit Uji';
        $internship->save();

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.internships.show', $internship))
            ->assertOk()
            ->assertSee('Status periode')
            ->assertSee('Sedang Berlangsung')
            ->assertSee(config('internships.statuses.active.badge_class'));

        $this->get(route('dashboard.admin.internships.index'))
            ->assertOk()
            ->assertSee('Status periode')
            ->assertSee('Sedang Berlangsung');
    }

    public function test_admin_cannot_assign_a_non_supervisor_as_field_supervisor(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();
        $application = $this->createApplicationRecord($student, config('intern-applications.codes.accepted'));

        $this->actingAs($admin, 'web')->post(route('dashboard.admin.internships.store'), [
            'intern_application_id' => $application->id,
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-25',
            'unit_name' => 'Unit Uji',
            'primary_supervisor_id' => $admin->id,
            'field_supervisor_id' => $admin->id,
        ])->assertSessionHasErrors('field_supervisor_id');

        $this->assertSame(0, Internship::query()->count());
    }

    public function test_legacy_field_supervisor_name_remains_visible_without_an_account_relation(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();
        $application = $this->createApplicationRecord($student, config('intern-applications.codes.accepted'));
        $internship = new Internship;
        $internship->intern_application_id = $application->id;
        $internship->student_id = $student->id;
        $internship->primary_supervisor_id = $admin->id;
        $internship->start_date = '2026-11-20';
        $internship->end_date = '2026-11-25';
        $internship->unit_name = 'Unit Lama';
        $internship->field_supervisor_name = 'Nama Pengawas Tersimpan';
        $internship->save();

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.internships.show', $internship))
            ->assertOk()
            ->assertSee('Nama Pengawas Tersimpan');

        $this->assertNull($internship->fresh()->field_supervisor_id);
    }

    public function test_assigned_field_supervisor_cannot_be_deleted(): void
    {
        $admin = $this->createAdmin();
        $fieldSupervisor = $this->createSupervisor();
        $student = $this->createStudent();
        $application = $this->createApplicationRecord($student, config('intern-applications.codes.accepted'));

        $this->actingAs($admin, 'web')->post(route('dashboard.admin.internships.store'), [
            'intern_application_id' => $application->id,
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-25',
            'unit_name' => 'Unit Uji',
            'primary_supervisor_id' => $admin->id,
            'field_supervisor_id' => $fieldSupervisor->id,
        ])->assertSessionHasNoErrors();

        try {
            $fieldSupervisor->delete();
            $this->fail('Assigned supervisor deletion should be restricted by the foreign key.');
        } catch (QueryException) {
            $this->assertModelExists($fieldSupervisor->fresh());
        }
    }

    public function test_admin_can_change_field_supervisor_on_an_existing_internship(): void
    {
        $admin = $this->createAdmin();
        $originalSupervisor = $this->createSupervisor('Pengawas Awal');
        $replacementSupervisor = $this->createSupervisor('Pengawas Pengganti');
        $student = $this->createStudent();
        $application = $this->createApplicationRecord($student, config('intern-applications.codes.accepted'));
        $internship = new Internship;
        $internship->intern_application_id = $application->id;
        $internship->student_id = $student->id;
        $internship->primary_supervisor_id = $admin->id;
        $internship->field_supervisor_id = $originalSupervisor->id;
        $internship->start_date = '2026-11-20';
        $internship->end_date = '2026-11-25';
        $internship->unit_name = 'Unit Uji';
        $internship->field_supervisor_name = 'Nama Lama';
        $internship->save();

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.internships.edit', $internship))
            ->assertOk()
            ->assertSee('Pengawas Pengganti');

        $this->put(route('dashboard.admin.internships.update', $internship), [
            'start_date' => '2026-11-21',
            'end_date' => '2026-11-26',
            'unit_name' => 'Unit Uji Diperbarui',
            'primary_supervisor_id' => $admin->id,
            'field_supervisor_id' => $replacementSupervisor->id,
            'field_supervisor_name' => 'Nama Lama',
        ])->assertRedirect(route('dashboard.admin.internships.show', $internship));

        $this->assertSame($replacementSupervisor->id, $internship->fresh()->field_supervisor_id);
        $this->assertSame($admin->id, $internship->fresh()->primary_supervisor_id);
        $this->assertSame('Nama Lama', $internship->fresh()->field_supervisor_name);
    }

    public function test_non_admin_cannot_manage_internships_and_guest_or_inactive_admin_is_blocked(): void
    {
        $this->get(route('dashboard.admin.internships.index'))->assertRedirect(route('login'));

        $student = $this->createStudent();
        $this->actingAs($student, 'web')
            ->get(route('dashboard.admin.internships.index'))
            ->assertForbidden();
        $this->actingAs($student, 'web')
            ->post(route('dashboard.admin.internships.store'))
            ->assertForbidden();

        $inactiveAdmin = $this->createAdmin('Admin Nonaktif', false);
        $this->actingAs($inactiveAdmin, 'web')
            ->get(route('dashboard.admin.internships.index'))
            ->assertRedirect(route('login'));
    }

    private function createApplicationRecord(User $student, string $status, string $institutionName = 'Institusi Uji'): InternApplication
    {
        $application = new InternApplication;
        $application->applicant_id = $student->id;
        $application->applicant_name = $student->name;
        $application->applicant_email = $student->email;
        $application->applicant_phone = '08123456789';
        $application->institution_name = $institutionName;
        $application->status = $status;
        $application->submitted_at = now();
        $application->save();

        return $application;
    }

    private function createAdmin(string $name = 'Admin Uji', bool $isActive = true): User
    {
        return User::factory()->create([
            'name' => $name,
            'role' => $this->roleCode('Admin Kepegawaian'),
            'is_active' => $isActive,
        ]);
    }

    private function createStudent(string $name = 'Mahasiswa Uji', bool $isActive = true): User
    {
        return User::factory()->create([
            'name' => $name,
            'role' => $this->roleCode('Mahasiswa'),
            'is_active' => $isActive,
        ]);
    }

    private function createSupervisor(string $name = 'Pengawas Uji', bool $isActive = true): User
    {
        return User::factory()->create([
            'name' => $name,
            'role' => $this->roleCode('Pengawas Bidang'),
            'is_active' => $isActive,
        ]);
    }

    private function roleCode(string $label): string
    {
        $role = array_search($label, config('roles.internal', []), true);

        $this->assertIsString($role);

        return $role;
    }
}
