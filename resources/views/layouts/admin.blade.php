<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" type="image/png" href="{{ asset('images/logo-banjarmasin.png') }}">
        <title>@yield('title', 'Dashboard Admin') · Sistem Informasi Pengelolaan Magang dan Absensi Digital</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <div class="app-shell">
            <aside class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="adminNavigation" aria-labelledby="adminNavigationLabel">
                <div class="d-flex align-items-center justify-content-between d-lg-none px-3 py-2 border-bottom">
                    <span class="fw-semibold small text-body-secondary" id="adminNavigationLabel">Menu Admin</span>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#adminNavigation" aria-label="Tutup navigasi"></button>
                </div>

                <a class="app-sidebar-brand" href="{{ route('dashboard.admin') }}">
                    <img src="{{ asset('images/logo-banjarmasin.png') }}" alt="Logo Pemerintah Kota Banjarmasin" class="app-brand-logo">
                    <span>
                        <span class="d-block fw-bold text-dark lh-sm">Magang &amp; Absensi</span>
                        <span class="d-block small text-body-secondary lh-sm">Dinkes Banjarmasin</span>
                    </span>
                </a>

                <nav class="py-2 flex-grow-1" aria-label="Navigasi Admin">
                    <div class="app-nav-section">Utama</div>
                    <a class="app-nav-link {{ request()->routeIs('dashboard.admin') ? 'active' : '' }}" @if (request()->routeIs('dashboard.admin')) aria-current="page" @endif href="{{ route('dashboard.admin') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                        <span>Dashboard</span>
                    </a>

                    <div class="app-nav-section">Administrasi</div>
                    <a class="app-nav-link {{ request()->routeIs('dashboard.admin.applications.*') ? 'active' : '' }}" @if (request()->routeIs('dashboard.admin.applications.*')) aria-current="page" @endif href="{{ route('dashboard.admin.applications.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                        <span>Pendaftaran Magang</span>
                    </a>
                    <a class="app-nav-link {{ request()->routeIs('dashboard.admin.internships.*') ? 'active' : '' }}" @if (request()->routeIs('dashboard.admin.internships.*')) aria-current="page" @endif href="{{ route('dashboard.admin.internships.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>Manajemen Data Magang</span>
                    </a>
                    <a class="app-nav-link {{ request()->routeIs('dashboard.admin.accounts.*') ? 'active' : '' }}" @if (request()->routeIs('dashboard.admin.accounts.*')) aria-current="page" @endif href="{{ route('dashboard.admin.accounts.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Manajemen Akun</span>
                    </a>

                    <div class="app-nav-section">Kehadiran</div>
                    <a class="app-nav-link {{ request()->routeIs('dashboard.admin.attendance.*') ? 'active' : '' }}" @if (request()->routeIs('dashboard.admin.attendance.*')) aria-current="page" @endif href="{{ route('dashboard.admin.attendance.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <span>Review Absensi</span>
                    </a>
                    <a class="app-nav-link {{ request()->routeIs('dashboard.admin.offsite-attendance.*') ? 'active' : '' }}" @if (request()->routeIs('dashboard.admin.offsite-attendance.*')) aria-current="page" @endif href="{{ route('dashboard.admin.offsite-attendance.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>Verifikasi Tugas Luar</span>
                    </a>
                    <a class="app-nav-link {{ request()->routeIs('dashboard.admin.attendance-appeals.*') ? 'active' : '' }}" @if (request()->routeIs('dashboard.admin.attendance-appeals.*')) aria-current="page" @endif href="{{ route('dashboard.admin.attendance-appeals.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        <span>Verifikasi Sanggah Absensi</span>
                    </a>

                    <div class="app-nav-section">Evaluasi &amp; Sertifikat</div>
                    <a class="app-nav-link {{ request()->routeIs('dashboard.admin.evaluation-components.*') ? 'active' : '' }}" @if (request()->routeIs('dashboard.admin.evaluation-components.*')) aria-current="page" @endif href="{{ route('dashboard.admin.evaluation-components.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                        <span>Komponen Penilaian</span>
                    </a>
                    <a class="app-nav-link {{ request()->routeIs('dashboard.admin.certificates.*') ? 'active' : '' }}" @if (request()->routeIs('dashboard.admin.certificates.*')) aria-current="page" @endif href="{{ route('dashboard.admin.certificates.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                        <span>Sertifikat Magang</span>
                    </a>
                </nav>

                <div class="p-3 border-top small text-body-secondary">
                    <div>Waktu server: <strong>WITA</strong></div>
                </div>
            </aside>

            <div class="app-main-wrap">
                <header class="app-topbar d-flex align-items-center justify-content-between px-3 px-lg-4 gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminNavigation" aria-controls="adminNavigation" aria-label="Buka navigasi">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                        </button>
                        <span class="badge text-bg-light border text-primary fw-semibold d-none d-sm-inline-block">
                            {{ config('roles.internal.'.auth()->user()->role, 'Admin') }}
                        </span>
                    </div>

                    <div class="d-flex align-items-center gap-3 ms-auto">
                        <div class="d-flex align-items-center gap-2">
                            <span class="app-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                            <div class="small lh-sm d-none d-sm-block">
                                <div class="fw-semibold text-dark">{{ auth()->user()->name }}</div>
                                <div class="text-body-secondary" style="font-size: 0.75rem;">{{ config('roles.internal.'.auth()->user()->role, 'Admin') }}</div>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-danger px-3">Logout</button>
                        </form>
                    </div>
                </header>

                <main class="app-content">
                    @if (session('status'))
                        <div class="alert alert-info shadow-sm border-0" role="status">{{ session('status') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger shadow-sm border-0" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
    </body>
</html>
