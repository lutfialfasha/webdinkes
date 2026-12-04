<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" type="image/png" href="{{ asset('images/logo-banjarmasin.png') }}">
        <title>Masuk · {{ config('app.name', 'Sistem Informasi Magang Dinkes Banjarmasin') }}</title>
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
                            <h1 class="h4 fw-bold mb-1">Masuk</h1>
                            <p class="text-body-secondary small mb-4">Gunakan akun internal yang telah diaktifkan.</p>

                            @if (session('status'))
                                <div class="alert alert-info" role="status">{{ session('status') }}</div>
                            @endif

                            @if ($errors->has('email'))
                                <div class="alert alert-danger" role="alert">{{ $errors->first('email') }}</div>
                            @endif

                            <form method="POST" action="{{ route('login.store') }}">
                                @csrf

                                <div class="mb-3">
                                    <label for="email" class="form-label fw-medium">Email</label>
                                    <input
                                        id="email"
                                        name="email"
                                        type="email"
                                        value="{{ old('email') }}"
                                        class="form-control @error('email') is-invalid @enderror"
                                        autocomplete="username"
                                        maxlength="255"
                                        required
                                        autofocus
                                    >
                                </div>

                                <div class="mb-4">
                                    <label for="password" class="form-label fw-medium">Password</label>
                                    <div class="input-group">
                                        <input
                                            id="password"
                                            name="password"
                                            type="password"
                                            class="form-control @error('password') is-invalid @enderror"
                                            autocomplete="current-password"
                                            required
                                        >
                                        <button
                                            class="btn btn-outline-secondary"
                                            type="button"
                                            id="toggleLoginPassword"
                                            aria-label="Tampilkan password"
                                        >
                                            Tampil
                                        </button>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Masuk</button>
                            </form>

                            <div class="text-center mt-4 pt-3 border-top">
                                <a href="{{ url('/') }}" class="small text-decoration-none link-secondary">&larr; Kembali ke Beranda</a>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </main>
        <script>
            document.getElementById('toggleLoginPassword')?.addEventListener('click', function () {
                const input = document.getElementById('password');
                if (!input) {
                    return;
                }
                const hidden = input.type === 'password';
                input.type = hidden ? 'text' : 'password';
                this.textContent = hidden ? 'Sembunyi' : 'Tampil';
            });
        </script>
    </body>
</html>
