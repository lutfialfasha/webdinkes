<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApplicationDocument;
use App\Models\InternApplication;
use App\Models\User;
use App\Services\StudentAccountActivationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InternApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $statusLabels = config('intern-applications.labels', []);
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(array_keys($statusLabels))],
        ], [
            'q.max' => 'Pencarian maksimal 100 karakter.',
            'status.in' => 'Filter status tidak valid.',
        ]);

        $applications = InternApplication::query()
            ->when($validated['q'] ?? null, function (Builder $query, string $search): void {
                $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

                $query->where(function (Builder $query) use ($search, $operator): void {
                    $query->where('applicant_name', $operator, '%'.$search.'%')
                        ->orWhere('applicant_email', $operator, '%'.$search.'%')
                        ->orWhere('institution_name', $operator, '%'.$search.'%');
                });
            })
            ->when($validated['status'] ?? null, function (Builder $query, string $status): void {
                $query->where('status', $status);
            })
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('dashboard.admin.applications.index', [
            'applications' => $applications,
            'statusLabels' => $statusLabels,
        ]);
    }

    public function show(InternApplication $internApplication): View
    {
        $internApplication->load(['documents', 'decidedBy', 'applicant']);

        return view('dashboard.admin.applications.show', [
            'internApplication' => $internApplication,
            'statusLabels' => config('intern-applications.labels', []),
            'studentRole' => $this->studentRole(),
        ]);
    }

    public function download(
        InternApplication $internApplication,
        ApplicationDocument $document,
    ): RedirectResponse|StreamedResponse {
        $applicationDocument = $internApplication->documents()
            ->whereKey($document->getKey())
            ->first();

        if ($applicationDocument === null || ! $this->isSafeStoragePath($applicationDocument->storage_path)) {
            return to_route('dashboard.admin.applications.show', $internApplication)
                ->with('status', 'Dokumen ini tidak dapat diakses.');
        }

        $privateDisk = Storage::disk('private');

        if (! $privateDisk->exists($applicationDocument->storage_path)) {
            return to_route('dashboard.admin.applications.show', $internApplication)
                ->with('status', 'File dokumen tidak tersedia.');
        }

        $downloadFilename = basename(str_replace('\\', '/', $applicationDocument->original_filename));
        $downloadFilename = preg_replace('/[\x00-\x1F\x7F]/u', '', $downloadFilename) ?? '';

        if ($downloadFilename === '' || $downloadFilename === '.' || $downloadFilename === '..') {
            $downloadFilename = 'dokumen';
        }

        $allowedMimes = match (strtolower(pathinfo($downloadFilename, PATHINFO_EXTENSION))) {
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword', 'application/x-ole-storage', 'application/octet-stream'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
            default => [],
        };
        $storedMimeType = $privateDisk->mimeType($applicationDocument->storage_path);

        if (
            $allowedMimes === []
            || ! in_array($applicationDocument->mime_type, $allowedMimes, true)
            || ! in_array($storedMimeType, $allowedMimes, true)
        ) {
            return to_route('dashboard.admin.applications.show', $internApplication)
                ->with('status', 'File dokumen tidak cocok dengan format yang didukung.');
        }

        return $privateDisk->download($applicationDocument->storage_path, $downloadFilename, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function decide(
        Request $request,
        InternApplication $internApplication,
        StudentAccountActivationService $activationService,
    ): RedirectResponse {
        $decisionCodes = config('intern-applications.decision_codes', []);
        $validated = $request->validate([
            'decision' => ['required', 'string', Rule::in($decisionCodes)],
            'decision_note' => ['nullable', 'string', 'max:5000'],
        ], [
            'decision.in' => 'Keputusan yang dipilih tidak valid.',
            'decision_note.max' => 'Catatan keputusan maksimal 5000 karakter.',
        ]);

        $adminId = $request->user('web')?->getAuthIdentifier();

        if (! is_numeric($adminId)) {
            abort(403);
        }

        try {
            $result = DB::transaction(function () use ($internApplication, $validated, $adminId): array {
                $lockedApplication = InternApplication::query()
                    ->lockForUpdate()
                    ->findOrFail($internApplication->getKey());

                if ($lockedApplication->status !== config('intern-applications.codes.pending')) {
                    return ['kind' => 'already_decided'];
                }

                $student = null;

                if ($validated['decision'] === config('intern-applications.codes.accepted')) {
                    $studentRole = $this->studentRole();
                    $applicationEmail = is_string($lockedApplication->applicant_email)
                        ? Str::lower(trim($lockedApplication->applicant_email))
                        : '';

                    if ($studentRole === null || filter_var($applicationEmail, FILTER_VALIDATE_EMAIL) === false) {
                        return ['kind' => 'email_conflict'];
                    }

                    if ($lockedApplication->applicant_id !== null) {
                        $student = User::query()
                            ->lockForUpdate()
                            ->find($lockedApplication->applicant_id);

                        if (
                            $student === null
                            || $student->role !== $studentRole
                            || Str::lower(trim($student->email)) !== $applicationEmail
                        ) {
                            return ['kind' => 'email_conflict'];
                        }
                    } else {
                        $existingUser = User::query()
                            ->whereRaw('LOWER(email) = ?', [$applicationEmail])
                            ->lockForUpdate()
                            ->first();

                        if ($existingUser !== null) {
                            return ['kind' => 'email_conflict'];
                        }

                        $student = new User;
                        $student->name = $lockedApplication->applicant_name;
                        $student->email = $applicationEmail;
                        $student->password = Str::random(64);
                        $student->role = $studentRole;
                        $student->is_active = false;
                        $student->save();
                        $lockedApplication->applicant_id = $student->getKey();
                    }
                }

                $lockedApplication->status = $validated['decision'];
                $lockedApplication->decided_by_id = $adminId;
                $lockedApplication->decided_at = now();
                $lockedApplication->decision_note = $validated['decision_note'] ?? null;
                $lockedApplication->save();

                return ['kind' => 'decided', 'student' => $student];
            });
        } catch (QueryException $exception) {
            if ($this->isEmailUniqueViolation($exception)) {
                return back()->withErrors([
                    'decision' => 'Email pendaftar sudah digunakan oleh akun lain. Periksa identitas dan kepemilikan email sebelum menerima pendaftaran.',
                ]);
            }

            return back()->withErrors([
                'decision' => 'Keputusan tidak dapat disimpan. Periksa kembali email pendaftar dan coba lagi.',
            ]);
        }

        if ($result['kind'] === 'email_conflict') {
            return back()->withErrors([
                'decision' => 'Email pendaftar sudah digunakan atau akun terkait tidak cocok. Periksa identitas dan kepemilikan email sebelum menerima pendaftaran.',
            ]);
        }

        if ($result['kind'] === 'already_decided') {
            return back()->withErrors([
                'decision' => 'Pendaftaran ini sudah diputuskan dan tidak dapat diubah.',
            ]);
        }

        $decisionLabel = config('intern-applications.labels.'.$validated['decision']);
        $statusMessage = 'Pendaftaran berhasil ditandai: '.$decisionLabel.'.';

        if ($validated['decision'] === config('intern-applications.codes.accepted')) {
            /** @var User|null $student */
            $student = $result['student'];

            if ($student !== null && ! $student->is_active) {
                $activationSent = $activationService->sendActivationLink($student);
                $statusMessage = $activationSent
                    ? 'Pendaftaran diterima dan akun mahasiswa dibuat. Tautan aktivasi telah dikirim melalui email.'
                    : 'Pendaftaran diterima dan akun mahasiswa dibuat, tetapi email aktivasi gagal dikirim. Periksa konfigurasi mail lalu kirim ulang melalui detail pendaftaran.';
            }
        }

        return to_route('dashboard.admin.applications.show', $internApplication)
            ->with('status', $statusMessage);
    }

    public function resendActivation(
        InternApplication $internApplication,
        StudentAccountActivationService $activationService,
    ): RedirectResponse {
        $internApplication->loadMissing('applicant');
        $student = $internApplication->applicant;

        if (
            $internApplication->status !== config('intern-applications.codes.accepted')
            || $student === null
            || $student->role !== $this->studentRole()
            || $student->is_active
        ) {
            return to_route('dashboard.admin.applications.show', $internApplication)
                ->with('status', 'Tautan aktivasi tidak dapat dikirim untuk akun ini.');
        }

        $activationSent = $activationService->sendActivationLink($student);
        $statusMessage = $activationSent
            ? 'Tautan aktivasi baru berhasil dikirim. Tautan sebelumnya sudah tidak berlaku.'
            : 'Akun tetap tidak aktif, tetapi email aktivasi gagal dikirim. Periksa konfigurasi mail dan coba kembali.';

        return to_route('dashboard.admin.applications.show', $internApplication)
            ->with('status', $statusMessage);
    }

    private function studentRole(): ?string
    {
        $role = array_search('Mahasiswa', config('roles.internal', []), true);

        return is_string($role) ? $role : null;
    }

    private function isEmailUniqueViolation(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'users.email')
            || str_contains($message, 'users_email_unique');
    }

    private function isSafeStoragePath(string $path): bool
    {
        if (
            $path === ''
            || str_contains($path, "\0")
            || str_contains($path, '\\')
            || str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:/', $path) === 1
            || parse_url($path, PHP_URL_SCHEME) !== null
        ) {
            return false;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }

        return true;
    }
}
