
@extends('layouts.student')

@section('title', 'Formulir Pengajuan Absensi')

@section('content')

<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">
        Layanan Mahasiswa
    </p>

    <h1 class="h3 fw-bold mb-1">
        Formulir Pengajuan Absensi
    </h1>

    <p class="text-secondary mb-0">
        Sampaikan sanggah kesalahan absensi, pengajuan izin, atau sakit.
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
                <h2 class="h5 fw-bold mb-1">
                    Informasi Pengajuan
                </h2>

                <p class="text-secondary small mb-0">
                    Lengkapi data sesuai kondisi yang sebenarnya.
                </p>
            </div>

            <a href="{{ route('dashboard.student.attendance-requests.index') }}"
               class="btn btn-outline-secondary btn-sm">
                Riwayat Pengajuan
            </a>
        </div>
    </div>

    <div class="card-body p-4">

        <div class="alert alert-info border-0 mb-4">
            <strong>Informasi:</strong>

            <p class="mb-0 mt-1">
                Sistem akan menentukan periode magang dan Pengawas Bidang
                secara otomatis berdasarkan tanggal pengajuan Anda.
                Pengajuan yang dikirim akan menunggu pemeriksaan Pengawas Bidang.
            </p>
        </div>

        <form method="POST"
              action="{{ route('dashboard.student.attendance-requests.store') }}"
              enctype="multipart/form-data">

            @csrf

            {{-- Jenis pengajuan --}}
            <div class="mb-4">

                <label for="request_type" class="form-label fw-semibold">
                    Jenis Pengajuan
                </label>

                <select name="request_type"
                        id="request_type"
                        class="form-select"
                        required>

                    <option value="">Pilih jenis pengajuan</option>

                    <option value="correction"
                        @selected(old('request_type') === 'correction')>
                        Sanggah Kesalahan Absensi
                    </option>

                    <option value="permission"
                        @selected(old('request_type') === 'permission')>
                        Pengajuan Izin
                    </option>

                    <option value="sick"
                        @selected(old('request_type') === 'sick')>
                        Pengajuan Sakit
                    </option>

                </select>

            </div>

            {{-- Tanggal khusus sanggah --}}
            <div id="correction-date-section"
                 class="mb-4"
                 hidden>

                <label for="request_date" class="form-label fw-semibold">
                    Tanggal Absensi yang Disanggah
                </label>

                <input type="date"
                       name="request_date"
                       id="request_date"
                       class="form-control"
                       value="{{ old('request_date') }}">

                <div class="form-text">
                    Pilih satu tanggal ketika masalah absensi terjadi.
                </div>

            </div>

            {{-- Rentang tanggal khusus izin dan sakit --}}
            <div id="period-date-section"
                 class="row g-3 mb-4"
                 hidden>

                <div class="col-12 col-md-6">

                    <label for="start_date" class="form-label fw-semibold">
                        Tanggal Mulai
                    </label>

                    <input type="date"
                           name="start_date"
                           id="start_date"
                           class="form-control"
                           value="{{ old('start_date') }}">

                </div>

                <div class="col-12 col-md-6">

                    <label for="end_date" class="form-label fw-semibold">
                        Tanggal Selesai
                    </label>

                    <input type="date"
                           name="end_date"
                           id="end_date"
                           class="form-control"
                           value="{{ old('end_date') }}">

                </div>

                <div class="col-12">
                    <div class="form-text">
                        Isi rentang tanggal ketidakhadiran Anda.
                        Tanggal harus berada dalam periode magang.
                    </div>
                </div>

            </div>

            {{-- Informasi tambahan khusus sanggah --}}
            <div id="correction-time-section"
                 class="border rounded p-3 mb-4"
                 hidden>

                <h2 class="h6 fw-bold mb-2">
                    Informasi Sanggah Absensi
                </h2>

                <p class="small text-secondary">
                    Isi setidaknya salah satu waktu yang ingin disanggah.
                    Contohnya, Check-In atau Check-Out yang tidak tercatat
                    dengan benar.
                </p>

                <div class="row g-3">

                    <div class="col-12 col-md-6">

                        <label for="requested_check_in_at"
                               class="form-label">
                            Waktu Check-In yang Diklaim
                        </label>

                        <input type="time"
                               name="requested_check_in_at"
                               id="requested_check_in_at"
                               class="form-control"
                               value="{{ old('requested_check_in_at') }}">

                    </div>

                    <div class="col-12 col-md-6">

                        <label for="requested_check_out_at"
                               class="form-label">
                            Waktu Check-Out yang Diklaim
                        </label>

                        <input type="time"
                               name="requested_check_out_at"
                               id="requested_check_out_at"
                               class="form-control"
                               value="{{ old('requested_check_out_at') }}">

                    </div>

                </div>

            </div>

            {{-- Alasan pengajuan --}}
            <div class="mb-4">

                <label for="reason" class="form-label fw-semibold">
                    Alasan Pengajuan
                </label>

                <textarea name="reason"
                          id="reason"
                          class="form-control"
                          rows="5"
                          minlength="10"
                          maxlength="5000"
                          placeholder="Jelaskan alasan pengajuan secara rinci..."
                          required>{{ old('reason') }}</textarea>

                <div class="form-text">
                    Minimal 10 karakter dan maksimal 5.000 karakter.
                </div>

            </div>

            {{-- Bukti pendukung --}}
            <div class="mb-4">

                <label for="evidence" class="form-label fw-semibold">
                    Bukti Pendukung (Opsional)
                </label>

                <input type="file"
                       name="evidence"
                       id="evidence"
                       class="form-control"
                       accept=".pdf,.jpg,.jpeg,.png">

                <div class="form-text">
                    Format PDF, JPG, JPEG, atau PNG.
                    Ukuran maksimal 5 MB.
                    Bukti disimpan secara privat.
                </div>

            </div>

            <div class="alert alert-info border-0">
                Pengajuan yang dikirim akan memiliki status
                <strong>Menunggu Pemeriksaan</strong>.
                Keputusan akan diberikan oleh Pengawas Bidang.
            </div>

            <div class="d-flex flex-wrap gap-2">

                <button type="submit" class="btn btn-primary">
                    Kirim Pengajuan
                </button>

                <a href="{{ route('dashboard.student.attendance-requests.index') }}"
                   class="btn btn-outline-secondary">
                    Batal
                </a>

            </div>

        </form>

    </div>

