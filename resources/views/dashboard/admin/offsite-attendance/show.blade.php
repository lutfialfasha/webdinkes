@extends('layouts.admin')

@section('title', 'Detail Verifikasi Tugas Luar')

@section('content')
@php
    $statusInfo = match ($offsiteAttendance->status) {
        'in_progress' => ['label' => 'Belum Dikirim', 'class' => 'text-bg-info'],
        'pending_review' => ['label' => 'Menunggu Verifikasi', 'class' => 'text-bg-warning'],
        'approved' => ['label' => 'Disetujui', 'class' => 'text-bg-success'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'text-bg-danger'],
        default => [
            'label' => ucfirst(str_replace('_', ' ', $offsiteAttendance->status)),
            'class' => 'text-bg-secondary',
        ],
    };

    $timezone = config('app.timezone', 'Asia/Makassar');
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <p class="text-primary fw-semibold mb-1">Pemeriksaan Kehadiran</p>
        <h1 class="h3 fw-bold mb-1">Detail Absensi Tugas Luar</h1>
        <p class="text-secondary mb-0">
            {{ $offsiteAttendance->internship->student?->name ?? 'Mahasiswa' }}
            &middot;
            {{ $offsiteAttendance->activity_date->format('d/m/Y') }}
        </p>
    </div>

    <a href="{{ route('dashboard.admin.offsite-attendance.index') }}"
       class="btn btn-outline-secondary">
        Kembali ke Daftar
    </a>
</div>

