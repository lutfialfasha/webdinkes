
@extends('layouts.supervisor')

@section('title', 'Detail Pengajuan Absensi')

@section('content')

@php
    $typeLabels = [
        'correction' => 'Sanggah Kesalahan Absensi',
        'permission' => 'Pengajuan Izin',
        'sick' => 'Pengajuan Sakit',
    ];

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
    <p class="text-primary fw-semibold mb-1">
        Area Pengawas Bidang
    </p>

    <h1 class="h3 fw-bold mb-1">
        Detail Pengajuan Absensi
    </h1>

    <p class="text-secondary mb-0">
        Periksa informasi dan bukti pengajuan mahasiswa.
    </p>
</div>

<div class="mb-3">
    <a href="{{ route('dashboard.supervisor.attendance-requests.index') }}"
       class="btn btn-outline-secondary btn-sm">
        ← Kembali ke Daftar Pengajuan
    </a>
</div>

{{-- Informasi pengajuan --}}
<section class="card border-0 shadow-sm mb-4">

    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Informasi Pengajuan</h2>
    </div>

    <div class="card-body">

        <div class="row g-4">

            <div class="col-md-6">
                <div class="text-secondary small">Nama Mahasiswa</div>
                <div class="fw-semibold">
                    {{ $attendanceRequest->internship?->student?->name ?? '—' }}
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-secondary small">Email</div>
                <div class="fw-semibold">
                    {{ $attendanceRequest->internship?->student?->email ?? '—' }}
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-secondary small">Jenis Pengajuan</div>
                <div class="fw-semibold">
                    {{ $typeLabels[$attendanceRequest->request_type] ?? $attendanceRequest->request_type }}
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-secondary small">Status Pengajuan</div>
                <div>
                    <span class="badge {{ $statusClasses[$attendanceRequest->status] ?? 'text-bg-secondary' }}">
                        {{ $statusLabels[$attendanceRequest->status] ?? $attendanceRequest->status }}
                    </span>
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-secondary small">Unit Penempatan</div>
                <div class="fw-semibold">
                    {{ $attendanceRequest->internship?->unit_name ?? '—' }}
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-secondary small">Periode Magang</div>
                <div class="fw-semibold">
                    {{ $attendanceRequest->internship?->start_date?->format('d/m/Y') }}
                    s.d.
                    {{ $attendanceRequest->internship?->end_date?->format('d/m/Y') }}
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-secondary small">Tanggal Pengajuan</div>
                <div class="fw-semibold">
                    {{ $attendanceRequest->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-secondary small">Tanggal Kejadian</div>
                <div class="fw-semibold">
                    {{ $attendanceRequest->start_date->format('d/m/Y') }}

                    @if (! $attendanceRequest->start_date->isSameDay($attendanceRequest->end_date))
                        s.d. {{ $attendanceRequest->end_date->format('d/m/Y') }}
                    @endif
                </div>
            </div>

        </div>
    </div>
</section>

{{-- Informasi sanggah --}}
@if ($attendanceRequest->request_type === 'correction')

    <section class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">
            <h2 class="h5 fw-bold mb-0">Informasi Sanggah Absensi</h2>
        </div>

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-6">
                    <div class="text-secondary small">
                        Waktu Check-In yang Diklaim
                    </div>

                    <div class="fw-semibold">
                        {{ $attendanceRequest->requested_check_in_at
                            ? \Illuminate\Support\Str::substr($attendanceRequest->requested_check_in_at, 0, 5).' WITA'
                            : 'Tidak dicantumkan' }}
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="text-secondary small">
                        Waktu Check-Out yang Diklaim
                    </div>

                    <div class="fw-semibold">
                        {{ $attendanceRequest->requested_check_out_at
                            ? \Illuminate\Support\Str::substr($attendanceRequest->requested_check_out_at, 0, 5).' WITA'
                            : 'Tidak dicantumkan' }}
                    </div>
                </div>

                <div class="col-12">
                    <div class="text-secondary small">
                        Catatan Absensi yang Terkait
                    </div>

                    <div class="fw-semibold">
                        {{ $attendanceRequest->attendanceRecord?->attendance_date?->format('d/m/Y') ?? 'Belum ada catatan absensi pada tanggal tersebut' }}
                    </div>
                </div>

            </div>

            <div class="alert alert-info mt-3 mb-0 small">
                Informasi waktu di atas merupakan keterangan yang diajukan
                mahasiswa dan masih perlu diperiksa. Persetujuan sanggah
                tidak secara otomatis mengubah catatan absensi.
            </div>

        </div>
    </section>

@endif

{{-- Alasan mahasiswa --}}
<section class="card border-0 shadow-sm mb-4">

    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Alasan Pengajuan</h2>
    </div>

    <div class="card-body">
        <p class="mb-0" style="white-space: pre-line">{{ $attendanceRequest->reason }}</p>
    </div>

</section>

{{-- Bukti pendukung --}}
<section class="card border-0 shadow-sm mb-4">

    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Bukti Pendukung</h2>
    </div>

    <div class="card-body">

        @if ($attendanceRequest->evidence_path)

            <p class="mb-2">
                <strong>Nama file:</strong>
                {{ $attendanceRequest->evidence_original_name ?? 'Bukti pengajuan' }}
            </p>

            <p class="small text-secondary">
                Ukuran:
                {{ $attendanceRequest->evidence_size_bytes
                    ? number_format($attendanceRequest->evidence_size_bytes / 1024, 2).' KB'
                    : 'Tidak diketahui' }}
            </p>

            <a href="{{ route('dashboard.supervisor.attendance-requests.evidence', [
                'attendanceRequestId' => $attendanceRequest->id
            ]) }}"
               class="btn btn-outline-primary btn-sm">
                Unduh Bukti Pendukung
            </a>

        @else

            <p class="text-secondary mb-0">
                Mahasiswa tidak melampirkan bukti pendukung.
            </p>

        @endif

    </div>

