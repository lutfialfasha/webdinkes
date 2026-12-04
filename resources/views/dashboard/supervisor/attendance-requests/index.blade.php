
@extends('layouts.supervisor')

@section('title', 'Verifikasi Pengajuan Absensi')

@section('content')

@php
    $typeLabels = [
        'correction' => 'Sanggah Absensi',
        'permission' => 'Izin',
        'sick' => 'Sakit',
    ];

    $statusLabels = [
        'pending' => 'Menunggu Pemeriksaan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];

    $statusClasses = [
        'pending' => 'text-bg-warning',
        'approved' => 'text-bg-success',
        'rejected' => 'text-bg-danger',
    ];
@endphp

<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">
        Area Pengawas Bidang
    </p>

    <h1 class="h3 fw-bold mb-1">
        Verifikasi Pengajuan Absensi
    </h1>

    <p class="text-secondary mb-0">
        Periksa pengajuan absensi dari mahasiswa yang ditugaskan kepada Anda.
    </p>
</div>

{{-- Ringkasan pengajuan --}}
<div class="row g-3 mb-4">

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-secondary mb-1">Total Pengajuan</p>
                <h2 class="h3 fw-bold mb-0">{{ $totalRequests }}</h2>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-secondary mb-1">Menunggu Pemeriksaan</p>
                <h2 class="h3 fw-bold text-warning mb-0">
                    {{ $pendingRequests }}
                </h2>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-secondary mb-1">Disetujui</p>
                <h2 class="h3 fw-bold text-success mb-0">
                    {{ $approvedRequests }}
                </h2>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-secondary mb-1">Ditolak</p>
                <h2 class="h3 fw-bold text-danger mb-0">
                    {{ $rejectedRequests }}
                </h2>
            </div>
        </div>
    </div>

</div>

{{-- Tabel pengajuan --}}
<section class="card border-0 shadow-sm">

    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-1">Daftar Pengajuan Mahasiswa</h2>
        <p class="text-secondary small mb-0">
            Hanya pengajuan mahasiswa yang berada di bawah penugasan Anda.
        </p>
    </div>

    <div class="card-body p-0">

        @if ($attendanceRequests->isEmpty())

            <div class="text-center py-5 px-3">
                <h3 class="h5">Belum Ada Pengajuan</h3>
                <p class="text-secondary mb-0">
                    Pengajuan mahasiswa bimbingan Anda akan muncul di sini.
                </p>
            </div>

        @else

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Mahasiswa</th>
                            <th>Jenis Pengajuan</th>
                            <th>Tanggal</th>
                            <th>Unit</th>
                            <th>Status</th>
                            <th class="pe-3">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($attendanceRequests as $item)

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
                                    {{ $typeLabels[$item->request_type] ?? $item->request_type }}
                                </td>

                                <td>
                                    {{ $item->start_date->format('d/m/Y') }}

                                    @if (! $item->start_date->isSameDay($item->end_date))
                                        <div class="small text-secondary">
                                            s.d. {{ $item->end_date->format('d/m/Y') }}
                                        </div>
                                    @endif
                                </td>

                                <td>
                                    {{ $item->internship?->unit_name ?? '—' }}
                                </td>

                                <td>
                                    <span class="badge {{ $statusClasses[$item->status] ?? 'text-bg-secondary' }}">
                                        {{ $statusLabels[$item->status] ?? $item->status }}
                                    </span>
                                </td>

                                <td class="pe-3">
                                    <a href="{{ route('dashboard.supervisor.attendance-requests.show', ['attendanceRequestId' => $item->id]) }}"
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

    @if ($attendanceRequests->hasPages())
        <div class="card-footer bg-white">
            {{ $attendanceRequests->links('pagination::bootstrap-5') }}
        </div>
    @endif

</section>

@endsection
