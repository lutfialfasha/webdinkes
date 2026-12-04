<?php

namespace Tests\Feature;

use App\Models\EvaluationComponent;
use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\InternshipEvaluation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-04 11:00:00', 'Asia/Makassar'));
    }

    public function test_supervisor_cannot_start_evaluation_when_active_weights_do_not_equal_100(): void
    {
        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student');
        $internship = $this->createInternship($student, $admin, $supervisor, '2026-11-01', '2026-11-30');

        $this->actingAs($admin, 'web')
            ->post(route('dashboard.admin.evaluation-components.store'), [
                'name' => 'Kedisiplinan',
                'weight' => '60.00',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('dashboard.admin.evaluation-components.index'));

        $this->actingAs($supervisor, 'web')
            ->from(route('dashboard.supervisor.evaluations.show', $internship->id))
            ->post(route('dashboard.supervisor.evaluations.start', $internship->id))
            ->assertSessionHasErrors('evaluation');

        $this->assertDatabaseCount('internship_evaluations', 0);
    }

    public function test_supervisor_can_start_save_draft_and_submit_evaluation_with_snapshot_integrity(): void
    {
        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $student = $this->createUser('student');
        $internship = $this->createInternship($student, $admin, $supervisor, '2026-11-01', '2026-11-30');

        // Admin mengatur komponen sehingga total bobot tepat 100%.
        $this->actingAs($admin, 'web')->post(route('dashboard.admin.evaluation-components.store'), [
            'name' => 'Kedisiplinan',
            'weight' => '40.00',
            'sort_order' => 1,
        ])->assertSessionHasNoErrors();

        $this->post(route('dashboard.admin.evaluation-components.store'), [
            'name' => 'Kinerja Tugas',
            'weight' => '60.00',
            'sort_order' => 2,
        ])->assertSessionHasNoErrors();

        $discipline = EvaluationComponent::query()->where('name', 'Kedisiplinan')->sole();
        $performance = EvaluationComponent::query()->where('name', 'Kinerja Tugas')->sole();

        // Pengawas membuat draf evaluasi (snapshot).
        $this->actingAs($supervisor, 'web')
            ->post(route('dashboard.supervisor.evaluations.start', $internship->id))
            ->assertRedirect(route('dashboard.supervisor.evaluations.show', $internship->id))
            ->assertSessionHasNoErrors();

        $evaluation = InternshipEvaluation::query()->with('items')->sole();
        $this->assertSame('draft', $evaluation->status);
        $this->assertCount(2, $evaluation->items);

        // Mahasiswa belum boleh melihat draf evaluasi di dashboard.
        $this->actingAs($student, 'web')
            ->get(route('dashboard.student'))
            ->assertOk()
            ->assertSee('Belum tersedia');

        // Admin mengubah bobot komponen master dan mencoba menghapus komponen terpakai.
        $this->actingAs($admin, 'web')
            ->put(route('dashboard.admin.evaluation-components.update', $discipline), [
                'name' => 'Kedisiplinan Revisi',
                'weight' => '50.00',
                'sort_order' => 1,
            ])
            ->assertSessionHasNoErrors();

        $this->from(route('dashboard.admin.evaluation-components.index'))
            ->delete(route('dashboard.admin.evaluation-components.destroy', $discipline))
            ->assertSessionHasErrors('component');

        // Snapshot evaluasi tetap menggunakan nama dan bobot lama (40% dan 60%).
        $itemsByComponent = $evaluation->fresh('items')->items->keyBy('evaluation_component_id');
        $this->assertSame('Kedisiplinan', $itemsByComponent[$discipline->id]->component_name);
        $this->assertSame('40.00', $itemsByComponent[$discipline->id]->weight);

        // Pengawas menyimpan draf lalu mengirim evaluasi akhir.
        $disciplineItem = $itemsByComponent[$discipline->id];
        $performanceItem = $itemsByComponent[$performance->id];

        $this->actingAs($supervisor, 'web')
            ->put(route('dashboard.supervisor.evaluations.update', $internship->id), [
                'action' => 'save',
                'items' => [
                    $disciplineItem->id => ['score' => '75', 'note' => 'Catatan draf'],
                    $performanceItem->id => ['score' => '85', 'note' => null],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('draft', $evaluation->fresh()->status);

        $this->put(route('dashboard.supervisor.evaluations.update', $internship->id), [
            'action' => 'submit',
            'items' => [
                $disciplineItem->id => ['score' => '80', 'note' => 'Tepat waktu'],
                $performanceItem->id => ['score' => '90', 'note' => 'Sangat baik'],
            ],
        ])->assertRedirect(route('dashboard.supervisor.evaluations.show', $internship->id))
            ->assertSessionHasNoErrors();

        $evaluation->refresh();
        $this->assertSame('submitted', $evaluation->status);
        $this->assertSame('86.00', $evaluation->final_score);
        $this->assertNotNull($evaluation->submitted_at);

        // Evaluasi yang sudah dikirim terkunci dan tidak bisa diubah lagi.
        $this->from(route('dashboard.supervisor.evaluations.show', $internship->id))
            ->put(route('dashboard.supervisor.evaluations.update', $internship->id), [
                'action' => 'submit',
                'items' => [
                    $disciplineItem->id => ['score' => '100', 'note' => null],
                    $performanceItem->id => ['score' => '100', 'note' => null],
                ],
            ])
            ->assertSessionHasErrors('evaluation');

        // Mahasiswa dan Admin dapat melihat nilai akhir resmi.
        $this->actingAs($student, 'web')
            ->get(route('dashboard.student'))
            ->assertOk()
            ->assertSee('86,00');

        $this->actingAs($admin, 'web')
            ->get(route('dashboard.admin.internships.show', $internship->id))
            ->assertOk()
            ->assertSee('86,00')
            ->assertSee('Kedisiplinan');
    }

    public function test_supervisor_cannot_evaluate_active_or_unassigned_period_and_non_admin_cannot_manage_components(): void
    {
        $admin = $this->createUser('admin');
        $supervisor = $this->createUser('supervisor');
        $otherSupervisor = $this->createUser('supervisor', 'Pengawas Lain');
        $student = $this->createUser('student');

        $activeInternship = $this->createInternship($student, $admin, $supervisor, '2026-12-01', '2026-12-31');
        $completedInternship = $this->createInternship($student, $admin, $supervisor, '2026-10-01', '2026-10-31');

        // Pengawas tidak dapat memulai penilaian pada periode yang masih aktif.
        $this->actingAs($supervisor, 'web')
            ->get(route('dashboard.supervisor.evaluations.show', $activeInternship->id))
            ->assertNotFound();

        // Pengawas lain yang tidak ditugaskan tidak dapat melihat periode selesai milik rekannya.
        $this->actingAs($otherSupervisor, 'web')
            ->get(route('dashboard.supervisor.evaluations.show', $completedInternship->id))
            ->assertNotFound();

        // Non-admin tidak boleh mengelola komponen penilaian.
        $this->actingAs($supervisor, 'web')
            ->get(route('dashboard.admin.evaluation-components.index'))
            ->assertForbidden();

        $this->actingAs($student, 'web')
            ->get(route('dashboard.admin.evaluation-components.index'))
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
    ): Internship {
        $application = new InternApplication;
        $application->applicant_id = $student->id;
        $application->applicant_name = $student->name;
        $application->applicant_email = $student->email;
        $application->applicant_phone = '08123456789';
        $application->institution_name = 'Universitas Islam Kalimantan';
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
        $internship->unit_name = 'Bidang Pelayanan Kesehatan';
        $internship->save();

        return $internship;
    }
}