</section>

{{-- Form keputusan --}}
@if ($attendanceRequest->status === 'pending')

    <section class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">
            <h2 class="h5 fw-bold mb-0">Keputusan Pengawas Bidang</h2>
        </div>

        <div class="card-body">

            <p class="text-secondary small">
                Periksa alasan serta bukti pendukung sebelum memberikan keputusan.
                Jika menolak pengajuan, Anda wajib memberikan alasan penolakan.
            </p>

            <form method="POST"
                  action="{{ route('dashboard.supervisor.attendance-requests.decide', [
                      'attendanceRequestId' => $attendanceRequest->id
                  ]) }}">

                @csrf

                <div class="mb-3">
                    <label for="decision" class="form-label fw-semibold">
                        Keputusan
                    </label>

                    <select name="decision"
                            id="decision"
                            class="form-select"
                            required>

                        <option value="">Pilih keputusan</option>

                        <option value="approved">
                            Setujui Pengajuan
                        </option>

                        <option value="rejected">
                            Tolak Pengajuan
                        </option>

                    </select>
                </div>

                <div class="mb-3">
                    <label for="reviewer_note" class="form-label fw-semibold">
                        Catatan Pengawas
                    </label>

                    <textarea name="reviewer_note"
                              id="reviewer_note"
                              class="form-control"
                              rows="4"
                              maxlength="2000"
                              placeholder="Berikan catatan atau alasan penolakan...">{{ old('reviewer_note') }}</textarea>

                    <div class="form-text">
                        Wajib diisi apabila pengajuan ditolak.
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    Simpan Keputusan
                </button>

            </form>

        </div>
    </section>

@else

    {{-- Informasi keputusan yang sudah diberikan --}}
    <section class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">
            <h2 class="h5 fw-bold mb-0">Hasil Pemeriksaan</h2>
        </div>

        <div class="card-body">

            <p>
                <strong>Keputusan:</strong>
                {{ $statusLabels[$attendanceRequest->status] ?? $attendanceRequest->status }}
            </p>

            <p>
                <strong>Pengawas:</strong>
                {{ $attendanceRequest->reviewer?->name ?? '—' }}
            </p>

            <p>
                <strong>Waktu pemeriksaan:</strong>
                {{ $attendanceRequest->reviewed_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }}
            </p>

            <p class="mb-0">
                <strong>Catatan:</strong><br>
                {{ $attendanceRequest->reviewer_note ?: 'Tidak ada catatan.' }}
            </p>

        </div>

    </section>

@endif

@endsection
