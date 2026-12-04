<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\EvaluationComponent;
use App\Models\Internship;
use App\Models\InternshipEvaluation;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupervisorEvaluationController extends Controller
{
    /**
     * Menampilkan periode magang yang sudah selesai
     * dan ditugaskan kepada Pengawas Bidang login.
     */
    public function index(Request $request): View
    {
        $internships = $this->completedInternshipsForSupervisor($request)
            ->with([
                'student:id,name,email',
                'application:id,institution_name',
                'evaluation:id,internship_id,evaluator_id,status,final_score,submitted_at',
                'evaluation.evaluator:id,name',
            ])
            ->withCount([
                'attendanceRecords',
                'dailyReports',
            ])
            ->orderByDesc('end_date')
            ->orderByDesc('id')
            ->paginate(15);

        $activeWeightHundredths = $this->activeWeightHundredths();

        return view('dashboard.supervisor.evaluations.index', [
            'internships' => $internships,
            'activeWeight' => number_format(
                $activeWeightHundredths / 100,
                2,
                '.',
                ''
            ),
            'isWeightComplete' => $activeWeightHundredths === 10000,
        ]);
    }

    /**
     * Menampilkan detail periode dan formulir evaluasi.
     */
    public function show(
        Request $request,
        int $internshipId
    ): View {
        $internship = $this->completedInternshipsForSupervisor($request)
            ->with([
                'student:id,name,email',
                'application:id,institution_name',
                'evaluation.evaluator:id,name',
                'evaluation.items.component:id,name',
            ])
            ->findOrFail($internshipId);

        $activeComponents = EvaluationComponent::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $activeWeightHundredths = $this->activeWeightHundredths();

        $evaluation = $internship->evaluation;

        $isEvaluator = $evaluation !== null
            && (int) $evaluation->evaluator_id === (int) $request->user('web')->id;

        $snapshotWeightHundredths = $evaluation?->items
            ->sum(fn ($item): int => self::weightToHundredths($item->weight));

        return view('dashboard.supervisor.evaluations.show', [
            'internship' => $internship,
            'activeComponents' => $activeComponents,
            'activeWeight' => number_format(
                $activeWeightHundredths / 100,
                2,
                '.',
                ''
            ),
            'isWeightComplete' => $activeWeightHundredths === 10000,
            'evaluation' => $evaluation,
            'isEvaluator' => $isEvaluator,
            'isSnapshotWeightComplete' => $snapshotWeightHundredths === 10000,
            'attendanceCount' => $internship->attendanceRecords()->count(),
            'approvedAppealCount' => $internship->attendanceAppeals()
                ->where('status', 'approved')
                ->count(),
            'approvedReportCount' => $internship->dailyReports()
                ->where('status', 'approved')
                ->count(),
        ]);
    }

    /**
     * Membuat draf evaluasi dan menyalin komponen aktif
     * beserta bobotnya sebagai snapshot.
     */
    public function start(
        Request $request,
        int $internshipId
    ): RedirectResponse {
        $supervisorId = (int) $request->user('web')->getKey();

        DB::transaction(function () use (
            $request,
            $internshipId,
            $supervisorId
        ): void {
            $internship = $this->completedInternshipsForSupervisor($request)
                ->lockForUpdate()
                ->findOrFail($internshipId);

            if ($internship->evaluation()->exists()) {
                throw ValidationException::withMessages([
                    'evaluation' => 'Evaluasi untuk periode magang ini sudah pernah dibuat.',
                ]);
            }

            $components = EvaluationComponent::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $weightHundredths = $components->sum(
                fn (EvaluationComponent $component): int =>
                    self::weightToHundredths($component->weight)
            );

            if ($components->isEmpty() || $weightHundredths !== 10000) {
                throw ValidationException::withMessages([
                    'evaluation' => 'Evaluasi belum dapat dimulai. Pastikan tersedia komponen aktif dengan total bobot tepat 100%. Hubungi Admin jika pengaturan belum lengkap.',
                ]);
            }

            $evaluation = $internship->evaluation()->create([
                'evaluator_id' => $supervisorId,
                'status' => 'draft',
            ]);

            foreach ($components as $component) {
                $evaluation->items()->create([
                    'evaluation_component_id' => $component->id,
                    'component_name' => $component->name,
                    'weight' => $component->weight,
                    'score' => '0.00',
                    'note' => null,
                ]);
            }
        }, attempts: 3);

        return to_route(
            'dashboard.supervisor.evaluations.show',
            $internshipId
        )->with(
            'status',
            'Draf evaluasi berhasil dibuat. Silakan isi nilai setiap komponen.'
        );
    }

    /**
     * Menyimpan draf atau mengirim evaluasi akhir.
     */
    public function update(
        Request $request,
        int $internshipId
    ): RedirectResponse {
        $data = $request->validate([
            'action' => [
                'required',
                'in:save,submit',
            ],
            'items' => [
                'required',
                'array',
                'min:1',
            ],
            'items.*.score' => [
                'required',
                'numeric',
                'min:0',
                'max:100',
                'decimal:0,2',
            ],
            'items.*.note' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ], [
            'action.required' => 'Tindakan penyimpanan wajib dipilih.',
            'action.in' => 'Tindakan evaluasi tidak valid.',
            'items.required' => 'Data nilai komponen tidak ditemukan.',
            'items.min' => 'Minimal satu komponen penilaian wajib diisi.',
            'items.*.score.required' => 'Nilai setiap komponen wajib diisi.',
            'items.*.score.numeric' => 'Nilai komponen harus berupa angka.',
            'items.*.score.min' => 'Nilai komponen minimal 0.',
            'items.*.score.max' => 'Nilai komponen maksimal 100.',
            'items.*.score.decimal' => 'Nilai maksimal menggunakan dua angka desimal.',
            'items.*.note.max' => 'Catatan setiap komponen maksimal 5.000 karakter.',
        ]);

        $supervisorId = (int) $request->user('web')->getKey();
        $shouldSubmit = $data['action'] === 'submit';

        DB::transaction(function () use (
            $request,
            $internshipId,
            $supervisorId,
            $data,
            $shouldSubmit
        ): void {
            $internship = $this->completedInternshipsForSupervisor($request)
                ->lockForUpdate()
                ->findOrFail($internshipId);

            $evaluation = $internship->evaluation()
                ->where('evaluator_id', $supervisorId)
                ->with('items')
                ->lockForUpdate()
                ->firstOrFail();

            if ($evaluation->status !== 'draft') {
                throw ValidationException::withMessages([
                    'evaluation' => 'Evaluasi ini sudah dikirim dan tidak dapat diubah.',
                ]);
            }

            $evaluationItems = $evaluation->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $submittedItems = $data['items'];

            $expectedIds = $evaluationItems->keys()
                ->map(fn ($id): int => (int) $id)
                ->all();

            $submittedIds = array_map(
                'intval',
                array_keys($submittedItems)
            );

            sort($expectedIds);
            sort($submittedIds);

            if ($expectedIds !== $submittedIds) {
                throw ValidationException::withMessages([
                    'items' => 'Daftar komponen evaluasi berubah atau tidak lengkap. Muat ulang halaman sebelum menyimpan.',
                ]);
            }

            foreach ($evaluationItems as $item) {
                $values = $submittedItems[$item->id];

                $item->score = $values['score'];
                $item->note = isset($values['note'])
                    ? trim($values['note'])
                    : null;

                $item->save();
            }

            if ($shouldSubmit) {
                $snapshotWeightHundredths = $evaluationItems->sum(
                    fn ($item): int =>
                        self::weightToHundredths($item->weight)
                );

                if ($snapshotWeightHundredths !== 10000) {
                    throw ValidationException::withMessages([
                        'evaluation' => 'Evaluasi tidak dapat dikirim karena total bobot pada snapshot tidak tepat 100%. Hubungi Admin.',
                    ]);
                }

                $finalScore = round(
                    $evaluationItems->sum(
                        fn ($item): float =>
                            ((float) $item->score * (float) $item->weight) / 100
                    ),
                    2
                );

                $evaluation->status = 'submitted';
                $evaluation->final_score = number_format(
                    $finalScore,
                    2,
                    '.',
                    ''
                );
                $evaluation->submitted_at = now(
                    (string) config('app.timezone', 'Asia/Makassar')
                );
                $evaluation->save();
            }
        }, attempts: 3);

        $message = $shouldSubmit
            ? 'Evaluasi akhir berhasil dikirim dan nilai akhir telah dihitung.'
            : 'Draf evaluasi berhasil disimpan. Anda masih dapat melanjutkan pengisian.';

        return to_route(
            'dashboard.supervisor.evaluations.show',
            $internshipId
        )->with('status', $message);
    }

    /**
     * Periode hanya dapat dinilai setelah tanggal selesai terlewati.
     * Data dibatasi pada Pengawas Bidang yang sedang login.
     */
    private function completedInternshipsForSupervisor(
        Request $request
    ): Builder {
        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $today = CarbonImmutable::now($timezone)->toDateString();

        return Internship::query()
            ->where('field_supervisor_id', $request->user('web')->id)
            ->whereDate('end_date', '<', $today);
    }

    /**
     * Menghitung total bobot komponen aktif dalam dua angka desimal.
     */
    private function activeWeightHundredths(): int
    {
        return EvaluationComponent::query()
            ->where('is_active', true)
            ->get(['weight'])
            ->sum(
                fn (EvaluationComponent $component): int =>
                    self::weightToHundredths($component->weight)
            );
    }

    /**
     * Mengubah bobot menjadi bilangan bulat dua desimal
     * untuk menghindari ketidakakuratan perhitungan float.
     */
    private static function weightToHundredths(
        string|int|float $weight
    ): int {
        $formatted = number_format((float) $weight, 2, '.', '');
        [$whole, $fraction] = explode('.', $formatted);

        return ((int) $whole * 100) + (int) $fraction;
    }
}
