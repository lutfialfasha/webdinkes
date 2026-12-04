@extends('layouts.student')

@section('title', 'Riwayat Laporan Harian')

@section('content')

<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">
        Aktivitas Magang
    </p>

    <h1 class="h3 fw-bold mb-1">
        Riwayat Laporan Harian
    </h1>

    <p class="text-secondary mb-0">
        Pantau laporan kegiatan, status pemeriksaan, dan riwayat revisi Anda.
    </p>
</div>

@if (session('status'))
    <div class="alert alert-success" role="status">
        {{ session('status') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $statusLabels = [
        'pending_review' => 'Menunggu Pemeriksaan',
        'revision_requested' => 'Perlu Revisi',
        'approved' => 'Disetujui',
    ];

    $statusClasses = [
        'pending_review' => 'text-bg-warning',
        'revision_requested' => 'text-bg-danger',
        'approved' => 'text-bg-success',
    ];
@endphp

<section class="card border-0 shadow-sm mb-4">

    <div class="card-header bg-white py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

            <div>
                <h2 class="h5 fw-bold mb-1">
                    Daftar Laporan Harian
                </h2>

                <p class="text-secondary small mb-0">
                    Satu laporan merangkum seluruh kegiatan dalam satu hari.
                </p>
            </div>

            <a href="{{ route('dashboard.student.daily-reports.create') }}"
               class="btn btn-primary">
                + Buat Laporan
            </a>

        </div>
    </div>

    <div class="card-body p-0">

        @if ($dailyReports->isEmpty())

            <div class="text-center py-5 px-3">

                <h3 class="h5">
                    Belum Ada Laporan Harian
                </h3>

                <p class="text-secondary mb-3">
                    Anda belum mengirim laporan kegiatan magang.
                </p>

                <a href="{{ route('dashboard.student.daily-reports.create') }}"
                   class="btn btn-primary">
                    Buat Laporan Pertama
                </a>

            </div>

        @else

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Tanggal</th>
                            <th>Unit Penempatan</th>
                            <th>Versi</th>
                            <th>Status</th>
                            <th>Pengiriman Terakhir</th>
                            <th class="pe-3">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($dailyReports as $dailyReport)

                            @php
                                $latestVersion = $dailyReport->versions->first();

                                $statusLabel = $statusLabels[$dailyReport->status]
                                    ?? ucfirst(str_replace('_', ' ', $dailyReport->status));

                                $statusClass = $statusClasses[$dailyReport->status]
                                    ?? 'text-bg-secondary';
                            @endphp

                            <tr>

                                <td class="ps-3">
                                    {{ $dailyReport->report_date->format('d/m/Y') }}
                                </td>

                                <td>
                                    {{ $dailyReport->internship->unit_name ?? 'Belum ditentukan' }}
                                </td>

                                <td>
                                    {{ $dailyReport->versions->count() }} versi
                                </td>

                                <td>
                                    <span class="badge {{ $statusClass }}">
                                        {{ $statusLabel }}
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
                                        'dashboard.student.daily-reports.show',
                                        $dailyReport->id
                                    ) }}"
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

    @if ($dailyReports->hasPages())
        <div class="card-footer bg-white">
            {{ $dailyReports->links('pagination::bootstrap-5') }}
        </div>
    @endif

</section>

@endsection