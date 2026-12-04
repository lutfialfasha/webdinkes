<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-banjarmasin.png') }}">

    <title>
        @yield('title', 'Dashboard Pengawas')
        · Sistem Informasi Magang Dinkes
    </title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <div class="app-shell">
        <aside class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="supervisorNavigation" aria-labelledby="supervisorNavigationLabel">
            <div class="d-flex align-items-center justify-content-between d-lg-none px-3 py-2 border-bottom">
                <span class="fw-semibold small text-body-secondary" id="supervisorNavigationLabel">Menu Pengawas Bidang</span>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#supervisorNavigation" aria-label="Tutup navigasi"></button>
            </div>

            <a class="app-sidebar-brand" href="{{ route('dashboard.supervisor') }}">
                <img src="{{ asset('images/logo-banjarmasin.png') }}" alt="Logo Pemerintah Kota Banjarmasin" class="app-brand-logo">
                <span>
                    <span class="d-block fw-bold text-dark lh-sm">Magang &amp; Absensi</span>
                    <span class="d-block small text-body-secondary lh-sm">Dinkes Banjarmasin</span>
                </span>
            </a>

            <nav class="py-2 flex-grow-1" aria-label="Navigasi Pengawas Bidang">
                <div class="app-nav-section">Utama</div>
                <a class="app-nav-link {{ request()->routeIs('dashboard.supervisor') || request()->routeIs('dashboard.supervisor.internships.*') ? 'active' : '' }}" href="{{ route('dashboard.supervisor') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                    <span>Dashboard</span>
                </a>

                <div class="app-nav-section">Pembimbingan</div>
                <a class="app-nav-link {{ request()->routeIs('dashboard.supervisor.attendance-requests.*') ? 'active' : '' }}" href="{{ route('dashboard.supervisor.attendance-requests.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Verifikasi Pengajuan Absensi</span>
                </a>
                <a class="app-nav-link {{ request()->routeIs('dashboard.supervisor.daily-reports.*') ? 'active' : '' }}" href="{{ route('dashboard.supervisor.daily-reports.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span>Pemeriksaan Laporan Harian</span>
                </a>
                <a class="app-nav-link {{ request()->routeIs('dashboard.supervisor.evaluations.*') ? 'active' : '' }}" href="{{ route('dashboard.supervisor.evaluations.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    <span>Penilaian Mahasiswa</span>
                </a>
            </nav>

            <div class="p-3 border-top small text-body-secondary">
                <div>Zona waktu: <strong>WITA</strong></div>
            </div>
        </aside>

        <div class="app-main-wrap">
            <header class="app-topbar d-flex align-items-center justify-content-between px-3 px-lg-4 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#supervisorNavigation" aria-controls="supervisorNavigation" aria-label="Buka navigasi">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <span class="badge text-bg-light border text-primary fw-semibold d-none d-sm-inline-block">
                        Pengawas Bidang
                    </span>
                </div>

                <div class="d-flex align-items-center gap-3 ms-auto">
                    <div class="d-flex align-items-center gap-2">
                        <span class="app-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <div class="small lh-sm d-none d-sm-block">
                            <div class="fw-semibold text-dark">{{ auth()->user()->name }}</div>
                            <div class="text-body-secondary" style="font-size: 0.75rem;">Pengawas Bidang</div>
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
                    <div class="alert alert-info shadow-sm border-0" role="status">
                        {{ session('status') }}
                    </div>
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
