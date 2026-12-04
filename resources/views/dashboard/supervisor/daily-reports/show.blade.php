@extends('layouts.supervisor')

@section('title', 'Detail Laporan Harian')

@section('content')

@php
    $statusLabels = [
        'pending_review' => 'Menunggu Pemeriksaan',
        'approved' => 'Disetujui',
        'revision_requested' => 'Perlu Revisi',
    ];

    $statusClasses = [
        'pending_review' => 'text-bg-warning',
        'approved' => 'text-bg-success',
        'revision_requested' => 'text-bg-danger',
    ];

    $latestVersion = $dailyReport->versions->first();

    $canReview = $dailyReport->status === 'pending_review'
        && $latestVersion !== null
        && $latestVersion->reviews->isEmpty();
@endphp

<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">
        Area Pengawas Bidang
    </p>

    <h1 class="h3 fw-bold mb-1">
        Detail Laporan Harian
    </h1>

    <p class="text-secondary mb-0">
        Periksa rincian kegiatan dan dokumentasi mahasiswa.
    </p>
</div>

<div class="mb-3">
    <a href="{{ route('dashboard.supervisor.daily-reports.index') }}"
       class="btn btn-outline-secondary btn-sm">
        &larr; Kembali ke Daftar Laporan
    </a>
</div>

{{-- Informasi utama laporan --}}
<section class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">

        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">

            <div>
                <h2 class="h5 fw-bold mb-3">
                    Informasi Laporan
                </h2>

                <p class="mb-1">
                    <strong>Mahasiswa:</strong>
                    {{ $dailyReport->internship?->student?->name ?? '—' }}
                </p>

                <p class="mb-1">
                    <strong>Email:</strong>
                    {{ $dailyReport->internship?->student?->email ?? '—' }}
                </p>

                <p class="mb-1">
                    <strong>Tanggal Kegiatan:</strong>
                    {{ $dailyReport->report_date->format('d/m/Y') }}
                </p>

                <p class="mb-1">
                    <strong>Unit Penempatan:</strong>
                    {{ $dailyReport->internship?->unit_name ?? '—' }}
                </p>

                <p class="mb-0">
                    <strong>Jumlah Versi:</strong>
                    {{ $dailyReport->versions->count() }}
                </p>
            </div>

            <span class="badge fs-6 {{ $statusClasses[$dailyReport->status] ?? 'text-bg-secondary' }}">
                {{ $statusLabels[$dailyReport->status] ?? $dailyReport->status }}
            </span>

        </div>

    </div>
</section>

{{-- Riwayat seluruh versi --}}
<h2 class="h5 fw-bold mb-3">Riwayat Versi Laporan</h2>

