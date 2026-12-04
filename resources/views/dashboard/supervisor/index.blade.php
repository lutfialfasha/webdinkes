@extends('layouts.supervisor')

@section('title', 'Dashboard Pengawas Bidang')

@section('content')

<div class="mb-4">
    <span class="badge bg-primary-subtle text-primary mb-2">
        Area Pengawas Bidang
    </span>

    <h1 class="h3 fw-bold mb-1">
        Dashboard Pengawas Bidang
    </h1>

    <p class="text-secondary mb-0">
        Selamat datang, {{ $supervisor->name }}.
        Berikut mahasiswa yang menjadi tanggung jawab Anda.
    </p>
</div>

<div class="row g-3 mb-4">

    <div class="col-12 col-sm-6 col-xl">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-start justify-content-between gap-2">
                <div>
                    <p class="text-secondary small fw-medium mb-1">Total Mahasiswa</p>
                    <h2 class="h3 fw-bold mb-0">{{ $totalStudents }}</h2>
                </div>
                <span class="icon-pill bg-primary-subtle text-primary" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-start justify-content-between gap-2">
                <div>
                    <p class="text-secondary small fw-medium mb-1">Total Periode</p>
                    <h2 class="h3 fw-bold mb-0">{{ $totalPeriods }}</h2>
                </div>
                <span class="icon-pill bg-secondary-subtle text-secondary-emphasis" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-start justify-content-between gap-2">
                <div>
                    <p class="text-secondary small fw-medium mb-1">Sedang Berlangsung</p>
                    <h2 class="h3 fw-bold text-success mb-0">
                        {{ $activePeriods }}
                    </h2>
                </div>
                <span class="icon-pill bg-success-subtle text-success" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-start justify-content-between gap-2">
                <div>
                    <p class="text-secondary small fw-medium mb-1">Akan Datang</p>
                    <h2 class="h3 fw-bold text-primary mb-0">
                        {{ $upcomingPeriods }}
                    </h2>
                </div>
                <span class="icon-pill bg-info-subtle text-info-emphasis" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                </span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-start justify-content-between gap-2">
                <div>
                    <p class="text-secondary small fw-medium mb-1">Telah Selesai</p>
                    <h2 class="h3 fw-bold text-secondary mb-0">
                        {{ $completedPeriods }}
                    </h2>
                </div>
                <span class="icon-pill bg-success-subtle text-success" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </span>
            </div>
        </div>
    </div>

</div>

<section class="card border-0 shadow-sm">

    <div class="card-header bg-white border-bottom py-3">
        <h2 class="h5 fw-bold mb-1">Mahasiswa Bimbingan</h2>
        <p class="text-secondary small mb-0">
            Daftar mahasiswa yang ditugaskan kepada Anda oleh Admin.
        </p>
    </div>

    <div class="card-body p-0">

        @if ($internships->isEmpty())

            <div class="text-center py-5 px-3">
                <h3 class="h5">Belum ada mahasiswa bimbingan</h3>
                <p class="text-secondary mb-0">
                    Mahasiswa yang ditugaskan kepada Anda akan muncul di sini.
                </p>
            </div>

        @else

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">

                    <thead>
                        <tr>
                            <th class="ps-3">Mahasiswa</th>
                            <th>Institusi</th>
                            <th>Unit Penempatan</th>
                            <th>Periode Magang</th>
                            <th>Status</th>
                            <th>Absensi</th>
                            <th>Laporan</th>
                            <th class="pe-3 text-end">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($internships as $internship)

                            @php
                                $startDate = $internship->start_date->toDateString();
                                $endDate = $internship->end_date->toDateString();

                                if ($startDate > $today) {
                                    $statusLabel = 'Akan Datang';
                                    $statusClass = 'text-bg-info';
                                } elseif ($endDate < $today) {
                                    $statusLabel = 'Selesai';
                                    $statusClass = 'text-bg-secondary';
                                } else {
                                    $statusLabel = 'Sedang Berlangsung';
                                    $statusClass = 'text-bg-success';
                                }
                            @endphp

                            <tr>
                                <td class="ps-3">
                                    <div class="fw-semibold">
                                        {{ $internship->student?->name ?? '—' }}
                                    </div>
                                    <small class="text-secondary">
                                        {{ $internship->student?->email ?? '—' }}
                                    </small>
                                </td>

                                <td>
                                    {{ $internship->application?->institution_name ?? '—' }}
                                </td>

                                <td>
                                    {{ $internship->unit_name ?? '—' }}
                                </td>

                                <td>
                                    {{ $internship->start_date->format('d/m/Y') }}
                                    <span class="text-secondary">s.d.</span>
                                    {{ $internship->end_date->format('d/m/Y') }}
                                </td>

                                <td>
                                    <span class="badge {{ $statusClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>

                                <td>
                                    <span class="badge text-bg-light border text-dark">
                                        {{ $internship->attendance_records_count }}
                                    </span>
                                </td>

                                <td>
                                    <span class="badge text-bg-light border text-dark">
                                        {{ $internship->daily_reports_count }}
                                    </span>
                                </td>

                                <td class="pe-3 text-end">
                                    <a href="{{ route('dashboard.supervisor.internships.show', $internship->id) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        Detail
                                    </a>
                                </td>
                            </tr>

                        @endforeach
                    </tbody>

                </table>
            </div>

        @endif

    </div>

    @if ($internships->hasPages())
        <div class="card-footer bg-white">
            {{ $internships->links('pagination::bootstrap-5') }}
        </div>
    @endif

</section>

@endsection
