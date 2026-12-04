@extends('layouts.admin')

@section('title', 'Verifikasi Absensi Tugas Luar')

@section('content')
@php
    $statusInfo = [
        'in_progress' => ['label' => 'Belum Dikirim', 'class' => 'text-bg-info'],
        'pending_review' => ['label' => 'Menunggu Verifikasi', 'class' => 'text-bg-warning'],
        'approved' => ['label' => 'Disetujui', 'class' => 'text-bg-success'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'text-bg-danger'],
    ];
@endphp

<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">Pemeriksaan Kehadiran</p>
    <h1 class="h3 fw-bold mb-1">Verifikasi Absensi Tugas Luar</h1>
    <p class="text-secondary mb-0">
        Periksa aktivitas dan bukti dokumentasi mahasiswa yang berada di bawah bimbingan Anda.
    </p>
</div>

@if (session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif

<section class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Daftar Absensi Tugas Luar</h2>
    </div>

    @if ($offsiteAttendances->isEmpty())
        <div class="card-body text-center py-5">
            <h3 class="h6 fw-semibold">Belum ada aktivitas tugas luar</h3>
            <p class="text-secondary mb-0">
                Pengajuan mahasiswa akan muncul di halaman ini.
            </p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Mahasiswa</th>
                        <th>Nama Kegiatan</th>
                        <th>Lokasi</th>
                        <th>Bukti</th>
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
                                <span class="fw-semibold">
                                    {{ $attendance->internship->student?->name ?? 'Mahasiswa' }}
                                </span>
                                <small class="d-block text-secondary">
                                    {{ $attendance->internship->student?->email ?? '' }}
                                </small>
                            </td>
                            <td>{{ $attendance->activity_name }}</td>
                            <td>{{ $attendance->activity_location }}</td>
                            <td>
                                {{ $attendance->attachments->count() }} foto
                            </td>
                            <td>
                                <span class="badge {{ $status['class'] }}">
                                    {{ $status['label'] }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('dashboard.admin.offsite-attendance.show', $attendance->id) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    Periksa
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