@forelse ($dailyReport->versions as $version)

    @php
        $review = $version->reviews->first();

        $reviewLabel = match ($review?->decision) {
            'approved' => 'Disetujui',
            'revision_requested' => 'Perlu Revisi',
            default => 'Menunggu Pemeriksaan',
        };

        $reviewClass = match ($review?->decision) {
            'approved' => 'text-bg-success',
            'revision_requested' => 'text-bg-danger',
            default => 'text-bg-warning',
        };
    @endphp

    <section class="card border-0 shadow-sm mb-3">

        <div class="card-body p-4">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">

                <h3 class="h6 fw-bold mb-0">
                    Versi {{ $version->version_number }}
                </h3>

                <span class="badge {{ $reviewClass }}">
                    {{ $reviewLabel }}
                </span>

            </div>

            <p class="small text-secondary mb-3">
                Dikirim oleh {{ $version->author->name }}
                pada
                {{ $version->submitted_at
                    ->timezone(config('app.timezone'))
                    ->format('d/m/Y H:i') }} WITA
            </p>

            <h4 class="h6 fw-semibold">
                Rincian Kegiatan
            </h4>

            <div class="border rounded p-3 bg-body-tertiary mb-4"
                 style="white-space: pre-wrap;">{{ $version->activity_description }}</div>

                    <h4 class="h6 fw-semibold mb-3">
            Lampiran Dokumentasi
        </h4>

        @if ($version->attachments->isEmpty())

            <p class="text-secondary mb-4">
                Tidak ada lampiran pada versi ini.
            </p>

        @else

            <div class="row g-3 mb-4">

                @foreach ($version->attachments as $attachment)

                    @php
                        $isImage = in_array(
                            strtolower((string) $attachment->mime_type),
                            ['image/jpeg', 'image/png'],
                            true
                        );

                        $previewUrl = route(
                            'dashboard.supervisor.daily-reports.attachments.preview',
                            [
                                'dailyReportId' => $dailyReport->id,
                                'attachmentId' => $attachment->id,
                            ]
                        );

                        $downloadUrl = route(
                            'dashboard.supervisor.daily-reports.attachments.download',
                            [
                                'dailyReportId' => $dailyReport->id,
                                'attachmentId' => $attachment->id,
                            ]
                        );
                    @endphp

                    <div class="{{ $isImage ? 'col-12 col-md-6' : 'col-12' }}">

                        <div class="card h-100">

                            <div class="card-body">

                                @if ($isImage)

                                    <a href="{{ $previewUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer">

                                        <img
                                            src="{{ $previewUrl }}"
                                            alt="{{ $attachment->original_filename }}"
                                            class="img-fluid rounded border mb-3"
                                            loading="lazy"
                                            style="width: 100%; max-height: 380px; object-fit: contain;"
                                        >

                                    </a>

                                    <span class="badge text-bg-success mb-2">
                                        Pratinjau Foto
                                    </span>

                                @else

                                    <span class="badge text-bg-primary mb-2">
                                        Dokumen
                                    </span>

                                @endif

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">

                                    <div>
                                        <div class="fw-semibold">
                                            {{ $attachment->original_filename }}
                                        </div>

                                        <small class="text-secondary">
                                            {{ number_format(
                                                $attachment->file_size_bytes / 1024,
                                                1
                                            ) }} KB
                                        </small>
                                    </div>

                                    <a href="{{ $downloadUrl }}"
                                    class="btn btn-sm btn-outline-primary">
                                        Unduh {{ $isImage ? 'Foto' : 'Dokumen' }}
                                    </a>

                                </div>

                            </div>

                        </div>

                    </div>

                @endforeach

            </div>

        @endif

            <h4 class="h6 fw-semibold mb-3">
                Hasil Pemeriksaan
            </h4>

            @if ($review)

                <div class="border rounded p-3">

                    <p class="mb-1">
                        <strong>Pengawas Bidang:</strong>
                        {{ $review->reviewer->name }}
                    </p>

                    <p class="mb-1">
                        <strong>Keputusan:</strong>
                        {{ $reviewLabel }}
                    </p>

                    <p class="mb-1">
                        <strong>Waktu Pemeriksaan:</strong>
                        {{ $review->reviewed_at
                            ->timezone(config('app.timezone'))
                            ->format('d/m/Y H:i') }} WITA
                    </p>

                    <strong>Catatan Pemeriksaan:</strong>

                    <p class="mb-0 mt-1" style="white-space: pre-wrap;">{{ $review->note ?: 'Tidak ada catatan.' }}</p>

                </div>

            @else

                <div class="alert alert-warning mb-0">
                    Versi ini belum diperiksa oleh Pengawas Bidang.
                </div>

            @endif

        </div>

    </section>

@empty

    <div class="alert alert-info">
        Belum ada versi laporan yang dikirim mahasiswa.
    </div>

@endforelse

{{-- Formulir keputusan --}}
@if ($canReview)

    <section class="card border-0 shadow-sm mt-4">

        <div class="card-header bg-white py-3">
            <h2 class="h5 fw-bold mb-1">
                Keputusan Pemeriksaan
            </h2>

            <p class="text-secondary small mb-0">
                Periksa versi terbaru sebelum memberikan keputusan.
            </p>
        </div>

        <div class="card-body p-4">

            <form method="POST"
                  action="{{ route(
                      'dashboard.supervisor.daily-reports.decision',
                      ['dailyReportId' => $dailyReport->id]
                  ) }}">

                @csrf

                <div class="mb-3">
                    <label for="reviewer_note" class="form-label fw-semibold">
                        Catatan Pengawas Bidang
                    </label>

                    <textarea id="reviewer_note"
                              name="reviewer_note"
                              class="form-control"
                              rows="4"
                              maxlength="5000"
                              placeholder="Tuliskan catatan pemeriksaan atau bagian yang harus diperbaiki...">{{ old('reviewer_note') }}</textarea>

                    <div class="form-text">
                        Catatan wajib diisi minimal 10 karakter apabila meminta revisi.
                        Catatan saat menyetujui laporan bersifat opsional.
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">

                    <button type="submit"
                            name="decision"
                            value="approved"
                            class="btn btn-success"
                            onclick="return confirm('Apakah Anda yakin ingin menyetujui laporan versi terbaru ini?')">
                        Setujui Laporan
                    </button>

                    <button type="submit"
                            name="decision"
                            value="revision_requested"
                            class="btn btn-warning"
                            onclick="return confirm('Apakah Anda yakin ingin meminta mahasiswa merevisi laporan ini?')">
                        Minta Revisi
                    </button>

                </div>

            </form>

        </div>

    </section>

@elseif ($dailyReport->status === 'pending_review')

    <div class="alert alert-warning mt-4">
        Tidak ditemukan versi terbaru yang dapat diperiksa.
        Silakan periksa data laporan atau hubungi Admin.
    </div>

@endif

@endsection