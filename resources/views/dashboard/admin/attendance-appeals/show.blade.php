
@extends('layouts.admin')

@section('title', 'Detail Verifikasi Sanggah Absensi')

@section('content')
@php
    $statusInfo = match ($appeal->status) {
        'pending' => ['label' => 'Menunggu Pemeriksaan', 'class' => 'text-bg-warning'],
        'approved' => ['label' => 'Disetujui', 'class' => 'text-bg-success'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'text-bg-danger'],
        default => [
            'label' => ucfirst($appeal->status),
            'class' => 'text-bg-secondary',
        ],
    };

    $timezone = config('app.timezone', 'Asia/Makassar');
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <p class="text-primary fw-semibold mb-1">Pemeriksaan Kehadiran</p>
        <h1 class="h3 fw-bold mb-1">Detail Sanggah Absensi</h1>
        <p class="text-secondary mb-0">
            {{ $appeal->internship->student?->name ?? 'Mahasiswa' }}
            &middot;
            {{ $appeal->attendance_date->format('d/m/Y') }}
        </p>
    </div>

    <a href="{{ route('dashboard.admin.attendance-appeals.index') }}"
       class="btn btn-outline-secondary">
        Kembali ke Daftar
    </a>
</div>

<div class="row g-4">
    <div class="col-12 col-xl-6">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h5 fw-bold mb-0">Informasi Mahasiswa dan Pengajuan</h2>
            </div>

            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">Nama Mahasiswa</dt>
                    <dd class="col-sm-7">
                        {{ $appeal->internship->student?->name ?? '—' }}
                    </dd>

                    <dt class="col-sm-5">Email</dt>
                    <dd class="col-sm-7">
                        {{ $appeal->internship->student?->email ?? '—' }}
                    </dd>

                    <dt class="col-sm-5">Unit Penempatan</dt>
                    <dd class="col-sm-7">
                        {{ $appeal->internship->unit_name ?? '—' }}
                    </dd>

                    <dt class="col-sm-5">Tanggal Disanggah</dt>
                    <dd class="col-sm-7">
                        {{ $appeal->attendance_date->format('d/m/Y') }}
                    </dd>

                    <dt class="col-sm-5">Tanggal Pengajuan</dt>
                    <dd class="col-sm-7">
                        {{ $appeal->created_at->timezone($timezone)->format('d/m/Y H:i:s') }} WITA
                    </dd>

                    <dt class="col-sm-5">Status Pengajuan</dt>
                    <dd class="col-sm-7">
                        <span class="badge {{ $statusInfo['class'] }}">
                            {{ $statusInfo['label'] }}
                        </span>
                    </dd>

                    <dt class="col-12 mt-2">Alasan Sanggah</dt>
                    <dd class="col-12">
                        <div class="border rounded p-3" style="white-space: pre-wrap">{{ $appeal->reason }}</div>
                    </dd>
                </dl>
            </div>
        </section>
    </div>

    <div class="col-12 col-xl-6">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h5 fw-bold mb-0">Catatan Absensi Asli</h2>
            </div>

            <div class="card-body">
                @if ($appeal->attendanceRecord)
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Tanggal Catatan</dt>
                        <dd class="col-sm-7">
                            {{ $appeal->attendanceRecord->attendance_date->format('d/m/Y') }}
                        </dd>

                        <dt class="col-sm-5">Status Catatan</dt>
                        <dd class="col-sm-7">
                            {{ $appeal->attendanceRecord->status }}
                        </dd>

                        <dt class="col-sm-5">Check-In</dt>
                        <dd class="col-sm-7">
                            {{ $appeal->attendanceRecord->check_in_at?->timezone($timezone)->format('d/m/Y H:i:s') ?? 'Tidak tercatat' }}
                        </dd>

                        <dt class="col-sm-5">Check-Out</dt>
                        <dd class="col-sm-7">
                            {{ $appeal->attendanceRecord->check_out_at?->timezone($timezone)->format('d/m/Y H:i:s') ?? 'Tidak tercatat' }}
                        </dd>
                    </dl>

                    <div class="alert alert-info mb-0 mt-3">
                        Informasi di atas merupakan catatan absensi asli.
                        Persetujuan sanggah mencatat status kehadiran resmi melalui audit tanpa mengubah waktu atau bukti GPS asli.
                    </div>
                @else
                    <div class="alert alert-warning mb-0">
                        Tidak ditemukan catatan absensi kantor pada tanggal yang disanggah.
                        Periksa foto dan alasan mahasiswa sebelum memberikan keputusan.
                    </div>
                @endif
            </div>
        </section>
    </div>

    <div class="col-12">
        <section class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h5 fw-bold mb-0">Foto Bukti Kehadiran</h2>
            </div>

            @if ($appeal->attachments->isEmpty())
                <div class="card-body text-secondary">
                    Tidak ada foto bukti yang dikirimkan.
                </div>
            @else
                <div class="card-body">
                    <div class="row g-3">
                        @foreach ($appeal->attachments as $attachment)
                            <div class="col-12 col-md-6 col-lg-4">
                                <div class="border rounded p-3 h-100">
                                    <p class="fw-semibold text-break mb-2">
                                        {{ $attachment->original_filename }}
                                    </p>

                                    <p class="small text-secondary">
                                        {{ number_format($attachment->file_size_bytes / 1024, 1) }} KB
                                    </p>

                                    <div class="mb-3">
                                        <a href="{{ route('dashboard.admin.attendance-appeals.attachments.preview', [
                                            'attendanceAppealId' => $appeal->id,
                                            'attachmentId' => $attachment->id,
                                        ]) }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="d-block">
                                            <img
                                                src="{{ route('dashboard.admin.attendance-appeals.attachments.preview', [
                                                    'attendanceAppealId' => $appeal->id,
                                                    'attachmentId' => $attachment->id,
                                                ]) }}"
                                                alt="Bukti {{ $attachment->original_filename }}"
                                                class="img-fluid rounded border"
                                                style="width: 100%; max-height: 350px; object-fit: contain;"
                                                loading="lazy">
                                        </a>
                                    </div>

                                    <a href="{{ route('dashboard.admin.attendance-appeals.attachments.download', [
                                        'attendanceAppealId' => $appeal->id,
                                        'attachmentId' => $attachment->id,
                                    ]) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        Unduh Foto
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    </div>

    <div class="col-12">
        <section class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h5 fw-bold mb-0">Keputusan Sanggah</h2>
            </div>

            <div class="card-body p-4">
                @if ($appeal->status === 'pending')
                    <p class="text-secondary">
                        Periksa alasan dan foto bukti sebelum memberikan keputusan.
                        Catatan pemeriksaan wajib diisi apabila pengajuan ditolak.
                    </p>

                    <form method="POST"
                          action="{{ route('dashboard.admin.attendance-appeals.decision', $appeal->id) }}">
                        @csrf

                        <div class="mb-3">
                            <label for="decision" class="form-label fw-semibold">
                                Keputusan
                            </label>

                            <select id="decision"
                                    name="decision"
                                    class="form-select"
                                    required>
                                <option value="">Pilih keputusan</option>
                                <option value="approved" @selected(old('decision') === 'approved')>
                                    Setujui Sanggah
                                </option>
                                <option value="rejected" @selected(old('decision') === 'rejected')>
                                    Tolak Sanggah
                                </option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="reviewer_note" class="form-label fw-semibold">
                                Catatan Pemeriksaan
                            </label>

                            <textarea id="reviewer_note"
                                      name="reviewer_note"
                                      class="form-control"
                                      rows="4"
                                      maxlength="2000"
                                      placeholder="Berikan catatan atau alasan keputusan...">{{ old('reviewer_note') }}</textarea>

                            <div class="form-text">
                                Wajib diisi jika memilih Tolak Sanggah.
                            </div>
                        </div>

                        <button type="submit"
                                class="btn btn-primary"
                                onclick="return confirm('Apakah Anda yakin menyimpan keputusan sanggah ini?')">
                            Simpan Keputusan
                        </button>
                    </form>
                @else
                    <div class="alert {{ $appeal->status === 'approved' ? 'alert-success' : 'alert-danger' }}">
                        Pengajuan ini telah diproses dengan status
                        <strong>{{ $statusInfo['label'] }}</strong>.
                    </div>

                    <p class="mb-1">
                        <strong>Pemeriksa:</strong>
                        {{ $appeal->reviewer?->name ?? '—' }}
                    </p>

                    <p class="mb-1">
                        <strong>Waktu Pemeriksaan:</strong>
                        {{ $appeal->reviewed_at?->timezone($timezone)->format('d/m/Y H:i:s') ?? '—' }}
                    </p>

                    <p class="mb-0">
                        <strong>Catatan Pemeriksa:</strong>
                        {{ $appeal->reviewer_note ?: 'Tidak ada catatan.' }}
                    </p>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
