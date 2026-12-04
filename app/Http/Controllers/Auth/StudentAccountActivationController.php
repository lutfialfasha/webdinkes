<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AccountActivationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password as PasswordRule;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class StudentAccountActivationController extends Controller
{
    public function create(Request $request, string $token): Response
    {
        return response()->view('auth.activate-student', [
            'email' => $request->query('email', ''),
            'token' => $token,
            'accountLabel' => 'Mahasiswa',
            'activationRoute' => 'student-activation.store',
        ])->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function store(Request $request, AccountActivationService $activationService): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', PasswordRule::min(12), 'confirmed'],
        ], [
            'token.required' => 'Tautan aktivasi tidak valid atau telah kedaluwarsa.',
            'email.required' => 'Email tidak valid.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->except([
                'token',
                'password',
                'password_confirmation',
            ]));
        }

        $validated = $validator->validated();

        try {
            $studentRole = $this->studentRole();

            if ($studentRole === null) {
                throw new RuntimeException('Student role is not configured.');
            }

            $status = $activationService->activate($validated, $studentRole);
        } catch (Throwable) {
            return back()->withErrors([
                'activation' => 'Tautan aktivasi tidak valid, telah kedaluwarsa, atau sudah digunakan.',
            ]);
        }

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors([
                'activation' => 'Tautan aktivasi tidak valid, telah kedaluwarsa, atau sudah digunakan.',
            ]);
        }

        $request->session()->regenerate();

        return to_route('login')->with('status', 'Akun berhasil diaktifkan. Silakan masuk menggunakan password baru.');
    }

    private function studentRole(): ?string
    {
        $role = array_search('Mahasiswa', config('roles.internal', []), true);

        return is_string($role) ? $role : null;
    }
}
