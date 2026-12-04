@extends('layouts.student')

@section('title', 'Dashboard Mahasiswa')

@section('content')

<div class="mb-4">
    <span class="badge bg-primary-subtle text-primary mb-2">
        Dashboard Mahasiswa
    </span>

    <h1 class="h3 fw-bold mb-1">
        Selamat datang, {{ $student->name }}
    </h1>

    <p class="text-secondary mb-0">
        Kelola kehadiran dan aktivitas magang Anda melalui dashboard ini.
    </p>
</div>

@if (session('status'))
    <div class="alert alert-success" role="status">
        {{ session('status') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Proses belum berhasil.</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Identitas dan absensi hari ini --}}
<div class="row g-4 mb-4">

    {{-- Identitas mahasiswa --}}
    <div class="col-12 col-xl-4">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-body p-4 d-flex flex-column">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="icon-pill bg-primary-subtle text-primary" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </span>
                    <h2 class="h5 fw-bold mb-0">
                        Identitas Mahasiswa
                    </h2>
                </div>

                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-secondary">Nama</dt>
                    <dd class="col-sm-8 fw-semibold">
                        {{ $student->name }}
                    </dd>

                    <dt class="col-sm-4 text-secondary">Email</dt>
                    <dd class="col-sm-8 mb-0 text-break">
                        {{ $student->email }}
                    </dd>
                </dl>
            </div>
        </section>
    </div>

    {{-- Absensi kantor --}}
    <div class="col-12 col-xl-8">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">

                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div class="d-flex align-items-start gap-3">
                        <span class="icon-pill bg-primary-subtle text-primary" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        </span>
                        <div>
                            <h2 class="h5 fw-bold mb-1">
                                Absensi Kantor
                            </h2>

                            <p class="text-secondary small mb-3">
                                {{ \Carbon\CarbonImmutable::parse($today)
                                    ->locale('id')
                                    ->translatedFormat('l, d F Y') }} · WITA
                            </p>
                        </div>
                    </div>

                    @if ($activeInternshipCount === 1)
                        <span class="badge text-bg-success">
                            Periode Aktif
                        </span>
                    @endif
                </div>

                @if ($activeInternshipCount > 1)

                    <div class="alert alert-warning mb-0">
                        Ada lebih dari satu periode magang yang aktif.
                        Tombol absensi dinonaktifkan.
                        Silakan hubungi Admin untuk memeriksa data periode.
                    </div>

                @elseif ($activeInternshipCount === 0)

                    <div class="alert alert-info mb-0">
                        Anda tidak memiliki periode magang yang sedang berlangsung.
                        Absensi akan tersedia selama periode aktif.
                    </div>

                @else

                    <div class="row g-2 rounded-3 bg-body-tertiary p-3 mb-3">
                        <div class="col-12 col-sm-6">
                            <div class="small text-secondary">Unit Penempatan</div>
                            <div class="fw-semibold">{{ $activeInternship->unit_name ?? 'Belum ditentukan' }}</div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="small text-secondary">Pembimbing Utama</div>
                            <div class="fw-semibold">{{ $activeInternship->primarySupervisor?->name ?? 'Belum ditentukan' }}</div>
                        </div>
                    </div>

                    @if ($todayRecord?->check_in_at)

                        <div class="d-flex flex-wrap gap-2 mb-3">

                            <span class="badge text-bg-success">
                                Check-In
                                {{ $todayRecord->check_in_at
                                    ->timezone(config('app.timezone'))
                                    ->format('H:i') }} WITA
                            </span>

                            @if ($todayRecord->check_out_at)

                                <span class="badge text-bg-primary">
                                    Check-Out
                                    {{ $todayRecord->check_out_at
                                        ->timezone(config('app.timezone'))
                                        ->format('H:i') }} WITA
                                </span>

                            @else

                                <span class="badge text-bg-warning">
                                    Menunggu Check-Out
                                </span>

                            @endif

                        </div>

                    @else

                        <p class="text-secondary small mb-3">
                            Belum ada Check-In hari ini.
                        </p>

                    @endif

                    {{-- Form Check-In --}}
                    @if (! $todayRecord?->check_in_at)

                        <form class="gps-attendance-form"
                              method="POST"
                              action="{{ route('dashboard.student.check-in') }}"
                              data-action="check-in">

                            @csrf

                            <input type="hidden" name="latitude">
                            <input type="hidden" name="longitude">
                            <input type="hidden" name="accuracy">

                            <button type="submit" class="btn btn-primary">
                                Ambil Lokasi &amp; Check-In
                            </button>

                            <p class="gps-message small text-secondary mt-2 mb-0"
                               aria-live="polite">
                                Lokasi perangkat diperlukan.
                                Izinkan akses lokasi saat diminta browser.
                            </p>

                        </form>

                    {{-- Form Check-Out --}}
                    @elseif (! $todayRecord->check_out_at)

                        <form class="gps-attendance-form"
                              method="POST"
                              action="{{ route('dashboard.student.check-out') }}"
                              data-action="check-out">

                            @csrf

                            <input type="hidden" name="latitude">
                            <input type="hidden" name="longitude">
                            <input type="hidden" name="accuracy">

                            <button type="submit" class="btn btn-outline-primary">
                                Ambil Lokasi &amp; Check-Out
                            </button>

                            <p class="gps-message small text-secondary mt-2 mb-0"
                               aria-live="polite">
                                Check-Out akan mengambil lokasi GPS baru
                                dan meminta konfirmasi.
                            </p>

                        </form>

                    @else

                        <div class="alert alert-success mb-0">
                            Absensi kantor hari ini telah selesai.
                        </div>

                    @endif

                @endif

            </div>
        </section>
    </div>

