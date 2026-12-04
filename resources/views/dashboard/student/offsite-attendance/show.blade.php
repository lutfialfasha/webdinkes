@extends('layouts.student')

@section('title', 'Detail Absensi Tugas Luar')

@section('content')
@php
    $statusInfo = match ($offsiteAttendance->status) {
        'in_progress' => ['label' => 'Sedang Berlangsung', 'class' => 'text-bg-info'],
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

<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">Aktivitas Magang</p>
    <h1 class="h3 fw-bold mb-1">Detail Absensi Tugas Luar</h1>
    <p class="text-secondary mb-0">
        Periksa informasi kegiatan, waktu kehadiran, bukti dokumentasi, dan hasil verifikasi.
    </p>
</div>

<div class="mb-3">
    <a href="{{ route('dashboard.student.offsite-attendance.index') }}"
       class="btn btn-outline-secondary btn-sm">
        &larr; Kembali ke Riwayat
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

<section class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <h2 class="h5 fw-bold mb-0">Informasi Kegiatan</h2>
            <span class="badge fs-6 {{ $statusInfo['class'] }}">
                {{ $statusInfo['label'] }}
            </span>
        </div>

        <dl class="row mb-0">
            <dt class="col-sm-4">Tanggal Kegiatan</dt>
            <dd class="col-sm-8">
                {{ $offsiteAttendance->activity_date->format('d/m/Y') }}
            </dd>

            <dt class="col-sm-4">Nama Kegiatan</dt>
            <dd class="col-sm-8">{{ $offsiteAttendance->activity_name }}</dd>

            <dt class="col-sm-4">Lokasi Kegiatan</dt>
            <dd class="col-sm-8">{{ $offsiteAttendance->activity_location }}</dd>

            <dt class="col-sm-4">Unit Penempatan</dt>
            <dd class="col-sm-8">
                {{ $offsiteAttendance->internship->unit_name ?? 'Belum ditentukan' }}
            </dd>

            <dt class="col-sm-4">Deskripsi</dt>
            <dd class="col-sm-8">
                <div style="white-space: pre-wrap;">{{ $offsiteAttendance->activity_description ?: 'Tidak ada deskripsi.' }}</div>
            </dd>
        </dl>
    </div>
</section>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Riwayat Kehadiran</h2>
    </div>
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                    <p class="text-secondary small mb-1">Check-In</p>
                    <h3 class="h5 fw-bold mb-0">
                        {{ $offsiteAttendance->check_in_at?->timezone($timezone)->format('d/m/Y H:i:s') ?? 'Belum tercatat' }}
                    </h3>
                    <span class="small text-secondary">WITA</span>
                </div>
            </div>

            <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                    <p class="text-secondary small mb-1">Check-Out</p>
                    <h3 class="h5 fw-bold mb-0">
                        {{ $offsiteAttendance->check_out_at?->timezone($timezone)->format('d/m/Y H:i:s') ?? 'Belum tercatat' }}
                    </h3>
                    @if ($offsiteAttendance->check_out_at)
                        <span class="small text-secondary">WITA</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

@if ($offsiteAttendance->status === 'in_progress' && $offsiteAttendance->check_out_at === null)
    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold">Check-Out Kegiatan</h2>
            <p class="text-secondary">
                Setelah kegiatan selesai, catat waktu Check-Out.
                Anda boleh mengunggah foto dokumentasi sebelum melakukan Check-Out.
            </p>

            <form method="POST"
                  action="{{ route('dashboard.student.offsite-attendance.check-out', $offsiteAttendance->id) }}"
                  onsubmit="return confirm('Apakah Anda yakin ingin mencatat Check-Out kegiatan ini?')">
                @csrf
                <button type="submit" class="btn btn-primary">
                    Check-Out Sekarang
                </button>
            </form>
        </div>
    </section>
@elseif ($offsiteAttendance->status === 'in_progress')
    <div class="alert alert-success mb-4">
        Check-Out sudah tercatat. Silakan pastikan foto dokumentasi sudah lengkap,
        kemudian kirim pengajuan untuk diverifikasi.
    </div>
@endif

@if ($offsiteAttendance->status === 'in_progress')
    <section class="card border-primary shadow-sm mb-4">
        <div class="card-header bg-primary text-white py-3">
            <h2 class="h5 fw-bold mb-0">Upload Foto Dokumentasi</h2>
        </div>

        <div class="card-body p-4">
            <div class="alert alert-info">
                Foto dapat diunggah kapan saja setelah Check-In,
                termasuk ketika kegiatan masih berlangsung atau setelah Check-Out.
                Minimal satu foto wajib tersedia sebelum pengajuan dikirim.
                Foto harus memperlihatkan mahasiswa di lokasi ketika kegiatan berlangsung.
                Surat undangan tidak wajib.
            </div>

            <form method="POST"
                  action="{{ route('dashboard.student.offsite-attendance.attachments.store', $offsiteAttendance->id) }}"
                  enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label for="attachments" class="form-label fw-semibold">
                        Pilih Foto Dokumentasi
                    </label>

                    <input type="file"
                           id="attachments"
                           name="attachments[]"
                           class="form-control"
                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                           multiple
                           required>

                    <div class="form-text">
                        Format JPG, JPEG, PNG, atau WEBP.
                        Maksimal 5 MB per foto. Anda dapat menambahkan foto secara bertahap.
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    Upload Foto
                </button>
            </form>
        </div>
    </section>

    {{-- Pengiriman verifikasi tetap menunggu Check-Out --}}
    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold">Kirim untuk Verifikasi</h2>

            @if ($offsiteAttendance->check_out_at === null)
                <div class="alert alert-warning mb-0">
                    Pengajuan belum dapat dikirim. Lakukan Check-Out terlebih dahulu.
                    Foto dokumentasi boleh diunggah sekarang.
                </div>
            @elseif ($offsiteAttendance->attachments->isEmpty())
                <div class="alert alert-warning mb-0">
                    Belum ada foto dokumentasi. Unggah minimal satu foto sebelum mengirim pengajuan.
                </div>
            @else
                <p class="text-secondary">
                    Check-Out sudah tercatat dan terdapat
                    {{ $offsiteAttendance->attachments->count() }} foto dokumentasi.
                    Anda dapat mengirim pengajuan sekarang.
                </p>

                <form method="POST"
                      action="{{ route('dashboard.student.offsite-attendance.submit', $offsiteAttendance->id) }}"
                      onsubmit="return confirm('Kirim absensi tugas luar untuk diverifikasi Pembimbing Utama?')">
                    @csrf

                    <button type="submit" class="btn btn-success">
                        Kirim untuk Verifikasi
                    </button>
                </form>
            @endif
        </div>
    </section>
@endif

<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Foto Dokumentasi</h2>
    </div>

    @if ($offsiteAttendance->attachments->isEmpty())
        <div class="card-body text-secondary">
            Belum ada foto dokumentasi yang diunggah.
        </div>
    @else
        <div class="list-group list-group-flush">
            @foreach ($offsiteAttendance->attachments as $attachment)
                <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 p-3">
                    <div>
                        <span class="fw-semibold">{{ $attachment->original_filename }}</span>
                        <small class="d-block text-secondary">
                            {{ number_format($attachment->file_size_bytes / 1024, 1) }} KB
                        </small>
                    </div>

                    <a href="{{ route('dashboard.student.offsite-attendance.attachments.download', [
                        'offsiteAttendanceId' => $offsiteAttendance->id,
                        'attachmentId' => $attachment->id,
                    ]) }}"
                       class="btn btn-sm btn-outline-primary">
                        Unduh Foto
                    </a>
                </div>
            @endforeach
        </div>
    @endif
