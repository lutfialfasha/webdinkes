@extends('layouts.student')

@section('title', 'Detail Laporan Harian')

@section('content')

@php
    $statusInfo = match ($dailyReport->status) {
        'pending_review' => [
            'label' => 'Menunggu Pemeriksaan',
            'class' => 'text-bg-warning',
        ],
        'revision_requested' => [
            'label' => 'Perlu Revisi',
            'class' => 'text-bg-danger',
        ],
        'approved' => [
            'label' => 'Disetujui',
            'class' => 'text-bg-success',
        ],
        default => [
            'label' => ucfirst(str_replace('_', ' ', $dailyReport->status)),
            'class' => 'text-bg-secondary',
        ],
    };
@endphp

<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">
        Aktivitas Magang
    </p>

    <h1 class="h3 fw-bold mb-1">
        Detail Laporan Harian
    </h1>

    <p class="text-secondary mb-0">
        Lihat rincian kegiatan, lampiran, dan hasil pemeriksaan laporan Anda.
    </p>
</div>

<div class="mb-3">
    <a href="{{ route('dashboard.student.daily-reports.index') }}"
       class="btn btn-outline-secondary btn-sm">
        &larr; Kembali ke Riwayat Laporan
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
                    <strong>Tanggal Kegiatan:</strong>
                    {{ $dailyReport->report_date->format('d/m/Y') }}
                </p>

                <p class="mb-1">
                    <strong>Unit Penempatan:</strong>
                    {{ $dailyReport->internship->unit_name ?? 'Belum ditentukan' }}
                </p>

                <p class="mb-0">
                    <strong>Jumlah Versi:</strong>
                    {{ $dailyReport->versions->count() }}
                </p>
            </div>

            <span class="badge fs-6 {{ $statusInfo['class'] }}">
                {{ $statusInfo['label'] }}
            </span>

        </div>

        {{-- Informasi apabila laporan perlu revisi --}}
        @if ($dailyReport->status === 'revision_requested')

            <div class="alert alert-warning mt-4 mb-0">
                <strong>Laporan Memerlukan Revisi</strong>

                <p class="mb-3 mt-2">
                    Pengawas Bidang meminta Anda memperbaiki laporan ini.
                    Silakan baca catatan pemeriksaan pada versi terakhir.
                </p>

                <a href="{{ route('dashboard.student.daily-reports.create', [
                    'daily_report_id' => $dailyReport->id,
                ]) }}"
                   class="btn btn-warning">
                    Perbaiki Laporan
                </a>
            </div>

        @elseif ($dailyReport->status === 'pending_review')

            <div class="alert alert-info mt-4 mb-0">
                Laporan sedang menunggu pemeriksaan Pengawas Bidang.
            </div>

        @elseif ($dailyReport->status === 'approved')

            <div class="alert alert-success mt-4 mb-0">
                Laporan harian telah disetujui. Riwayat laporan tetap dapat dilihat.
            </div>

        @endif

    </div>
</section>

{{-- Riwayat versi laporan --}}
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h5 fw-bold mb-0">
        Riwayat Versi Laporan
    </h2>

    <span class="badge text-bg-secondary">
        {{ $dailyReport->versions->count() }} Versi
    </span>
</div>

@foreach ($dailyReport->versions as $version)

    @php
        $review = $version->reviews->first();

        $reviewInfo = match ($review?->decision) {
            'approved' => [
                'label' => 'Disetujui',
                'class' => 'text-bg-success',
            ],
            'revision_requested' => [
                'label' => 'Perlu Revisi',
                'class' => 'text-bg-danger',
            ],
            default => [
                'label' => 'Menunggu Pemeriksaan',
                'class' => 'text-bg-warning',
            ],
        };
    @endphp

    <section class="card border-0 shadow-sm mb-3">

        <div class="card-header bg-white py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">

                <h3 class="h6 fw-bold mb-0">
                    Versi {{ $version->version_number }}
                </h3>

                <span class="badge {{ $reviewInfo['class'] }}">
                    {{ $reviewInfo['label'] }}
                </span>

            </div>
        </div>

        <div class="card-body p-4">

            <p class="small text-secondary mb-3">
                Dikirim pada
                {{ $version->submitted_at
                    ->timezone(config('app.timezone'))
                    ->format('d/m/Y H:i') }} WITA
            </p>

            {{-- Rincian kegiatan --}}
            <h4 class="h6 fw-semibold">
                Rincian Kegiatan
            </h4>

            <div class="border rounded p-3 bg-body-tertiary mb-4"
                 style="white-space: pre-wrap;">{{ $version->activity_description }}</div>

            {{-- Lampiran --}}
            <h4 class="h6 fw-semibold mb-3">
                Lampiran Dokumentasi
            </h4>

            @if ($version->attachments->isEmpty())

                <p class="text-secondary mb-4">
                    Tidak ada lampiran pada versi ini.
                </p>

            @else

                <div class="list-group mb-4">

                    @foreach ($version->attachments as $attachment)

                        <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">

                            <div>
                                <span class="fw-semibold">
                                    {{ $attachment->original_filename }}
                                </span>

                                <small class="d-block text-secondary">
                                    {{ number_format(
                                        $attachment->file_size_bytes / 1024,
                                        1
                                    ) }} KB
                                </small>
                            </div>

                            <a href="{{ route(
                                'dashboard.student.daily-reports.attachments.download',
                                [
                                    'dailyReportId' => $dailyReport->id,
                                    'attachmentId' => $attachment->id,
                                ]
                            ) }}"
                               class="btn btn-sm btn-outline-primary">
                                Unduh
                            </a>

                        </div>

                    @endforeach

                </div>

            @endif

            {{-- Hasil pemeriksaan --}}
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
                        {{ $reviewInfo['label'] }}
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

@endforeach

@endsection