</div>

{{-- Menu layanan mahasiswa --}}
<div class="mb-3">
    <h2 class="h5 fw-bold mb-1">
        Layanan Mahasiswa
    </h2>

    <p class="text-secondary small mb-0">
        Pilih layanan sesuai kebutuhan kegiatan magang Anda.
    </p>
</div>

<div class="row g-3 mb-4">

    {{-- Absensi tugas luar --}}
    <div class="col-12 col-md-6 col-xl-4">
        <section class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-4 d-flex flex-column">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="icon-pill bg-primary-subtle text-primary" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                    </span>
                    <h3 class="h6 fw-bold mb-0">
                        Absensi Tugas Luar
                    </h3>
                </div>

                <p class="text-secondary small mb-3">
                    Pencatatan Check-In, Check-Out, dan dokumentasi
                    ketika Anda menjalankan kegiatan resmi di luar kantor.
                </p>

                <div class="d-flex flex-wrap gap-2 mt-auto">
                    <a href="{{ route('dashboard.student.offsite-attendance.create') }}"
                       class="btn btn-primary btn-sm">
                        Buat Tugas Luar
                    </a>

                    <a href="{{ route('dashboard.student.offsite-attendance.index') }}"
                       class="btn btn-outline-primary btn-sm">
                        Riwayat Tugas Luar
                    </a>
                </div>
            </div>
        </section>
    </div>

    {{-- Sanggah absensi --}}
    <div class="col-12 col-md-6 col-xl-4">
        <section class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-4 d-flex flex-column">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="icon-pill bg-warning-subtle text-warning-emphasis" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    </span>
                    <h3 class="h6 fw-bold mb-0">
                        Sanggah Absensi
                    </h3>
                </div>

                <p class="text-secondary small mb-3">
                    Ajukan sanggah disertai foto bukti jika Anda hadir tetapi
                    sistem mencatat tidak hadir, untuk diperiksa Admin/Pembimbing Utama.
                </p>

                <div class="d-flex flex-wrap gap-2 mt-auto">
                    <a href="{{ route('dashboard.student.attendance-appeals.create') }}"
                       class="btn btn-primary btn-sm">
                        Ajukan Sanggah
                    </a>

                    <a href="{{ route('dashboard.student.attendance-appeals.index') }}"
                       class="btn btn-outline-primary btn-sm">
                        Riwayat Sanggah
                    </a>
                </div>
            </div>
        </section>
    </div>

    {{-- Pengajuan absensi --}}
    <div class="col-12 col-md-6 col-xl-4">
        <section class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-4 d-flex flex-column">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="icon-pill bg-info-subtle text-info-emphasis" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
                    </span>
                    <h3 class="h6 fw-bold mb-0">
                        Pengajuan Absensi
                    </h3>
                </div>

                <p class="text-secondary small mb-3">
                    Ajukan sanggah kesalahan absensi, izin, atau sakit
                    dan pantau hasil pemeriksaannya.
                </p>

                <div class="d-flex flex-wrap gap-2 mt-auto">
                    <a href="{{ route('dashboard.student.attendance-requests.create') }}"
                       class="btn btn-primary btn-sm">
                        Buat Pengajuan
                    </a>

                    <a href="{{ route('dashboard.student.attendance-requests.index') }}"
                       class="btn btn-outline-primary btn-sm">
                        Riwayat Pengajuan
                    </a>
                </div>
            </div>
        </section>
    </div>

    {{-- Laporan harian --}}
    <div class="col-12 col-md-6 col-xl-6">
        <section class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-4 d-flex flex-column">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="icon-pill bg-primary-subtle text-primary" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    </span>
                    <h3 class="h6 fw-bold mb-0">
                        Laporan Harian Magang
                    </h3>
                </div>

                <p class="text-secondary small mb-3">
                    Catat seluruh pekerjaan yang dilakukan dalam satu hari,
                    lampirkan dokumentasi, dan pantau hasil pemeriksaan.
                </p>

                <div class="d-flex flex-wrap gap-2 mt-auto">
                    <a href="{{ route('dashboard.student.daily-reports.create') }}"
                       class="btn btn-primary btn-sm">
                        Buat Laporan
                    </a>

                    <a href="{{ route('dashboard.student.daily-reports.index') }}"
                       class="btn btn-outline-primary btn-sm">
                        Riwayat Laporan
                    </a>
                </div>
            </div>
        </section>
    </div>

    {{-- Sertifikat magang --}}
    <div class="col-12 col-md-12 col-xl-6">
        <section class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-4 d-flex flex-column">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="icon-pill bg-success-subtle text-success" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>
                    </span>
                    <h3 class="h6 fw-bold mb-0">
                        Sertifikat Magang
                    </h3>
                </div>

                <p class="text-secondary small mb-3">
                    Lihat status dan unduh sertifikat magang PDF untuk periode yang telah selesai.
                </p>

                <div class="d-flex flex-wrap gap-2 mt-auto">
                    <a href="{{ route('dashboard.student.certificates.index') }}"
                       class="btn btn-primary btn-sm">
                        Lihat Sertifikat
                    </a>
                </div>
            </div>
        </section>
    </div>

