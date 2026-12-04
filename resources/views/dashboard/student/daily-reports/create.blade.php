@extends('layouts.student')

@section('title', $dailyReport ? 'Revisi Laporan Harian' : 'Buat Laporan Harian')

@section('content')

<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">
        Aktivitas Magang
    </p>

    <h1 class="h3 fw-bold mb-1">
        {{ $dailyReport ? 'Revisi Laporan Harian' : 'Buat Laporan Harian' }}
    </h1>

    <p class="text-secondary mb-0">
        Dokumentasikan seluruh kegiatan magang yang Anda lakukan dalam satu hari.
    </p>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Laporan belum berhasil dikirim.</strong>

        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $latestVersion = $dailyReport?->versions->first();
@endphp

<section class="card border-0 shadow-sm">

    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-1">
            {{ $dailyReport ? 'Formulir Revisi' : 'Formulir Laporan Harian' }}
        </h2>

        <p class="text-secondary small mb-0">
            Isi informasi kegiatan dan lampirkan dokumentasi pendukung.
        </p>
    </div>

    <div class="card-body p-4">

        @if ($dailyReport)

            <div class="alert alert-warning mb-4">
                <strong>Laporan Memerlukan Revisi</strong>

                <p class="mb-0 mt-2">
                    Laporan tanggal
                    {{ $dailyReport->report_date->format('d/m/Y') }}
                    diminta untuk diperbaiki oleh Pengawas Bidang.
                    Pengiriman ini akan disimpan sebagai versi baru.
                </p>
            </div>

        @endif

        {{-- Ketentuan laporan harian --}}
        <div class="alert alert-info border-0 mb-4">

            <h2 class="h6 fw-bold">
                Penting: Ketentuan Laporan Harian
            </h2>

            <p class="mb-2">
                Satu laporan harian digunakan untuk merangkum
                <strong>seluruh kegiatan yang Anda kerjakan dalam satu hari</strong>,
                bukan membuat laporan terpisah setiap kali menyelesaikan satu pekerjaan.
            </p>

            <p class="mb-2">
                Gabungkan seluruh kegiatan pada hari tersebut dalam satu uraian.
                Anda dapat melampirkan beberapa foto atau dokumen sebagai bukti pendukung.
            </p>

            <p class="mb-0 fw-semibold">
                Jangan mengirim laporan baru untuk setiap pekerjaan.
                Apabila diminta revisi, perbaiki laporan yang sama melalui fitur revisi.
            </p>

        </div>

        <form method="POST"
              action="{{ route('dashboard.student.daily-reports.store') }}"
              enctype="multipart/form-data">

            @csrf

            @if ($dailyReport)
                <input type="hidden"
                       name="daily_report_id"
                       value="{{ $dailyReport->id }}">
            @endif

            {{-- Tanggal kegiatan --}}
            <div class="mb-4">

                <label for="report_date" class="form-label fw-semibold">
                    Tanggal Kegiatan
                </label>

                <input type="date"
                       id="report_date"
                       name="report_date"
                       class="form-control"
                       value="{{ old(
                           'report_date',
                           $dailyReport?->report_date->format('Y-m-d')
                               ?? now(config('app.timezone'))->toDateString()
                       ) }}"
                       max="{{ now(config('app.timezone'))->toDateString() }}"
                       @readonly($dailyReport !== null)
                       required>

                <div class="form-text">
                    Tanggal harus berada dalam periode magang Anda.
                </div>

            </div>

            {{-- Rincian kegiatan --}}
            <div class="mb-4">

                <label for="activity_description" class="form-label fw-semibold">
                    Rincian Kegiatan Harian
                </label>

                <textarea id="activity_description"
                          name="activity_description"
                          class="form-control"
                          rows="8"
                          minlength="20"
                          maxlength="10000"
                          placeholder="Jelaskan seluruh kegiatan yang dilakukan, hasil pekerjaan, dan kendala jika ada..."
                          required>{{ old(
                              'activity_description',
                              $latestVersion?->activity_description ?? ''
                          ) }}</textarea>

                <div class="form-text">
                    Tuliskan beberapa kegiatan dalam satu laporan secara berurutan.
                    Minimal 20 karakter dan maksimal 10.000 karakter.
                </div>

            </div>

            {{-- Lampiran dokumentasi --}}
            <div class="mb-4">

                <label for="attachments" class="form-label fw-semibold">
                    Lampiran Dokumentasi
                </label>

                <input type="file"
                       id="attachments"
                       name="attachments[]"
                       class="form-control"
                       accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                       multiple>

                <div class="form-text">
                    Format yang diperbolehkan: PDF, Word, Excel, JPG, JPEG, dan PNG.
                    Ukuran maksimal 5 MB per file. Anda dapat memilih beberapa file sekaligus.
                </div>

            </div>

            <hr class="my-4">

            <div class="d-flex flex-wrap gap-2">

                <button type="submit" class="btn btn-primary">
                    {{ $dailyReport ? 'Kirim Revisi' : 'Kirim Laporan' }}
                </button>

                <a href="{{ $dailyReport
                    ? route('dashboard.student.daily-reports.show', $dailyReport->id)
                    : route('dashboard.student.daily-reports.index') }}"
                   class="btn btn-outline-secondary">
                    Batal
                </a>

            </div>

        </form>

    </div>

</section>

@endsection