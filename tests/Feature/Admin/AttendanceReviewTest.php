<?php

namespace Tests\Feature\Admin;

use App\Models\AttendanceCorrectionAudit;
use App\Models\AttendanceRecord;
use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AttendanceReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-11-26 14:30:00', 'Asia/Makassar'));
    }

    public function test_assigned_admin_sees_only_attendance_from_their_internships(): void
    {
        $admin = $this->createAdmin();
        $otherAdmin = $this->createAdmin('Admin Lain');
        $ownRecord = $this->createAttendanceRecord($this->createInternship($admin));
        $otherRecord = $this->createAttendanceRecord($this->createInternship($otherAdmin));

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.attendance.index'))
            ->assertOk()
            ->assertSee('Review Absensi')
            ->assertSee('Mahasiswa Uji')
            ->assertSee('Institusi Uji')
            ->assertSee('Unit Uji')
            ->assertSee('08:00')
            ->assertDontSee('Mahasiswa Admin Lain')
            ->assertDontSee(route('dashboard.admin.attendance.show', $otherRecord->id));

        $this->get(route('dashboard.admin.attendance.show', $ownRecord->id))
            ->assertOk()
            ->assertSee('Informasi GPS dan validasi lokasi')
            ->assertSee('Check-In');
    }

    public function test_admin_who_is_not_assigned_cannot_view_or_mutate_an_attendance_record(): void
    {
        $admin = $this->createAdmin();
        $otherAdmin = $this->createAdmin('Admin Tidak Ditugaskan');
        $record = $this->createAttendanceRecord($this->createInternship($otherAdmin), true);

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.attendance.show', $record->id))
            ->assertNotFound();

        $this->post(route('dashboard.admin.attendance.checkout.update', $record->id), $this->checkoutPayload())
            ->assertNotFound();

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'check_out_at' => '2026-11-25 17:00:00',
            'status' => 'completed',
        ]);
        $this->assertDatabaseCount('attendance_correction_audits', 0);
    }

    public function test_admin_can_correct_checkout_and_audit_values_actor_and_server_time_are_saved(): void
    {
        $admin = $this->createAdmin();
        $record = $this->createAttendanceRecord($this->createInternship($admin), true);
        $originalLatitude = $record->check_out_latitude;
        $originalLongitude = $record->check_out_longitude;

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.attendance.checkout.update', $record->id), [
                ...$this->checkoutPayload('2026-11-25T17:45', 'Pemeriksaan buku piket dan konfirmasi pembimbing.'),
                'check_in_at' => '2000-01-01T00:00',
            ])
            ->assertRedirect(route('dashboard.admin.attendance.show', $record->id))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'check_out_at' => '2026-11-25 17:45:00',
            'check_out_latitude' => $originalLatitude,
            'check_out_longitude' => $originalLongitude,
            'check_in_at' => '2026-11-25 08:00:00',
            'status' => 'completed',
        ]);

        $audit = AttendanceCorrectionAudit::query()->sole();
        $this->assertSame($admin->id, $audit->actor_admin_id);
        $this->assertSame('checkout_corrected', $audit->action_type);
        $this->assertSame('2026-11-25 17:00:00', $audit->before_values['check_out_at']);
        $this->assertSame('2026-11-25 17:45:00', $audit->after_values['check_out_at']);
        $this->assertSame('completed', $audit->before_values['status']);
        $this->assertSame('completed', $audit->after_values['status']);
        $this->assertSame('Pemeriksaan buku piket dan konfirmasi pembimbing.', $audit->reason);
        $this->assertSame('2026-11-26 14:30:00', $audit->created_at->format('Y-m-d H:i:s'));
    }

    public function test_admin_can_record_a_forgotten_checkout_with_a_required_reason(): void
    {
        $admin = $this->createAdmin();
        $record = $this->createAttendanceRecord($this->createInternship($admin));

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.attendance.checkout.update', $record->id), $this->checkoutPayload('2026-11-25T16:30'))
            ->assertRedirect(route('dashboard.admin.attendance.show', $record->id))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'check_out_at' => '2026-11-25 16:30:00',
            'check_out_latitude' => null,
            'status' => 'completed',
        ]);
        $audit = AttendanceCorrectionAudit::query()->sole();
        $this->assertSame('checkout_recorded', $audit->action_type);
        $this->assertNull($audit->before_values['check_out_at']);
        $this->assertSame('2026-11-25 16:30:00', $audit->after_values['check_out_at']);
    }

    public function test_admin_can_cancel_checkout_and_audit_all_removed_checkout_values(): void
    {
        $admin = $this->createAdmin();
        $record = $this->createAttendanceRecord($this->createInternship($admin), true);

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.attendance.checkout.cancel', $record->id), [
                'reason' => 'Check-Out tercatat di luar jam berdasarkan pemeriksaan ulang.',
            ])
            ->assertRedirect(route('dashboard.admin.attendance.show', $record->id))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'check_out_at' => null,
            'check_out_latitude' => null,
            'check_out_longitude' => null,
            'check_out_accuracy_meters' => null,
            'check_out_distance_meters' => null,
            'check_out_location_validated' => null,
            'check_out_validation_reason' => null,
            'check_out_office_latitude' => null,
            'check_out_office_longitude' => null,
            'check_out_geofence_radius_meters' => null,
            'status' => 'checked_in',
        ]);

        $audit = AttendanceCorrectionAudit::query()->sole();
        $this->assertSame('checkout_cancelled', $audit->action_type);
        $this->assertSame('2026-11-25 17:00:00', $audit->before_values['check_out_at']);
        $this->assertSame(-3.3369, (float) $audit->before_values['check_out_latitude']);
        $this->assertSame('completed', $audit->before_values['status']);
        $this->assertNull($audit->after_values['check_out_at']);
        $this->assertSame('checked_in', $audit->after_values['status']);
    }

    public function test_checkout_requires_a_reason(): void
    {
        $admin = $this->createAdmin();
        $record = $this->createAttendanceRecord($this->createInternship($admin));

        $this->actingAs($admin, 'web')
            ->from(route('dashboard.admin.attendance.show', $record->id))
            ->post(route('dashboard.admin.attendance.checkout.update', $record->id), [
                'check_out_at' => '2026-11-25T09:00',
                'reason' => '',
            ])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'check_out_at' => null,
            'status' => 'checked_in',
        ]);
        $this->assertDatabaseCount('attendance_correction_audits', 0);
    }

    public function test_checkout_must_not_precede_checkin(): void
    {
        $admin = $this->createAdmin();
        $record = $this->createAttendanceRecord($this->createInternship($admin));

        $this->actingAs($admin, 'web')
            ->from(route('dashboard.admin.attendance.show', $record->id))
            ->post(route('dashboard.admin.attendance.checkout.update', $record->id), $this->checkoutPayload('2026-11-25T07:59'))
            ->assertSessionHasErrors('check_out_at');

        $this->assertDatabaseHas('attendance_records', ['id' => $record->id, 'check_out_at' => null, 'status' => 'checked_in']);
        $this->assertDatabaseCount('attendance_correction_audits', 0);
    }

    public function test_student_cannot_access_review_or_checkout_mutation_endpoints(): void
    {
        $admin = $this->createAdmin();
        $record = $this->createAttendanceRecord($this->createInternship($admin));
        $student = $record->internship->student;

        $this->actingAs($student, 'web')
            ->get(route('dashboard.admin.attendance.index'))
            ->assertForbidden();

        $this->post(route('dashboard.admin.attendance.checkout.update', $record->id), $this->checkoutPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('attendance_correction_audits', 0);
    }

    public function test_inactive_admin_cannot_open_attendance_review(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => false,
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.attendance.index'))
            ->assertRedirect(route('login'));
    }

    public function test_checkout_cancellation_requires_a_reason(): void
    {
        $admin = $this->createAdmin();
        $record = $this->createAttendanceRecord($this->createInternship($admin), true);

        $this->actingAs($admin, 'web')
            ->from(route('dashboard.admin.attendance.show', $record->id))
            ->post(route('dashboard.admin.attendance.checkout.cancel', $record->id), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'check_out_at' => '2026-11-25 17:00:00',
            'status' => 'completed',
        ]);
        $this->assertDatabaseCount('attendance_correction_audits', 0);
    }

    public function test_audit_failure_rolls_back_attendance_checkout_changes(): void
    {
        $admin = $this->createAdmin();
        $record = $this->createAttendanceRecord($this->createInternship($admin));

        AttendanceCorrectionAudit::creating(static function (): void {
            throw new RuntimeException('audit tidak tersedia');
        });

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($admin, 'web')
                ->post(route('dashboard.admin.attendance.checkout.update', $record->id), $this->checkoutPayload('2026-11-25T16:00'));
            $this->fail('Kegagalan menyimpan audit harus membatalkan transaksi.');
        } catch (RuntimeException $exception) {
            $this->assertSame('audit tidak tersedia', $exception->getMessage());
        }

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'check_out_at' => null,
            'status' => 'checked_in',
        ]);
        $this->assertDatabaseCount('attendance_correction_audits', 0);
    }

    public function test_audit_rows_reject_updates_and_deletes(): void
    {
        $admin = $this->createAdmin();
        $record = $this->createAttendanceRecord($this->createInternship($admin));
        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.attendance.checkout.update', $record->id), $this->checkoutPayload())
            ->assertSessionHasNoErrors();
        $audit = AttendanceCorrectionAudit::query()->sole();

        try {
            $audit->reason = 'Diubah';
            $audit->save();
            $this->fail('Audit tidak boleh diedit.');
        } catch (\LogicException) {
            $this->assertDatabaseHas('attendance_correction_audits', ['id' => $audit->id, 'reason' => 'Konfirmasi dengan catatan yang dapat dipertanggungjawabkan.']);
        }

        $this->expectException(\LogicException::class);
        $audit->delete();
    }

    /**
     * @return array{check_out_at: string, reason: string}
     */
    private function checkoutPayload(string $checkOutAt = '2026-11-25T17:30', string $reason = 'Konfirmasi dengan catatan yang dapat dipertanggungjawabkan.'): array
    {
        return [
            'check_out_at' => $checkOutAt,
            'reason' => $reason,
        ];
    }

    private function createAdmin(string $name = 'Admin Uji'): User
    {
        return User::factory()->create([
            'name' => $name,
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function createInternship(User $admin): Internship
    {
        $student = User::factory()->create([
            'name' => $admin->name === 'Admin Uji' ? 'Mahasiswa Uji' : 'Mahasiswa '.$admin->name,
            'role' => 'student',
            'is_active' => true,
        ]);
        $application = new InternApplication;
        $application->applicant_id = $student->id;
        $application->applicant_name = $student->name;
        $application->applicant_email = $student->email;
        $application->applicant_phone = '08123456789';
        $application->institution_name = 'Institusi Uji';
        $application->status = config('intern-applications.codes.accepted');
        $application->submitted_at = now();
        $application->save();

        $internship = new Internship;
        $internship->intern_application_id = $application->id;
        $internship->student_id = $student->id;
        $internship->primary_supervisor_id = $admin->id;
        $internship->start_date = '2026-11-01';
        $internship->end_date = '2026-12-01';
        $internship->unit_name = 'Unit Uji';
        $internship->save();

        return $internship;
    }

    private function createAttendanceRecord(Internship $internship, bool $withCheckout = false): AttendanceRecord
    {
        $record = new AttendanceRecord;
        $record->internship_id = $internship->id;
        $record->attendance_date = '2026-11-25';
        $record->check_in_at = '2026-11-25 08:00:00';
        $record->check_in_latitude = -3.336911;
        $record->check_in_longitude = 114.631849;
        $record->check_in_accuracy_meters = 8;
        $record->check_in_distance_meters = 0;
        $record->check_in_location_validated = true;
        $record->check_in_validation_reason = 'within_geofence';
        $record->check_in_office_latitude = -3.336911;
        $record->check_in_office_longitude = 114.631849;
        $record->check_in_geofence_radius_meters = 50;
        $record->status = 'checked_in';

        if ($withCheckout) {
            $record->check_out_at = '2026-11-25 17:00:00';
            $record->check_out_latitude = -3.336900;
            $record->check_out_longitude = 114.631800;
            $record->check_out_accuracy_meters = 7.5;
            $record->check_out_distance_meters = 1.25;
            $record->check_out_location_validated = true;
            $record->check_out_validation_reason = 'within_geofence';
            $record->check_out_office_latitude = -3.336911;
            $record->check_out_office_longitude = 114.631849;
            $record->check_out_geofence_radius_meters = 50;
            $record->status = 'completed';
        }

        $record->save();

        return $record;
    }
}
