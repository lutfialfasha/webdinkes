@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <span class="badge bg-primary-subtle text-primary mb-2">Admin Kepegawaian</span>
            <h1 class="h3 fw-bold mb-1">Dashboard</h1>
            <p class="text-body-secondary mb-0">Ringkasan verifikasi pendaftaran magang dan pintasan operasional harian.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="{{ route('dashboard.admin.internships.index') }}">Kelola Magang</a>
            <a class="btn btn-primary" href="{{ route('dashboard.admin.applications.index') }}">Lihat pendaftaran</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="card stat-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-start justify-content-between gap-3">
                    <div>
                        <p class="text-body-secondary small fw-medium mb-1">Total pendaftaran</p>
                        <p class="display-6 fw-bold mb-0">{{ number_format($summary['total']) }}</p>
                    </div>
                    <span class="icon-pill bg-primary-subtle text-primary" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    </span>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="card stat-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-start justify-content-between gap-3">
                    <div>
                        <p class="text-body-secondary small fw-medium mb-1">Menunggu verifikasi</p>
                        <p class="display-6 fw-bold text-warning-emphasis mb-0">{{ number_format($summary['pending']) }}</p>
                    </div>
                    <span class="icon-pill bg-warning-subtle text-warning-emphasis" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </span>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="card stat-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-start justify-content-between gap-3">
                    <div>
                        <p class="text-body-secondary small fw-medium mb-1">Diterima</p>
                        <p class="display-6 fw-bold text-success mb-0">{{ number_format($summary['accepted']) }}</p>
                    </div>
                    <span class="icon-pill bg-success-subtle text-success" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </span>
                </div>
            </section>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="card stat-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-start justify-content-between gap-3">
                    <div>
                        <p class="text-body-secondary small fw-medium mb-1">Ditolak</p>
                        <p class="display-6 fw-bold text-danger mb-0">{{ number_format($summary['rejected']) }}</p>
                    </div>
                    <span class="icon-pill bg-danger-subtle text-danger" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    </span>
                </div>
            </section>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <a href="{{ route('dashboard.admin.offsite-attendance.index') }}" class="card stat-card border-0 shadow-sm text-decoration-none text-body h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="icon-pill bg-primary-subtle text-primary" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    </span>
                    <div>
                        <div class="fw-semibold">Verifikasi Tugas Luar</div>
                        <div class="small text-body-secondary">Periksa foto &amp; check-out kegiatan luar kantor</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-12 col-md-4">
            <a href="{{ route('dashboard.admin.attendance-appeals.index') }}" class="card stat-card border-0 shadow-sm text-decoration-none text-body h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="icon-pill bg-warning-subtle text-warning-emphasis" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    </span>
                    <div>
                        <div class="fw-semibold">Sanggah Absensi</div>
                        <div class="small text-body-secondary">Tinjau banding kehadiran mahasiswa</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-12 col-md-4">
            <a href="{{ route('dashboard.admin.certificates.index') }}" class="card stat-card border-0 shadow-sm text-decoration-none text-body h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="icon-pill bg-success-subtle text-success" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>
                    </span>
                    <div>
                        <div class="fw-semibold">Sertifikat Magang</div>
                        <div class="small text-body-secondary">Terbitkan &amp; unduh sertifikat PDF peserta</div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 py-3">
            <div>
                <h2 class="h5 fw-bold mb-0">Pendaftaran terbaru</h2>
            </div>
            <a href="{{ route('dashboard.admin.applications.index') }}" class="link-primary fw-medium text-decoration-none">Buka daftar pendaftaran &rarr;</a>
        </div>
        @if ($latestApplications->isEmpty())
            <div class="card-body py-5 text-center">
                <p class="h5 mb-1">Belum ada pendaftaran magang.</p>
                <p class="text-body-secondary mb-0">Pendaftaran terbaru akan muncul di sini setelah tersimpan.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle text-nowrap mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="ps-3">ID</th>
                            <th scope="col">Nama calon peserta</th>
                            <th scope="col">Tanggal pengajuan</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="pe-3 text-end"><span class="visually-hidden">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($latestApplications as $application)
                            @php
                                $statusBadge = match ($application->status) {
                                    'accepted' => 'text-bg-success',
                                    'rejected' => 'text-bg-danger',
                                    default => 'text-bg-warning',
                                };
                            @endphp
                            <tr>
                                <td class="ps-3 text-body-secondary fw-medium">#{{ $application->id }}</td>
                                <td class="fw-semibold">{{ $application->applicant_name }}</td>
                                <td>{{ $application->submitted_at?->format('d M Y H:i') ?? '—' }}</td>
                                <td>
                                    <span class="badge {{ $statusBadge }}">
                                        {{ config('intern-applications.labels.'.$application->status, 'Status tidak dikenal') }}
                                    </span>
                                </td>
                                <td class="pe-3 text-end">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('dashboard.admin.applications.show', $application) }}">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
