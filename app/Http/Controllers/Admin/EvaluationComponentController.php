<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EvaluationComponent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EvaluationComponentController extends Controller
{
    /**
     * Menampilkan komponen dan total bobot aktif.
     */
    public function index(): View
    {
        $components = EvaluationComponent::query()
            ->withCount('evaluationItems')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        $activeWeightHundredths = EvaluationComponent::query()
            ->where('is_active', true)
            ->get(['weight'])
            ->sum(fn (EvaluationComponent $item): int =>
                self::weightToHundredths($item->weight)
            );
        $activeComponentCount = EvaluationComponent::query()
            ->where('is_active', true)
            ->count();

        return view('dashboard.admin.evaluation-components.index', [
            'components' => $components,
            'activeComponentCount' => $activeComponentCount,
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
     * Menampilkan formulir komponen baru.
     */
    public function create(): View
    {
        return view('dashboard.admin.evaluation-components.create', [
            'component' => null,
        ]);
    }

    /**
     * Menyimpan komponen baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('evaluation_components', 'name'),
            ],
            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'weight' => [
                'required',
                'numeric',
                'gt:0',
                'lte:100',
                'decimal:0,2',
            ],
            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:65535',
            ],
        ], [
            'name.required' => 'Nama komponen wajib diisi.',
            'name.unique' => 'Nama komponen tersebut sudah digunakan.',
            'description.max' => 'Deskripsi maksimal 5.000 karakter.',
            'weight.required' => 'Bobot komponen wajib diisi.',
            'weight.gt' => 'Bobot harus lebih dari 0.',
            'weight.lte' => 'Bobot tidak boleh lebih dari 100%.',
            'weight.decimal' => 'Bobot maksimal menggunakan dua angka desimal.',
            'sort_order.integer' => 'Urutan harus berupa bilangan bulat.',
        ]);

        $component = new EvaluationComponent;
        $component->name = trim($data['name']);
        $component->description = $data['description'] ?? null;
        $component->weight = $data['weight'];
        $component->is_active = true;
        $component->sort_order = $data['sort_order'] ?? 0;
        $component->save();

        return to_route('dashboard.admin.evaluation-components.index')
            ->with('status', 'Komponen penilaian berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir perubahan komponen.
     */
    public function edit(EvaluationComponent $evaluationComponent): View
    {
        $evaluationComponent->loadCount('evaluationItems');

        return view('dashboard.admin.evaluation-components.edit', [
            'component' => $evaluationComponent,
        ]);
    }

    /**
     * Memperbarui komponen.
     */
    public function update(
        Request $request,
        EvaluationComponent $evaluationComponent
    ): RedirectResponse {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('evaluation_components', 'name')
                    ->ignore($evaluationComponent->id),
            ],
            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'weight' => [
                'required',
                'numeric',
                'gt:0',
                'lte:100',
                'decimal:0,2',
            ],
            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:65535',
            ],
        ], [
            'name.required' => 'Nama komponen wajib diisi.',
            'name.unique' => 'Nama komponen tersebut sudah digunakan.',
            'description.max' => 'Deskripsi maksimal 5.000 karakter.',
            'weight.required' => 'Bobot komponen wajib diisi.',
            'weight.gt' => 'Bobot harus lebih dari 0.',
            'weight.lte' => 'Bobot tidak boleh lebih dari 100%.',
            'weight.decimal' => 'Bobot maksimal menggunakan dua angka desimal.',
            'sort_order.integer' => 'Urutan harus berupa bilangan bulat.',
        ]);

        $evaluationComponent->name = trim($data['name']);
        $evaluationComponent->description = $data['description'] ?? null;
        $evaluationComponent->weight = $data['weight'];
        $evaluationComponent->sort_order = $data['sort_order'] ?? 0;
        $evaluationComponent->save();

        return to_route('dashboard.admin.evaluation-components.index')
            ->with('status', 'Komponen penilaian berhasil diperbarui.');
    }

    /**
     * Mengaktifkan atau menonaktifkan komponen.
     */
    public function toggle(
        EvaluationComponent $evaluationComponent
    ): RedirectResponse {
        DB::transaction(function () use ($evaluationComponent): void {
            $component = EvaluationComponent::query()
                ->whereKey($evaluationComponent->id)
                ->lockForUpdate()
                ->firstOrFail();

            $component->is_active = ! $component->is_active;
            $component->save();
        }, attempts: 3);

        return to_route('dashboard.admin.evaluation-components.index')
            ->with('status', 'Status komponen penilaian berhasil diperbarui.');
    }

    /**
     * Menghapus komponen hanya jika belum pernah dipakai.
     */
    public function destroy(
        EvaluationComponent $evaluationComponent
    ): RedirectResponse {
        DB::transaction(function () use ($evaluationComponent): void {
            $component = EvaluationComponent::query()
                ->whereKey($evaluationComponent->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($component->evaluationItems()->exists()) {
                throw ValidationException::withMessages([
                    'component' => 'Komponen ini sudah digunakan dalam evaluasi. Nonaktifkan komponen jika tidak ingin menggunakannya lagi.',
                ]);
            }

            $component->delete();
        }, attempts: 3);

        return to_route('dashboard.admin.evaluation-components.index')
            ->with('status', 'Komponen penilaian berhasil dihapus.');
    }

    /**
     * Mengubah bobot desimal menjadi bilangan bulat dua desimal
     * agar pemeriksaan total bobot tidak bergantung pada float.
     */
    private static function weightToHundredths(string|int|float $weight): int
    {
        $formatted = number_format((float) $weight, 2, '.', '');
        [$whole, $fraction] = explode('.', $formatted);

        return ((int) $whole * 100) + (int) $fraction;
    }
}
