@extends('layouts.supervisor')

@section('title', 'Pemeriksaan Laporan Harian')

@section('content')

@php
    $statusLabels = [
        'pending_review' => 'Menunggu Pemeriksaan',
        'approved' => 'Disetujui',
        'revision_requested' => 'Perlu Revisi',
    ];

    $statusClasses = [
        'pending_review' => 'text-bg-warning',
        'approved' => 'text-bg-success',
        'revision_requested' => 'text-bg-danger',
    ];
@endphp

<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">
        Area Pengawas Bidang
    </p>

    <h1 class="h3 fw-bold mb-1">
        Pemeriksaan Laporan Harian
    </h1>

    <p class="text-secondary mb-0">
        Periksa laporan kegiatan mahasiswa yang ditugaskan kepada Anda.
    </p>
</div>

{{-- Ringkasan laporan --}}
<div class="row g-3 mb-4">

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-secondary mb-1">Total Laporan</p>
                <h2 class="h3 fw-bold mb-0">{{ $totalReports }}</h2>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-secondary mb-1">Menunggu Pemeriksaan</p>
                <h2 class="h3 fw-bold text-warning mb-0">
                    {{ $pendingReports }}
                </h2>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-secondary mb-1">Disetujui</p>
                <h2 class="h3 fw-bold text-success mb-0">
                    {{ $approvedReports }}
                </h2>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-secondary mb-1">Perlu Revisi</p>
                <h2 class="h3 fw-bold text-danger mb-0">
                    {{ $revisionReports }}
                </h2>
            </div>
        </div>
    </div>

</div>

{{-- Daftar laporan --}}
<section class="card border-0 shadow-sm">

    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-1">Daftar Laporan Mahasiswa</h2>

        <p class="text-secondary small mb-0">
            Data hanya menampilkan mahasiswa yang berada di bawah penugasan Anda.
        </p>
    </div>

    <div class="card-body p-0">

        @if ($dailyReports->isEmpty())

            <div class="text-center py-5 px-3">
                <h3 class="h5">Belum Ada Laporan</h3>

                <p class="text-secondary mb-0">
                    Laporan harian mahasiswa bimbingan Anda akan muncul di sini.
                </p>
            </div>

        @else

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Mahasiswa</th>
                            <th>Tanggal Laporan</th>
                            <th>Unit</th>
                            <th>Versi</th>
                            <th>Status</th>
                            <th>Pengiriman Terakhir</th>
                            <th class="pe-3">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($dailyReports as $item)
                            @php
                                $latestVersion = $item->versions->first();

                                $status = $statusLabels[$item->status]
                                    ?? $item->status;

                                $statusClass = $statusClasses[$item->status]
                                    ?? 'text-bg-secondary';
                            @endphp

                            <tr>
                                <td class="ps-3">
                                    <div class="fw-semibold">
                                        {{ $item->internship?->student?->name ?? '—' }}
                                    </div>

                                    <small class="text-secondary">
                                        {{ $item->internship?->student?->email ?? '—' }}
                                    </small>
                                </td>

                                <td>
                                    {{ $item->report_date->format('d/m/Y') }}
                                </td>

                                <td>
                                    {{ $item->internship?->unit_name ?? '—' }}
                                </td>

                                <td>
                                    {{ $item->versions->count() }} versi
                                </td>

                                <td>
                                    <span class="badge {{ $statusClass }}">
                                        {{ $status }}
                                    </span>
                                </td>

                                <td>
                                    @if ($latestVersion?->submitted_at)
                                        {{ $latestVersion->submitted_at
                                            ->timezone(config('app.timezone'))
                                            ->format('d/m/Y H:i') }} WITA
                                    @else
                                        —
                                    @endif
                                </td>

                                <td class="pe-3">
                                    <a href="{{ route(
                                        'dashboard.supervisor.daily-reports.show',
                                        ['dailyReportId' => $item->id]
                                    ) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        Periksa
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                </table>
            </div>

        @endif

    </div>

    @if ($dailyReports->hasPages())
        <div class="card-footer bg-white">
            {{ $dailyReports->links('pagination::bootstrap-5') }}
        </div>
    @endif

</section>

@endsection