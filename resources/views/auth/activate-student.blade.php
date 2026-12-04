<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="referrer" content="no-referrer">
        <link rel="icon" type="image/png" href="{{ asset('images/logo-banjarmasin.png') }}">
        <title>Aktivasi Akun · Dinas Kesehatan Kota Banjarmasin</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <main class="container min-vh-100 d-flex align-items-center py-5">
            <div class="row justify-content-center w-100">
                <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
                    <section class="card border-0 shadow-sm overflow-hidden">
                        <div class="card-header hero-gradient text-white px-4 py-3 d-flex align-items-center gap-3 border-0">
                            <img src="{{ asset('images/logo-banjarmasin.png') }}"
                                 alt="Logo Pemerintah Kota Banjarmasin"
                                 class="flex-shrink-0"
                                 style="height: 48px; width: auto; display: block; filter: drop-shadow(0 3px 8px rgba(0, 0, 0, 0.28));">
                            <div>
                                <div class="fw-semibold small">Magang &amp; Absensi Digital</div>
                                <div class="text-white-50" style="font-size: 0.78rem;">Dinas Kesehatan Kota Banjarmasin</div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <h1 class="h4 fw-bold mb-1">Aktivasi akun {{ strtolower($accountLabel) }}</h1>
                            <p class="text-body-secondary small mb-4">Buat password untuk mengaktifkan akun Anda. Tautan ini berlaku selama {{ config('auth.passwords.users.expire') }} menit.</p>

                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form method="POST" action="{{ route($activationRoute) }}">
                                @csrf
                                <input type="hidden" name="token" value="{{ $token }}">

                                <div class="mb-3">
                                    <label for="email" class="form-label fw-medium">Email</label>
                                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" class="form-control" maxlength="255" autocomplete="username" required>
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label fw-medium">Password baru</label>
                                    <input id="password" name="password" type="password" class="form-control" autocomplete="new-password" minlength="12" required>
                                    <div class="form-text">Gunakan minimal 12 karakter.</div>
                                </div>

                                <div class="mb-4">
                                    <label for="password_confirmation" class="form-label fw-medium">Konfirmasi password</label>
                                    <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" minlength="12" required>
                                </div>

                                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Aktifkan akun</button>
                            </form>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </body>
</html>
