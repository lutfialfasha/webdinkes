@extends('layouts.student')

@section('title', 'Buat Aktivitas Tugas Luar')

@section('content')
<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">Aktivitas Magang</p>
    <h1 class="h3 fw-bold mb-1">Buat Aktivitas Tugas Luar</h1>
    <p class="text-secondary mb-0">
        Isi informasi kegiatan sebelum mencatat Check-In.
    </p>
</div>

<div class="mb-3">
    <a href="{{ route('dashboard.student.offsite-attendance.index') }}"
       class="btn btn-outline-secondary btn-sm">
        &larr; Kembali ke Riwayat
    </a>
</div>

@if ($errors->any())
    <div class="alert alert-danger">
        <strong>Periksa kembali data yang dimasukkan:</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row justify-content-center">
    <div class="col-12 col-xl-8">
        <section class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h5 fw-bold mb-0">Informasi Kegiatan</h2>
            </div>

            <div class="card-body p-4">
                <div class="alert alert-info">
                    <strong>Perhatian:</strong>
                    Setelah formulir ini dikirim, sistem langsung mencatat waktu Check-In
                    berdasarkan waktu server. Pastikan Anda sudah berada dalam kegiatan
                    tugas luar yang akan dicatat.
                </div>

                <form method="POST"
                      action="{{ route('dashboard.student.offsite-attendance.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="activity_date" class="form-label fw-semibold">
                            Tanggal Kegiatan
                        </label>
                        <input type="date"
                               id="activity_date"
                               name="activity_date"
                               class="form-control"
                               value="{{ old('activity_date', now(config('app.timezone', 'Asia/Makassar'))->toDateString()) }}"
                               min="{{ now(config('app.timezone', 'Asia/Makassar'))->toDateString() }}"
                               max="{{ now(config('app.timezone', 'Asia/Makassar'))->toDateString() }}"
                               required>
                        <div class="form-text">
                            Tanggal kegiatan harus sesuai hari ini dan berada dalam periode magang Anda.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="activity_name" class="form-label fw-semibold">
                            Nama Kegiatan
                        </label>
                        <input type="text"
                               id="activity_name"
                               name="activity_name"
                               class="form-control"
                               maxlength="255"
                               value="{{ old('activity_name') }}"
                               placeholder="Contoh: Kegiatan penyuluhan kesehatan"
                               required>
                    </div>

                    <div class="mb-3">
                        <label for="activity_location" class="form-label fw-semibold">
                            Lokasi Kegiatan
                        </label>
                        <input type="text"
                               id="activity_location"
                               name="activity_location"
                               class="form-control"
                               maxlength="255"
                               value="{{ old('activity_location') }}"
                               placeholder="Masukkan lokasi kegiatan"
                               required>
                    </div>

                    <div class="mb-4">
                        <label for="activity_description" class="form-label fw-semibold">
                            Deskripsi Kegiatan
                        </label>
                        <textarea id="activity_description"
                                  name="activity_description"
                                  class="form-control"
                                  rows="4"
                                  maxlength="5000"
                                  placeholder="Jelaskan secara singkat kegiatan yang dilakukan">{{ old('activity_description') }}</textarea>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary">
                            Simpan dan Check-In
                        </button>
                        <a href="{{ route('dashboard.student.offsite-attendance.index') }}"
                           class="btn btn-outline-secondary">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection