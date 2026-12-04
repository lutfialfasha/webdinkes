@extends('layouts.student')

@section('title', 'Riwayat Pengajuan Absensi')

@section('content')

<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">
        Layanan Mahasiswa
    </p>

    <h1 class="h3 fw-bold mb-1">
        Riwayat Pengajuan Absensi
    </h1>

    <p class="text-secondary mb-0">
        Pantau status sanggah absensi, izin, dan pengajuan sakit Anda.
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

<section class="card border-0 shadow-sm">

    <div class="card-header bg-white py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

            <div>
                <h2 class="h5 fw-bold mb-1">
                    Daftar Pengajuan Saya
                </h2>

                <p class="text-secondary small mb-0">
                    Seluruh pengajuan absensi yang pernah Anda kirim.
                </p>
            </div>

            <a href="{{ route('dashboard.student.attendance-requests.create') }}"
               class="btn btn-primary">
                + Buat Pengajuan
            </a>

        </div>
    </div>

    <div class="card-body p-0">

        @if ($attendanceRequests->isEmpty())

            <div class="text-center py-5 px-3">

                <h3 class="h5">
                    Belum Ada Pengajuan
                </h3>

                <p class="text-secondary mb-3">
                    Anda belum pernah mengirim pengajuan absensi.
                </p>

                <a href="{{ route('dashboard.student.attendance-requests.create') }}"
                   class="btn btn-primary">
                    Buat Pengajuan Pertama
                </a>

            </div>

        @else

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Jenis Pengajuan</th>
                            <th>Tanggal</th>
                            <th>Alasan</th>
                            <th>Status</th>
                            <th>Pengawas Bidang</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($attendanceRequests as $item)

                            <tr>
                                <td class="ps-3">
                                    <strong>
                                        {{ $typeLabels[$item->request_type] ?? $item->request_type }}
                                    </strong>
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
                                    {{ \Illuminate\Support\Str::limit($item->reason, 70) }}
                                </td>

                                <td>
                                    <span class="badge {{ $statusClasses[$item->status] ?? 'text-bg-secondary' }}">
                                        {{ $statusLabels[$item->status] ?? $item->status }}
                                    </span>
                                </td>

                                <td>
                                    {{ $item->reviewer?->name ?? 'Belum diperiksa' }}
                                </td>
                            </tr>

                            @if ($item->reviewer_note)
                                <tr>
                                    <td colspan="5" class="bg-body-tertiary ps-3">
                                        <small>
                                            <strong>Catatan pemeriksa:</strong>
                                            {{ $item->reviewer_note }}
                                        </small>
                                    </td>
                                </tr>
                            @endif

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