</section>

@if (in_array($offsiteAttendance->status, ['approved', 'rejected'], true))
    <section class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h2 class="h5 fw-bold mb-0">Hasil Verifikasi Pembimbing Utama</h2>
        </div>
        <div class="card-body p-4">
            <p class="mb-1">
                <strong>Keputusan:</strong>
                <span class="badge {{ $statusInfo['class'] }}">
                    {{ $statusInfo['label'] }}
                </span>
            </p>

            <p class="mb-1">
                <strong>Nama Pemeriksa:</strong>
                {{ $offsiteAttendance->reviewer?->name ?? '—' }}
            </p>

            <p class="mb-1">
                <strong>Waktu Pemeriksaan:</strong>
                {{ $offsiteAttendance->reviewed_at?->timezone($timezone)->format('d/m/Y H:i:s') ?? '—' }}
                @if ($offsiteAttendance->reviewed_at)
                    WITA
                @endif
            </p>

            <hr>

            <strong>Catatan Pemeriksaan</strong>
            <p class="mb-0 mt-2" style="white-space: pre-wrap;">{{ $offsiteAttendance->reviewer_note ?: 'Tidak ada catatan.' }}</p>
        </div>
    </section>
@elseif ($offsiteAttendance->status === 'pending_review')
    <div class="alert alert-warning">
        Bukti kegiatan sudah dikirim. Pengajuan sedang menunggu pemeriksaan Admin/Pembimbing Utama.
    </div>
@endif
@endsection