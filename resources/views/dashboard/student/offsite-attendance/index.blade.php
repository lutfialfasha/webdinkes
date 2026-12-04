@extends('layouts.student')

@section('title', 'Absensi Tugas Luar')

@section('content')
@php
    $statusInfo = [
        'in_progress' => ['label' => 'Sedang Berlangsung', 'class' => 'text-bg-info'],
        'pending_review' => ['label' => 'Menunggu Verifikasi', 'class' => 'text-bg-warning'],
        'approved' => ['label' => 'Disetujui', 'class' => 'text-bg-success'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'text-bg-danger'],
    ];
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <p class="text-primary fw-semibold mb-1">Aktivitas Magang</p>
        <h1 class="h3 fw-bold mb-1">Absensi Tugas Luar</h1>
        <p class="text-secondary mb-0">
            Kelola Check-In, Check-Out, dan bukti dokumentasi kegiatan di luar kantor.
        </p>
    </div>

    <a href="{{ route('dashboard.student.offsite-attendance.create') }}"
       class="btn btn-primary">
        + Buat Aktivitas
    </a>
</div>

@if (session('status'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('status') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger">
        <strong>Terjadi kesalahan:</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<section class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Riwayat Aktivitas Tugas Luar</h2>
    </div>

    @if ($offsiteAttendances->isEmpty())
        <div class="card-body text-center py-5">
            <h3 class="h6 fw-semibold">Belum ada aktivitas tugas luar</h3>
            <p class="text-secondary mb-3">
                Aktivitas tugas luar yang Anda buat akan ditampilkan di sini.
            </p>
            <a href="{{ route('dashboard.student.offsite-attendance.create') }}"
               class="btn btn-primary">
                Buat Aktivitas Pertama
            </a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Nama Kegiatan</th>
                        <th>Lokasi</th>
                        <th>Check-In</th>
                        <th>Check-Out</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($offsiteAttendances as $attendance)
                        @php
                            $status = $statusInfo[$attendance->status] ?? [
                                'label' => ucfirst(str_replace('_', ' ', $attendance->status)),
                                'class' => 'text-bg-secondary',
                            ];
                        @endphp

                        <tr>
                            <td class="text-nowrap">
                                {{ $attendance->activity_date->format('d/m/Y') }}
                            </td>
                            <td>
                                <span class="fw-semibold">{{ $attendance->activity_name }}</span>
                            </td>
                            <td>{{ $attendance->activity_location }}</td>
                            <td class="text-nowrap">
                                {{ $attendance->check_in_at?->format('H:i') ?? '—' }}
                            </td>
                            <td class="text-nowrap">
                                {{ $attendance->check_out_at?->format('H:i') ?? '—' }}
                            </td>
                            <td>
                                <span class="badge {{ $status['class'] }}">
                                    {{ $status['label'] }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('dashboard.student.offsite-attendance.show', $attendance->id) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="card-body border-top">
            {{ $offsiteAttendances->links() }}
        </div>
    @endif
</section>
@endsection