</section>

<script>
    const requestType = document.getElementById('request_type');

    const correctionDateSection =
        document.getElementById('correction-date-section');

    const periodDateSection =
        document.getElementById('period-date-section');

    const correctionTimeSection =
        document.getElementById('correction-time-section');

    const requestDate = document.getElementById('request_date');
    const startDate = document.getElementById('start_date');
    const endDate = document.getElementById('end_date');

    const checkInTime =
        document.getElementById('requested_check_in_at');

    const checkOutTime =
        document.getElementById('requested_check_out_at');

    function updateForm(clearHiddenFields = false) {
        const type = requestType.value;

        const isCorrection = type === 'correction';

        const isPermissionOrSick =
            type === 'permission' || type === 'sick';

        correctionDateSection.hidden = !isCorrection;
        correctionTimeSection.hidden = !isCorrection;
        periodDateSection.hidden = !isPermissionOrSick;

        requestDate.required = isCorrection;
        startDate.required = isPermissionOrSick;
        endDate.required = isPermissionOrSick;

        if (clearHiddenFields) {
            if (isCorrection) {
                startDate.value = '';
                endDate.value = '';
            } else {
                requestDate.value = '';
                checkInTime.value = '';
                checkOutTime.value = '';
            }
        }
    }

    requestType.addEventListener('change', function () {
        updateForm(true);
    });

    // Pertahankan data lama ketika halaman dibuka ulang
    // akibat validasi gagal.
    updateForm();
</script>

@endsection
