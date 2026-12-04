
@extends('layouts.student')

@section('title', 'Formulir Sanggah Absensi')

@section('content')
<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">Layanan Mahasiswa</p>
    <h1 class="h3 fw-bold mb-1">Formulir Sanggah Absensi</h1>
    <p class="text-secondary mb-0">
        Gunakan formulir ini jika Anda hadir saat kegiatan magang,
        tetapi sistem mencatat Anda tidak hadir.
    </p>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Pengajuan belum berhasil dikirim.</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<section class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2 class="h5 fw-bold mb-1">Informasi Sanggah</h2>
                <p class="text-secondary small mb-0">
                    Isi informasi sesuai keadaan yang sebenarnya.
                </p>
            </div>

            <a href="{{ route('dashboard.student.attendance-appeals.index') }}"
               class="btn btn-outline-secondary btn-sm">
                Riwayat Sanggah
            </a>
        </div>
    </div>

    <div class="card-body p-4">
        <div class="alert alert-info border-0 mb-4">
            <strong>Perhatian:</strong>
            <ul class="mb-0 mt-2">
                <li>Tanggal harus berada dalam periode magang Anda.</li>
                <li>Minimal satu foto bukti wajib diunggah.</li>
                <li>Foto disimpan secara privat dan hanya dapat diakses oleh pihak yang berwenang.</li>
                <li>Pengajuan diperiksa oleh Admin/Pembimbing Utama.</li>
                <li>Pengajuan yang disetujui mencatat kehadiran resmi melalui audit tanpa mengubah catatan GPS atau waktu absensi asli.</li>
            </ul>
        </div>

        <form method="POST"
              action="{{ route('dashboard.student.attendance-appeals.store') }}"
              enctype="multipart/form-data">
            @csrf

            <div class="mb-4">
                <label for="attendance_date" class="form-label fw-semibold">
                    Tanggal Absensi yang Disanggah
                </label>

                <input type="date"
                       name="attendance_date"
                       id="attendance_date"
                       class="form-control"
                       value="{{ old('attendance_date') }}"
                       max="{{ now(config('app.timezone'))->toDateString() }}"
                       required>

                <div class="form-text">
                    Pilih tanggal ketika Anda hadir tetapi tercatat tidak hadir oleh sistem.
                    Tanggal harus termasuk periode magang Anda.
                </div>
            </div>

            <div class="mb-4">
                <label for="reason" class="form-label fw-semibold">
                    Alasan Sanggah
                </label>

                <textarea name="reason"
                          id="reason"
                          class="form-control"
                          rows="5"
                          minlength="10"
                          maxlength="5000"
                          placeholder="Jelaskan kronologi dan alasan mengapa Anda mengajukan sanggah..."
                          required>{{ old('reason') }}</textarea>

                <div class="form-text">
                    Minimal 10 karakter dan maksimal 5.000 karakter.
                </div>
            </div>

            <div class="mb-4">
                <label for="attachments" class="form-label fw-semibold">
                    Foto Bukti Kehadiran
                </label>

                <input type="file"
                       name="attachments[]"
                       id="attachments"
                       class="form-control"
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                       multiple
                       required>

                <div class="form-text">
                    Minimal satu foto. Format JPG, JPEG, PNG, atau WEBP.
                    Ukuran maksimal setiap foto 5 MB.
                    Anda dapat memilih lebih dari satu foto.
                </div>
            </div>

            <div class="alert alert-warning border-0">
                Pastikan foto dan keterangan yang dikirim merupakan bukti
                yang benar untuk tanggal yang Anda sanggah.
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary">
                    Kirim Sanggah
                </button>

                <a href="{{ route('dashboard.student.attendance-appeals.index') }}"
                   class="btn btn-outline-secondary">
                    Batal
                </a>
            </div>
        </form>
    </div>
</section>
@endsection
