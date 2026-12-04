<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSupervisorAccountRequest;
use App\Http\Requests\UpdateSupervisorAccountRequest;
use App\Models\User;
use App\Services\AccountActivationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SupervisorAccountController extends Controller
{
    public function index(): View
    {
        $supervisors = User::query()
            ->where('role', $this->supervisorRole())
            ->withCount([
                'internshipsAsFieldSupervisor',
                'reviewedReportReviews',
                'evaluationsAsEvaluator',
                'reviewedAttendanceRequests',
            ])
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15);

        return view('dashboard.admin.accounts.index', [
            'supervisors' => $supervisors,
        ]);
    }

    public function create(): View
    {
        return view('dashboard.admin.accounts.create');
    }

    public function store(
        StoreSupervisorAccountRequest $request,
        AccountActivationService $activationService,
    ): RedirectResponse {
        $validated = $request->validated();
        $supervisor = new User;
        $supervisor->name = $validated['name'];
        $supervisor->email = $validated['email'];
        $supervisor->password = Str::random(64);
        $supervisor->role = $this->supervisorRole();
        $supervisor->is_active = false;
        $supervisor->save();

        $activationSent = $activationService->sendSupervisorActivationLink($supervisor);
        $statusMessage = $activationSent
            ? 'Akun Pengawas Bidang dibuat. Tautan aktivasi telah dikirim melalui email.'
            : 'Akun Pengawas Bidang dibuat tetapi email aktivasi gagal dikirim. Periksa konfigurasi mail lalu kirim ulang dari daftar akun.';

        return to_route('dashboard.admin.accounts.index')->with('status', $statusMessage);
    }

    public function edit(User $user): View
    {
        $this->ensureSupervisor($user);

        return view('dashboard.admin.accounts.edit', [
            'supervisor' => $user,
        ]);
    }

    public function update(UpdateSupervisorAccountRequest $request, User $user): RedirectResponse
    {
        $this->ensureSupervisor($user);

        $validated = $request->validated();
        $oldEmail = $user->email;

        $user->name = trim((string) $validated['name']);
        $user->email = $validated['email'];
        $user->save();

        if ($oldEmail !== $user->email && $user->email_verified_at === null) {
            DB::table('password_reset_tokens')->where('email', $oldEmail)->delete();
        }

        return to_route('dashboard.admin.accounts.index')
            ->with('status', 'Data akun Pengawas Bidang berhasil diperbarui.');
    }

    public function toggle(User $user): RedirectResponse
    {
        $this->ensureSupervisor($user);

        if (! $user->is_active && $user->email_verified_at === null) {
            return to_route('dashboard.admin.accounts.index')
                ->withErrors(['account' => 'Akun belum diaktifkan melalui tautan email. Gunakan Kirim ulang aktivasi terlebih dahulu.']);
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        $message = $user->is_active
            ? 'Akun Pengawas Bidang berhasil diaktifkan kembali.'
            : 'Akun Pengawas Bidang berhasil dinonaktifkan.';

        return to_route('dashboard.admin.accounts.index')->with('status', $message);
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->ensureSupervisor($user);

        $hasDependencies = $user->internshipsAsFieldSupervisor()->exists()
            || $user->reviewedReportReviews()->exists()
            || $user->evaluationsAsEvaluator()->exists()
            || $user->reviewedAttendanceRequests()->exists();

        if ($hasDependencies) {
            return to_route('dashboard.admin.accounts.index')
                ->withErrors(['account' => 'Akun Pengawas Bidang tidak dapat dihapus karena masih memiliki data bimbingan, pemeriksaan laporan, atau evaluasi. Nonaktifkan akun jika tidak lagi digunakan.']);
        }

        DB::transaction(function () use ($user): void {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete();
        });

        return to_route('dashboard.admin.accounts.index')
            ->with('status', 'Akun Pengawas Bidang berhasil dihapus.');
    }

    public function resendActivation(User $user, AccountActivationService $activationService): RedirectResponse
    {
        if ($user->role !== $this->supervisorRole() || $user->is_active) {
            return to_route('dashboard.admin.accounts.index')
                ->with('status', 'Tautan aktivasi tidak dapat dikirim untuk akun ini.');
        }

        $activationSent = $activationService->sendSupervisorActivationLink($user);
        $statusMessage = $activationSent
            ? 'Tautan aktivasi baru berhasil dikirim. Tautan sebelumnya sudah tidak berlaku.'
            : 'Email aktivasi gagal dikirim. Periksa konfigurasi mail dan coba kembali.';

        return to_route('dashboard.admin.accounts.index')->with('status', $statusMessage);
    }

    private function ensureSupervisor(User $user): void
    {
        abort_unless($user->role === $this->supervisorRole(), 404);
    }

    private function supervisorRole(): string
    {
        abort_unless(array_key_exists('supervisor', config('roles.internal', [])), 500);

        return 'supervisor';
    }
}
