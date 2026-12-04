<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\Console\Exception\RuntimeException;

#[Signature('app:create-admin')]
#[Description('Provision the first Admin Kepegawaian account.')]
class CreateAdminUser extends Command
{
    public function handle(): int
    {
        if (! $this->laravel->runningInConsole() || ! $this->input->isInteractive()) {
            $this->error('Command ini hanya dapat dijalankan secara interaktif melalui Artisan CLI.');

            return self::FAILURE;
        }

        $adminRole = array_search('Admin Kepegawaian', config('roles.internal', []), true);

        if (! is_string($adminRole)) {
            $this->error('Role Admin Kepegawaian tidak tersedia pada konfigurasi role.');

            return self::FAILURE;
        }

        $nameInput = $this->ask('Nama Admin');
        $name = is_string($nameInput) ? trim($nameInput) : '';
        $nameValidator = Validator::make(
            ['name' => $name],
            ['name' => ['required', 'string', 'max:255']],
            [
                'name.required' => 'Nama Admin wajib diisi.',
                'name.max' => 'Nama Admin maksimal 255 karakter.',
            ],
        );

        if ($nameValidator->fails()) {
            $this->error($nameValidator->errors()->first());

            return self::FAILURE;
        }

        $emailInput = $this->ask('Email Admin');
        $email = is_string($emailInput) ? Str::lower(trim($emailInput)) : '';
        $emailValidator = Validator::make(
            ['email' => $email],
            ['email' => ['required', 'email', 'max:255']],
            [
                'email.required' => 'Email Admin wajib diisi.',
                'email.email' => 'Format Email Admin tidak valid.',
                'email.max' => 'Email Admin maksimal 255 karakter.',
            ],
        );

        if ($emailValidator->fails()) {
            $this->error($emailValidator->errors()->first());

            return self::FAILURE;
        }

        if ($this->emailExists($email)) {
            $this->error('Email Admin sudah terdaftar. Akun yang ada tidak diubah.');

            return self::FAILURE;
        }

        try {
            $password = $this->secret('Password Admin', false);
        } catch (RuntimeException) {
            $this->error('Terminal tidak mendukung input password tersembunyi. Proses dibatalkan.');

            return self::FAILURE;
        }

        if (! is_string($password) || Str::length($password) < 12) {
            $this->error('Password Admin minimal 12 karakter.');

            return self::FAILURE;
        }

        try {
            $passwordConfirmation = $this->secret('Konfirmasi password', false);
        } catch (RuntimeException) {
            $this->error('Terminal tidak mendukung input password tersembunyi. Proses dibatalkan.');

            return self::FAILURE;
        }

        if (! is_string($passwordConfirmation) || ! hash_equals($password, $passwordConfirmation)) {
            $this->error('Konfirmasi password tidak cocok.');

            return self::FAILURE;
        }

        try {
            $creationResult = DB::transaction(function () use ($name, $email, $password, $adminRole): string {
                if ($this->emailExists($email)) {
                    return 'duplicate';
                }

                $user = new User;
                $user->name = $name;
                $user->email = $email;
                $user->password = Hash::make($password);
                $user->role = $adminRole;
                $user->is_active = true;

                return $user->save() ? 'created' : 'failed';
            });
        } catch (UniqueConstraintViolationException) {
            $this->error('Email Admin sudah terdaftar. Akun yang ada tidak diubah.');

            return self::FAILURE;
        } catch (QueryException) {
            $this->error('Akun Admin tidak dapat disimpan. Tidak ada perubahan akun yang dilaporkan.');

            return self::FAILURE;
        }

        if ($creationResult === 'duplicate') {
            $this->error('Email Admin sudah terdaftar. Akun yang ada tidak diubah.');

            return self::FAILURE;
        }

        if ($creationResult !== 'created') {
            $this->error('Akun Admin tidak dapat disimpan.');

            return self::FAILURE;
        }

        $this->info('Akun Admin berhasil dibuat.');

        return self::SUCCESS;
    }

    private function emailExists(string $email): bool
    {
        return User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->exists();
    }
}
