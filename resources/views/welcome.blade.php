<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Sistem informasi untuk mendukung pengelolaan magang dan absensi digital di Dinas Kesehatan Kota Banjarmasin.">
        <link rel="icon" type="image/png" href="{{ asset('images/logo-banjarmasin.png') }}">
        <title>Sistem Informasi Pengelolaan Magang dan Absensi Digital · Dinas Kesehatan Kota Banjarmasin</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <header>
            <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top" aria-label="Navigasi utama">
                <div class="container py-1">
                    <div class="d-flex align-items-center justify-content-between flex-nowrap flex-grow-1">
                        <a class="navbar-brand d-flex align-items-center gap-2 text-wrap flex-shrink-1 me-2" href="{{ url('/') }}">
                            <img src="{{ asset('images/logo-banjarmasin.png') }}" alt="Logo Pemerintah Kota Banjarmasin" class="app-brand-logo">
                            <span>
                                <span class="d-block fw-bold lh-sm" style="font-size: 0.98rem;">Magang &amp; Absensi Digital</span>
                                <span class="d-block small text-body-secondary lh-sm">Dinas Kesehatan Kota Banjarmasin</span>
                            </span>
                        </a>
                        <button class="navbar-toggler flex-shrink-0 d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavigation" aria-controls="publicNavigation" aria-expanded="false" aria-label="Buka navigasi">
                            <span class="navbar-toggler-icon"></span>
                        </button>
                    </div>
                    <div class="collapse navbar-collapse" id="publicNavigation">
                        <ul class="navbar-nav me-auto py-2 py-lg-0">
                            <li class="nav-item">
                                <a class="nav-link fw-medium" href="{{ route('applications.create') }}">Pendaftaran Magang</a>
                            </li>
                        </ul>
                        <div class="py-2 py-lg-0 d-flex gap-2">
                            <a class="btn btn-outline-primary px-3 py-2" href="{{ route('applications.create') }}">Daftar Magang</a>
                            <a class="btn btn-primary px-4 py-2" href="{{ route('login') }}">Login Pengguna Internal</a>
                        </div>
                    </div>
                </div>
            </nav>
        </header>

        <main>
            <section class="hero-gradient text-white">
                <div class="container py-5">
                    <div class="row align-items-center g-4 g-lg-5 py-lg-3">
                        <div class="col-12 col-lg-8">
                            <span class="badge bg-white bg-opacity-25 text-white mb-3">Dinas Kesehatan Kota Banjarmasin</span>
                            <h1 class="display-5 fw-bold mb-3">Sistem Informasi Pengelolaan Magang dan Absensi Digital</h1>
                            <p class="lead text-white-50 mb-4">
                                Sistem berbasis web untuk mendukung pengelolaan kegiatan magang, pencatatan kehadiran, pelaporan harian, hingga penerbitan sertifikat digital secara teratur.
                            </p>
                            <div class="d-grid d-sm-flex gap-2">
                                <a class="btn btn-light btn-lg px-4 fw-semibold text-primary" href="{{ route('login') }}">Login Pengguna Internal</a>
                                <a class="btn btn-outline-light btn-lg px-4" href="{{ route('applications.create') }}">Ajukan Pendaftaran Magang</a>
                            </div>
                        </div>
                        <div class="col-12 col-lg-4">
                            <div class="rounded-4 bg-white bg-opacity-10 border border-white border-opacity-25 p-4 p-md-5 text-center">
                                <img src="{{ asset('images/logo-banjarmasin.png') }}"
                                     alt="Lambang Kota Banjarmasin"
                                     class="mx-auto mb-3 d-block"
                                     style="height: 92px; width: auto; filter: drop-shadow(0 6px 14px rgba(0, 0, 0, 0.28));">
                                <p class="small text-white-50 text-uppercase fw-semibold mb-2">Satu sistem untuk</p>
                                <p class="h4 fw-bold mb-0">Pengelolaan magang dan aktivitas peserta</p>
                                <hr class="border-white border-opacity-25 my-4">
                                <p class="mb-0 text-white-50">Mendukung proses administrasi dari pengajuan hingga sertifikat selesai magang.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="container py-5" aria-labelledby="servicesHeading">
                <div class="row justify-content-center text-center mb-4 mb-lg-5">
                    <div class="col-12 col-lg-8">
                        <span class="badge bg-primary-subtle text-primary mb-2">Ruang lingkup sistem</span>
                        <h2 class="h2 fw-bold mb-3" id="servicesHeading">Dukungan untuk setiap tahap kegiatan magang</h2>
                        <p class="text-body-secondary mb-0">Sistem dirancang untuk membantu proses administrasi magang dari pendaftaran hingga pelaporan kegiatan.</p>
                    </div>
                </div>

                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 g-lg-4">
                    <div class="col">
                        <article class="card stat-card h-100 border-0 shadow-sm">
                            <div class="card-body p-4">
                                <span class="icon-pill bg-primary-subtle text-primary mb-3" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                </span>
                                <p class="small fw-semibold text-primary text-uppercase mb-1">01 · Pengajuan</p>
                                <h3 class="h5 fw-bold">Pendaftaran magang</h3>
                                <p class="text-body-secondary small mb-0">Mendukung pengajuan permohonan magang secara daring melalui portal publik.</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card stat-card h-100 border-0 shadow-sm">
                            <div class="card-body p-4">
                                <span class="icon-pill bg-success-subtle text-success mb-3" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                </span>
                                <p class="small fw-semibold text-primary text-uppercase mb-1">02 · Administrasi</p>
                                <h3 class="h5 fw-bold">Verifikasi pendaftaran</h3>
                                <p class="text-body-secondary small mb-0">Mendukung peninjauan permohonan oleh Admin Kepegawaian dan penempatan bidang.</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card stat-card h-100 border-0 shadow-sm">
                            <div class="card-body p-4">
                                <span class="icon-pill bg-info-subtle text-info-emphasis mb-3" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                </span>
                                <p class="small fw-semibold text-primary text-uppercase mb-1">03 · Kehadiran</p>
                                <h3 class="h5 fw-bold">Absensi digital</h3>
                                <p class="text-body-secondary small mb-0">Mendukung pencatatan kehadiran kantor berbasis GPS maupun tugas luar dengan dokumentasi.</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card stat-card h-100 border-0 shadow-sm">
                            <div class="card-body p-4">
                                <span class="icon-pill bg-warning-subtle text-warning-emphasis mb-3" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                                </span>
                                <p class="small fw-semibold text-primary text-uppercase mb-1">04 · Kegiatan</p>
                                <h3 class="h5 fw-bold">Pelaporan kegiatan</h3>
                                <p class="text-body-secondary small mb-0">Mendukung pencatatan kegiatan harian, penilaian pembimbing, dan sertifikat akhir.</p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="container pb-5" aria-label="Login pengguna internal">
                <div class="rounded-4 bg-white border shadow-sm p-4 p-md-5 text-center">
                    <h2 class="h4 fw-bold mb-2">Pengguna internal</h2>
                    <p class="text-body-secondary mb-4">Masuk menggunakan akun internal yang telah diaktifkan.</p>
                    <a class="btn btn-primary btn-lg px-4" href="{{ route('login') }}">Login Pengguna Internal</a>
                </div>
            </section>
        </main>

        <footer class="bg-white border-top">
            <div class="container py-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                <p class="fw-semibold mb-0">Sistem Informasi Pengelolaan Magang dan Absensi Digital</p>
                <p class="text-body-secondary small mb-0">Dinas Kesehatan Kota Banjarmasin</p>
            </div>
        </footer>
    </body>
</html>
