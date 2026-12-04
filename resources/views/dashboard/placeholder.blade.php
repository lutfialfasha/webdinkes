<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Dashboard · {{ config('app.name', 'Sistem Informasi Magang Dinkes Banjarmasin') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-body-tertiary">
        <main class="container py-5">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-8">
                    <section class="card border-0 shadow-sm">
                        <div class="card-body p-4 p-md-5">
                            <p class="text-primary fw-semibold mb-2">{{ $roleLabel }}</p>
                            <h1 class="h3">Dashboard sementara</h1>
                            <p class="text-body-secondary">Area ini hanya membuktikan autentikasi dan pembatasan role.</p>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-primary">Keluar</button>
                            </form>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </body>
</html>