</div>

{{-- Riwayat periode magang --}}
<section class="card border-0 shadow-sm mb-4">

    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">
            Riwayat Periode Magang
        </h2>
    </div>

    <div class="card-body p-0">

        @if ($internships->isEmpty())

            <div class="p-4 text-secondary">
                Belum ada periode magang yang terhubung ke akun Anda.
            </div>

        @else

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead>
                        <tr>
                            <th class="ps-3">Unit Penempatan</th>
                            <th>Tanggal Mulai</th>
                            <th>Tanggal Selesai</th>
                            <th>Status</th>
                            <th>Nilai Akhir</th>
                            <th>Sertifikat</th>
                            <th class="pe-3">Pembimbing Utama</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($internships as $internship)

                            @php
                                $status = config(
                                    'internships.statuses.'.$internship->currentStatus()
                                );
                            @endphp

                            <tr>

                                <td class="ps-3 fw-medium">
                                    {{ $internship->unit_name ?? 'Belum ditentukan' }}
                                </td>

                                <td>
                                    {{ $internship->start_date->format('d/m/Y') }}
                                </td>

                                <td>
                                    {{ $internship->end_date->format('d/m/Y') }}
                                </td>

                                <td>
                                    <span class="badge {{ $status['badge_class'] }}">
                                        {{ $status['label'] }}
                                    </span>
                                </td>

                                <td>
                                @if ($internship->evaluation?->final_score !== null)
                                    <span class="badge text-bg-success">
                                        {{ number_format((float) $internship->evaluation->final_score, 2, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-secondary">
                                        Belum tersedia
                                    </span>
                                @endif
                            </td>

                                <td>
                                    @if ($internship->currentStatus() === 'completed' && $internship->activeCertificate !== null)
                                        <a href="{{ route('dashboard.student.certificates.download', $internship->id) }}"
                                           class="btn btn-sm btn-success">
                                            Unduh PDF
                                        </a>
                                    @elseif ($internship->currentStatus() !== 'completed')
                                        <span class="text-secondary small">Belum selesai</span>
                                    @else
                                        <span class="text-secondary small">Belum diterbitkan</span>
                                    @endif
                                </td>

                                <td class="pe-3">
                                    {{ $internship->primarySupervisor?->name ?? 'Belum ditentukan' }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

    </div>

</section>

{{-- Riwayat absensi kantor --}}
<section class="card border-0 shadow-sm">

    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">
            Riwayat Absensi Kantor
        </h2>
    </div>

    <div class="card-body p-0">

        @if ($attendanceHistory->isEmpty())

            <div class="p-4 text-secondary">
                Belum ada riwayat absensi kantor.
            </div>

        @else

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead>
                        <tr>
                            <th class="ps-3">Tanggal</th>
                            <th>Unit</th>
                            <th>Check-In</th>
                            <th>Check-Out</th>
                            <th class="pe-3">Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($attendanceHistory as $record)

                            <tr>

                                <td class="ps-3 fw-medium">
                                    {{ $record->attendance_date->format('d/m/Y') }}
                                </td>

                                <td>
                                    {{ $record->internship->unit_name ?? 'Belum ditentukan' }}
                                </td>

                                <td>
                                    {{ $record->check_in_at
                                        ? $record->check_in_at->timezone(config('app.timezone'))->format('H:i').' WITA'
                                        : '—' }}
                                </td>

                                <td>
                                    {{ $record->check_out_at
                                        ? $record->check_out_at->timezone(config('app.timezone'))->format('H:i').' WITA'
                                        : '—' }}
                                </td>

                                <td class="pe-3">
                                    @if ($record->status === 'completed')
                                        <span class="badge text-bg-success">
                                            Selesai
                                        </span>
                                    @elseif ($record->status === 'appeal_approved')
                                        <span class="badge text-bg-info">
                                            Hadir (Sanggah Disetujui)
                                        </span>
                                    @else
                                        <span class="badge text-bg-warning">
                                            Check-In Tercatat
                                        </span>
                                    @endif
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

    </div>

</section>

{{-- GPS kantor: mekanisme yang sudah digunakan sebelumnya --}}
<script>
    document.querySelectorAll('.gps-attendance-form').forEach((form) => {
        const button = form.querySelector('button[type="submit"]');
        const message = form.querySelector('.gps-message');

        const maximumAccuracy = {{ (int) config('attendance.maximum_accuracy_meters') }};

        form.addEventListener('submit', (event) => {
            event.preventDefault();

            if (
                form.dataset.action === 'check-out'
                && !window.confirm('Apakah Anda yakin ingin mencatat Check-Out sekarang?')
            ) {
                return;
            }

            if (!navigator.geolocation) {
                message.textContent =
                    'GPS tidak tersedia pada browser ini. Absensi belum dicatat.';
                return;
            }

            form.querySelector('[name="latitude"]').value = '';
            form.querySelector('[name="longitude"]').value = '';
            form.querySelector('[name="accuracy"]').value = '';

            button.disabled = true;
            message.textContent =
                'Sedang mengambil lokasi GPS. Pastikan izin lokasi diaktifkan.';

            navigator.geolocation.getCurrentPosition(
                (position) => {

                    if (
                        position.coords.accuracy <= 0
                        || position.coords.accuracy > maximumAccuracy
                    ) {
                        message.textContent =
                            `Akurasi GPS ${Math.round(position.coords.accuracy)} meter. `
                            + `Batas maksimal ${maximumAccuracy} meter. `
                            + 'Tekan tombol untuk mencoba kembali.';

                        button.disabled = false;
                        return;
                    }

                    form.querySelector('[name="latitude"]').value =
                        position.coords.latitude;

                    form.querySelector('[name="longitude"]').value =
                        position.coords.longitude;

                    form.querySelector('[name="accuracy"]').value =
                        position.coords.accuracy;

                    message.textContent =
                        'Lokasi diperoleh. Absensi sedang dikirim untuk divalidasi server.';

                    HTMLFormElement.prototype.submit.call(form);
                },
                (error) => {

                    const messages = {
                        1: 'Izin lokasi ditolak. Izinkan akses lokasi pada pengaturan browser.',
                        2: 'GPS tidak tersedia. Periksa pengaturan lokasi perangkat.',
                        3: 'Waktu pengambilan lokasi habis. Pastikan GPS aktif.',
                    };

                    message.textContent =
                        `${messages[error.code] ?? 'Lokasi GPS gagal diperoleh.'} Absensi belum dicatat.`;

                    button.disabled = false;
                },
                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0,
                }
            );
        });
    });
</script>

@endsection
