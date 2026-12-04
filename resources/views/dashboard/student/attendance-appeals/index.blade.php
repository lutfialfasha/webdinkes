
@extends('layouts.student')

@section('title', 'Sanggah Absensi')

@section('content')
<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">Layanan Mahasiswa</p>
    <h1 class="h3 fw-bold mb-1">Sanggah Absensi</h1>
    <p class="text-secondary mb-0">
        Riwayat pengajuan sanggah ketika Anda hadir tetapi sistem mencatat tidak hadir.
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
                <h2 class="h5 fw-bold mb-1">Riwayat Sanggah Saya</h2>
                <p class="text-secondary small mb-0">
                    Lihat perkembangan pemeriksaan pengajuan Anda.
                </p>
            </div>

            <a href="{{ route('dashboard.student.attendance-appeals.create') }}"
               class="btn btn-primary">
                + Buat Sanggah
            </a>
        </div>
    </div>

    <div class="card-body p-0">
        @if ($appeals->isEmpty())
            <div class="text-center py-5 px-3">
                <h3 class="h5">Belum Ada Pengajuan Sanggah</h3>
                <p class="text-secondary mb-3">
                    Anda belum pernah mengirim sanggah absensi.
                </p>
                <a href="{{ route('dashboard.student.attendance-appeals.create') }}"
                   class="btn btn-primary">
                    Buat Pengajuan Pertama
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Tanggal Absensi</th>
                            <th>Alasan</th>
                            <th>Bukti</th>
                            <th>Status</th>
                            <th>Pemeriksa</th>
                            <th class="text-end pe-3">Detail</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($appeals as $item)
                            <tr>
                                <td class="ps-3">
                                    {{ $item->attendance_date->format('d/m/Y') }}
                                </td>

                                <td>
                                    {{ \Illuminate\Support\Str::limit($item->reason, 65) }}
                                </td>

                                <td>
                                    {{ $item->attachments->count() }} foto
                                </td>

                                <td>
                                    <span class="badge {{ $statusClasses[$item->status] ?? 'text-bg-secondary' }}">
                                        {{ $statusLabels[$item->status] ?? $item->status }}
                                    </span>
                                </td>

                                <td>
                                    {{ $item->reviewer?->name ?? 'Belum ditentukan' }}
                                </td>

                                <td class="text-end pe-3">
                                    <a href="{{ route('dashboard.student.attendance-appeals.show', $item->id) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        Lihat
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($appeals->hasPages())
        <div class="card-footer bg-white">
            {{ $appeals->links('pagination::bootstrap-5') }}
        </div>
    @endif
</section>
@endsection
