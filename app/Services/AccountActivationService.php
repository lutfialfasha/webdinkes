<?php

namespace App\Services;

use App\Mail\AccountActivationMail;
use App\Mail\StudentAccountActivationMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class AccountActivationService
{
    public function sendActivationLink(User $user): bool
    {
        return $this->sendMail(
            $user,
            'student-activation.create',
            new StudentAccountActivationMail(
                $user->name,
                '',
                (int) config('auth.passwords.users.expire'),
            ),
        );
    }

    public function sendSupervisorActivationLink(User $user): bool
    {
        return $this->sendMail(
            $user,
            'supervisor-activation.create',
            new AccountActivationMail(
                $user->name,
                '',
                (int) config('auth.passwords.users.expire'),
                'Pengawas Bidang',
            ),
        );
    }

    private function sendMail(User $user, string $routeName, StudentAccountActivationMail|AccountActivationMail $mail): bool
    {
        if ($this->usesLogTransport(config('mail.default'))) {
            return false;
        }

        try {
            $token = Password::broker('users')->createToken($user);
            $mail->activationUrl = route($routeName, [
                'token' => $token,
                'email' => $user->email,
            ]);

            Mail::to($user->email)->send($mail);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param  array{token: string, email: string, password: string, password_confirmation: string}  $credentials
     */
    public function activate(array $credentials, string $expectedRole): string
    {
        return Password::broker('users')->reset(
            $credentials,
            function (User $user, string $password) use ($expectedRole): void {
                DB::transaction(function () use ($user, $password, $expectedRole): void {
                    $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());

                    if ($lockedUser->role !== $expectedRole || $lockedUser->is_active) {
                        throw new RuntimeException('Activation token can no longer be used.');
                    }

                    $lockedUser->password = $password;
                    $lockedUser->is_active = true;
                    $lockedUser->email_verified_at = now();
                    $lockedUser->setRememberToken(Str::random(60));
                    $lockedUser->save();
                });
            },
        );
    }

    private function usesLogTransport(string $mailerName): bool
    {
        $mailer = config('mail.mailers.'.$mailerName, []);

        if (($mailer['transport'] ?? null) === 'log') {
            return true;
        }

        foreach ($mailer['mailers'] ?? [] as $fallbackMailer) {
            if ($this->usesLogTransport($fallbackMailer)) {
                return true;
            }
        }

        return false;
    }
}