@if (session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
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

<div class="row g-4">
    <div class="col-12 col-xl-6">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h5 fw-bold mb-0">Informasi Mahasiswa dan Kegiatan</h2>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">Nama Mahasiswa</dt>
                    <dd class="col-sm-7">
                        {{ $offsiteAttendance->internship->student?->name ?? '—' }}
                    </dd>

                    <dt class="col-sm-5">Email</dt>
                    <dd class="col-sm-7">
                        {{ $offsiteAttendance->internship->student?->email ?? '—' }}
                    </dd>

                    <dt class="col-sm-5">Unit Penempatan</dt>
                    <dd class="col-sm-7">
                        {{ $offsiteAttendance->internship->unit_name ?? '—' }}
                    </dd>

                    <dt class="col-sm-5">Tanggal Kegiatan</dt>
                    <dd class="col-sm-7">
                        {{ $offsiteAttendance->activity_date->format('d/m/Y') }}
                    </dd>

                    <dt class="col-sm-5">Nama Kegiatan</dt>
                    <dd class="col-sm-7">{{ $offsiteAttendance->activity_name }}</dd>

                    <dt class="col-sm-5">Lokasi</dt>
                    <dd class="col-sm-7">{{ $offsiteAttendance->activity_location }}</dd>

                    <dt class="col-sm-5">Deskripsi</dt>
                    <dd class="col-sm-7">
                        <div style="white-space: pre-wrap;">{{ $offsiteAttendance->activity_description ?: 'Tidak ada deskripsi.' }}</div>
                    </dd>

                    <dt class="col-sm-5">Status</dt>
                    <dd class="col-sm-7">
                        <span class="badge {{ $statusInfo['class'] }}">
                            {{ $statusInfo['label'] }}
                        </span>
                    </dd>
                </dl>
            </div>
        </section>
    </div>

    <div class="col-12 col-xl-6">
    <section class="card border-0 shadow-sm h-100">
        <div class="card-header bg-white py-3">
            <h2 class="h5 fw-bold mb-0">Waktu Kehadiran</h2>
        </div>

        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-5">Check-In</dt>
                <dd class="col-sm-7">
                    {{ $offsiteAttendance->check_in_at?->timezone($timezone)->format('d/m/Y H:i:s') ?? '—' }}
                    @if ($offsiteAttendance->check_in_at)
                        WITA
                    @endif
                </dd>

                <dt class="col-sm-5">Check-Out</dt>
                <dd class="col-sm-7">
                    {{ $offsiteAttendance->check_out_at?->timezone($timezone)->format('d/m/Y H:i:s') ?? '—' }}
                    @if ($offsiteAttendance->check_out_at)
                        WITA
                    @endif
                </dd>

                <dt class="col-sm-5">Dikirim</dt>
                <dd class="col-sm-7">
                    {{ $offsiteAttendance->submitted_at?->timezone($timezone)->format('d/m/Y H:i:s') ?? '—' }}
                    @if ($offsiteAttendance->submitted_at)
                        WITA
                    @endif
                </dd>

                <dt class="col-sm-5">Jumlah Foto</dt>
                <dd class="col-sm-7">
                    {{ $offsiteAttendance->attachments->count() }} foto
                </dd>
            </dl>

            <div class="alert alert-info mb-0 mt-3">
                Pastikan foto dokumentasi memperlihatkan mahasiswa berada di lokasi ketika kegiatan berlangsung.
            </div>
        </div>
    </section>
</div>

    <div class="col-12">
        <section class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h5 fw-bold mb-0">Bukti Foto Dokumentasi</h2>
            </div>

            @if ($offsiteAttendance->attachments->isEmpty())
                <div class="card-body text-secondary">
                    Belum ada foto dokumentasi yang dikirimkan.
                </div>
            @else
                <div class="card-body">
                    <div class="row g-3">
                        @foreach ($offsiteAttendance->attachments as $attachment)
                            <div class="col-12 col-md-6 col-lg-4">
                                <div class="border rounded p-3 h-100">
                                    <p class="fw-semibold text-break mb-2">
                                        {{ $attachment->original_filename }}
                                    </p>

                                    <p class="small text-secondary">
                                        {{ number_format($attachment->file_size_bytes / 1024, 1) }} KB
                                    </p>

                                    <div class="mb-3">
    <a href="{{ route('dashboard.admin.offsite-attendance.attachments.preview', [
        'offsiteAttendanceId' => $offsiteAttendance->id,
        'attachmentId' => $attachment->id,
    ]) }}"
       target="_blank"
       rel="noopener noreferrer"
       class="d-block">
        <img
            src="{{ route('dashboard.admin.offsite-attendance.attachments.preview', [
                'offsiteAttendanceId' => $offsiteAttendance->id,
                'attachmentId' => $attachment->id,
            ]) }}"
            alt="Dokumentasi {{ $attachment->original_filename }}"
            class="img-fluid rounded border"
            style="width: 100%; max-height: 350px; object-fit: contain;"
            loading="lazy">
                </a>
            </div>

            <a href="{{ route('dashboard.admin.offsite-attendance.attachments.download', [
                'offsiteAttendanceId' => $offsiteAttendance->id,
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
                <h2 class="h5 fw-bold mb-0">Keputusan Verifikasi</h2>
            </div>
            <div class="card-body p-4">
                @if ($offsiteAttendance->status === 'pending_review')
                    <p class="text-secondary">
                        Periksa informasi kegiatan dan seluruh bukti foto sebelum memberikan keputusan.
                    </p>

                    <form method="POST"
                          action="{{ route('dashboard.admin.offsite-attendance.decision', $offsiteAttendance->id) }}">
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
                                    Setujui
                                </option>
                                <option value="rejected" @selected(old('decision') === 'rejected')>
                                    Tolak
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
                                      placeholder="Catatan wajib diisi apabila pengajuan ditolak">{{ old('reviewer_note') }}</textarea>
                            <div class="form-text">
                                Berikan alasan yang jelas apabila pengajuan ditolak.
                            </div>
                        </div>

                        <button type="submit"
                                class="btn btn-primary"
                                onclick="return confirm('Apakah Anda yakin menyimpan keputusan verifikasi ini?')">
                            Simpan Keputusan
                        </button>
                    </form>
                @else
                    <div class="alert {{ $offsiteAttendance->status === 'approved' ? 'alert-success' : ($offsiteAttendance->status === 'rejected' ? 'alert-danger' : 'alert-info') }}">
                        Pengajuan ini sudah diproses dengan status
                        <strong>{{ $statusInfo['label'] }}</strong>.
                    </div>

                    <p class="mb-1">
                        <strong>Pemeriksa:</strong>
                        {{ $offsiteAttendance->reviewer?->name ?? '—' }}
                    </p>

                    <p class="mb-1">
                        <strong>Waktu Pemeriksaan:</strong>
                        {{ $offsiteAttendance->reviewed_at?->timezone($timezone)->format('d/m/Y H:i:s') ?? '—' }}
                    </p>

                    <p class="mb-0">
                        <strong>Catatan:</strong>
                        {{ $offsiteAttendance->reviewer_note ?: 'Tidak ada catatan.' }}
                    </p>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection