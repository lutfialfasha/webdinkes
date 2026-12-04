
@extends('layouts.student')

@section('title', 'Detail Sanggah Absensi')

@section('content')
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

<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">Layanan Mahasiswa</p>
    <h1 class="h3 fw-bold mb-1">Detail Sanggah Absensi</h1>
    <p class="text-secondary mb-0">
        Informasi dan hasil pemeriksaan pengajuan Anda.
    </p>
</div>

@if (session('status'))
    <div class="alert alert-success" role="status">
        {{ session('status') }}
    </div>
@endif

<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h2 class="h5 fw-bold mb-0">Informasi Pengajuan</h2>

            <span class="badge {{ $statusClasses[$appeal->status] ?? 'text-bg-secondary' }}">
                {{ $statusLabels[$appeal->status] ?? $appeal->status }}
            </span>
        </div>
    </div>

    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <div class="text-secondary small">Nama Mahasiswa</div>
                <div class="fw-semibold">{{ $student->name }}</div>
            </div>

            <div class="col-12 col-md-6">
                <div class="text-secondary small">Unit Penempatan</div>
                <div class="fw-semibold">
                    {{ $appeal->internship?->unit_name ?? '-' }}
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="text-secondary small">Tanggal Absensi</div>
                <div class="fw-semibold">
                    {{ $appeal->attendance_date->format('d/m/Y') }}
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="text-secondary small">Tanggal Pengajuan</div>
                <div class="fw-semibold">
                    {{ $appeal->created_at->format('d/m/Y H:i') }}
                </div>
            </div>

            <div class="col-12">
                <div class="text-secondary small mb-1">Alasan Sanggah</div>
                <div class="border rounded p-3" style="white-space: pre-wrap">{{ $appeal->reason }}</div>
            </div>

            <div class="col-12 col-md-6">
                <div class="text-secondary small">Admin/Pembimbing Utama</div>
                <div class="fw-semibold">
                    {{ $appeal->reviewer?->name ?? 'Belum ditentukan' }}
                </div>
            </div>

            @if ($appeal->reviewed_at)
                <div class="col-12 col-md-6">
                    <div class="text-secondary small">Waktu Pemeriksaan</div>
                    <div class="fw-semibold">
                        {{ $appeal->reviewed_at->format('d/m/Y H:i') }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Foto Bukti Kehadiran</h2>
    </div>

    <div class="card-body">
        @if ($appeal->attachments->isEmpty())
            <p class="text-secondary mb-0">Tidak ada foto bukti.</p>
        @else
            <div class="list-group">
                @foreach ($appeal->attachments as $attachment)
                    <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold">
                                {{ $attachment->original_filename }}
                            </div>
                            <small class="text-secondary">
                                {{ number_format($attachment->file_size_bytes / 1024, 0) }} KB
                            </small>
                        </div>

                        <a href="{{ route('dashboard.student.attendance-appeals.attachments.download', [
                            'attendanceAppealId' => $appeal->id,
                            'attachmentId' => $attachment->id,
                        ]) }}"
                           class="btn btn-sm btn-outline-primary">
                            Unduh Foto
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Hasil Pemeriksaan</h2>
    </div>

    <div class="card-body">
        @if ($appeal->status === 'pending')
            <div class="alert alert-warning mb-0">
                Pengajuan Anda masih menunggu pemeriksaan Admin/Pembimbing Utama.
            </div>
        @elseif ($appeal->status === 'approved')
            <div class="alert alert-success">
                Pengajuan sanggah Anda telah disetujui.
            </div>

            @if ($appeal->reviewer_note)
                <div class="fw-semibold mb-1">Catatan Pemeriksa</div>
                <p class="mb-0" style="white-space: pre-wrap">{{ $appeal->reviewer_note }}</p>
            @endif
        @elseif ($appeal->status === 'rejected')
            <div class="alert alert-danger">
                Pengajuan sanggah Anda ditolak.
            </div>

            @if ($appeal->reviewer_note)
                <div class="fw-semibold mb-1">Alasan Penolakan</div>
                <p class="mb-0" style="white-space: pre-wrap">{{ $appeal->reviewer_note }}</p>
            @endif
        @endif
    </div>
</section>

<a href="{{ route('dashboard.student.attendance-appeals.index') }}"
   class="btn btn-outline-secondary">
    Kembali ke Riwayat Sanggah
</a>
@endsection
