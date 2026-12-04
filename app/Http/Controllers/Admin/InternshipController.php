<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInternshipRequest;
use App\Http\Requests\UpdateInternshipRequest;
use App\Models\CertificateSetting;
use App\Models\InternApplication;
use App\Models\Internship;
use App\Models\User;
use App\Services\CertificateService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InternshipController extends Controller
{
    public function index(): View
    {
        $internships = Internship::query()
            ->with([
                'application:id,institution_name',
                'student:id,name,email',
                'primarySupervisor:id,name,email',
                'fieldSupervisor:id,name,email',
            ])
            ->latest('id')
            ->paginate(15);

        return view('dashboard.admin.internships.index', [
            'internships' => $internships,
        ]);
    }

    public function create(): View
    {
        $internalRoles = config('roles.internal', []);
        $studentRole = array_search('Mahasiswa', $internalRoles, true);
        $adminRole = array_search('Admin Kepegawaian', $internalRoles, true);
        $acceptedStatus = config('intern-applications.codes.accepted');

        $eligibleApplications = InternApplication::query()
            ->where('status', $acceptedStatus)
            ->whereHas('applicant', function (Builder $query) use ($studentRole): void {
                $query->where('role', $studentRole)
                    ->where('is_active', true);
            })
            ->with('applicant:id,name,email')
            ->orderBy('applicant_name')
            ->orderBy('id')
            ->get();

        $activeAdmins = User::query()
            ->where('role', $adminRole)
            ->where('is_active', true)
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'email']);
        $activeSupervisors = $this->activeSupervisors();

        return view('dashboard.admin.internships.create', [
            'eligibleApplications' => $eligibleApplications,
            'activeAdmins' => $activeAdmins,
            'activeSupervisors' => $activeSupervisors,
        ]);
    }

    public function store(StoreInternshipRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $internalRoles = config('roles.internal', []);
        $studentRole = array_search('Mahasiswa', $internalRoles, true);
        $adminRole = array_search('Admin Kepegawaian', $internalRoles, true);
        $supervisorRole = 'supervisor';

        try {
            $internship = DB::transaction(function () use ($validated, $studentRole, $adminRole, $supervisorRole): Internship {
                $application = InternApplication::query()
                    ->whereKey($validated['intern_application_id'])
                    ->lockForUpdate()
                    ->first();

                $student = $application?->applicant()->lockForUpdate()->first();

                if (
                    $application === null
                    || $application->status !== config('intern-applications.codes.accepted')
                    || $student === null
                    || $student->role !== $studentRole
                    || ! $student->is_active
                ) {
                    throw ValidationException::withMessages([
                        'intern_application_id' => 'Mahasiswa harus memiliki pendaftaran accepted dan akun student yang aktif.',
                    ]);
                }

                $fieldSupervisor = User::query()
                    ->whereKey($validated['field_supervisor_id'])
                    ->lockForUpdate()
                    ->first();

                if (
                    $fieldSupervisor === null
                    || $fieldSupervisor->role !== $supervisorRole
                    || ! $fieldSupervisor->is_active
                ) {
                    throw ValidationException::withMessages([
                        'field_supervisor_id' => 'Pengawas Bidang harus merupakan akun Pengawas yang aktif.',
                    ]);
                }

                $primarySupervisor = User::query()
                    ->whereKey($validated['primary_supervisor_id'])
                    ->lockForUpdate()
                    ->first();

                if (
                    $primarySupervisor === null
                    || $primarySupervisor->role !== $adminRole
                    || ! $primarySupervisor->is_active
                ) {
                    throw ValidationException::withMessages([
                        'primary_supervisor_id' => 'Pembimbing utama harus merupakan akun Admin yang aktif.',
                    ]);
                }

                $internship = new Internship;
                $internship->intern_application_id = $application->id;
                $internship->student_id = $student->id;
                $internship->primary_supervisor_id = $primarySupervisor->id;
                $internship->field_supervisor_id = $fieldSupervisor->id;
                $internship->start_date = $validated['start_date'];
                $internship->end_date = $validated['end_date'];
                $internship->unit_name = $validated['unit_name'];
                $internship->field_supervisor_name = $validated['field_supervisor_name'] ?? null;
                $internship->save();

                return $internship;
            }, attempts: 3);
        } catch (QueryException $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors(['database' => 'Periode magang gagal disimpan. Silakan periksa kembali data dan coba lagi.']);
        }

        return to_route('dashboard.admin.internships.show', $internship)
            ->with('status', 'Periode magang berhasil disimpan.');
    }

    public function edit(Internship $internship): View
    {
        $internalRoles = config('roles.internal', []);
        $adminRole = array_search('Admin Kepegawaian', $internalRoles, true);
        $internship->load(['application:id,institution_name', 'student:id,name,email']);

        return view('dashboard.admin.internships.edit', [
            'internship' => $internship,
            'activeAdmins' => User::query()
                ->where('role', $adminRole)
                ->where('is_active', true)
                ->orderBy('name')
                ->orderBy('id')
                ->get(['id', 'name', 'email']),
            'activeSupervisors' => $this->activeSupervisors(),
        ]);
    }

    public function update(UpdateInternshipRequest $request, Internship $internship): RedirectResponse
    {
        $validated = $request->validated();
        $internalRoles = config('roles.internal', []);
        $adminRole = array_search('Admin Kepegawaian', $internalRoles, true);
        $supervisorRole = 'supervisor';

        $primarySupervisor = User::query()->find($validated['primary_supervisor_id']);
        $fieldSupervisor = User::query()->find($validated['field_supervisor_id']);

        if ($primarySupervisor?->role !== $adminRole || ! $primarySupervisor->is_active) {
            throw ValidationException::withMessages([
                'primary_supervisor_id' => 'Pembimbing utama harus merupakan akun Admin yang aktif.',
            ]);
        }

        if ($fieldSupervisor?->role !== $supervisorRole || ! $fieldSupervisor->is_active) {
            throw ValidationException::withMessages([
                'field_supervisor_id' => 'Pengawas Bidang harus merupakan akun Pengawas yang aktif.',
            ]);
        }

        $internship->start_date = $validated['start_date'];
        $internship->end_date = $validated['end_date'];
        $internship->unit_name = $validated['unit_name'];
        $internship->primary_supervisor_id = $primarySupervisor->id;
        $internship->field_supervisor_id = $fieldSupervisor->id;
        $internship->field_supervisor_name = $validated['field_supervisor_name'] ?? $internship->field_supervisor_name;
        $internship->save();

        return to_route('dashboard.admin.internships.show', $internship)
            ->with('status', 'Periode magang berhasil diperbarui.');
    }

    public function show(Internship $internship, CertificateService $certificates): View
    {
        $internship->load([
            'application:id,institution_name',
            'student:id,name,email',
            'primarySupervisor:id,name,email',
            'fieldSupervisor:id,name,email',
            'evaluation.evaluator:id,name,email',
            'evaluation.items.component:id,name',
            'activeCertificate',
            'certificates.issuedBy:id,name',
            'certificates.revokedBy:id,name',
        ]);

        $certificateSettings = CertificateSetting::current();

        return view('dashboard.admin.internships.show', [
            'internship' => $internship,
            'certificateSettings' => $certificateSettings,
            'certificateEligibility' => $certificates->evaluateEligibility($internship, $certificateSettings),
        ]);
    }

    /**
     * @return Collection<int, User>
     */
    private function activeSupervisors(): Collection
    {
        $supervisorRole = 'supervisor';

        return User::query()
            ->where('role', $supervisorRole)
            ->where('is_active', true)
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'email']);
    }
}
