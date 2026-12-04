<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const AUTHENTICATION_ERROR = 'Email atau password tidak valid.';

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $authenticated = Auth::guard('web')->attempt([
            'email' => Str::lower(trim($validated['email'])),
            'password' => $validated['password'],
            'is_active' => true,
        ]);

        if (! $authenticated) {
            return $this->failedAuthentication();
        }

        $user = Auth::guard('web')->user();
        $internalRoles = config('roles.internal', []);

        if ($user === null || ! array_key_exists($user->role, $internalRoles)) {
            Auth::guard('web')->logout();
            $this->invalidateSession($request);

            return $this->failedAuthentication();
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $this->invalidateSession($request);

        return to_route('login')->with('status', 'Anda telah keluar.');
    }

    private function failedAuthentication(): RedirectResponse
    {
        return back()
            ->withErrors(['email' => self::AUTHENTICATION_ERROR])
            ->onlyInput('email');
    }

    private function invalidateSession(Request $request): void
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
