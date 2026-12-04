
@extends('layouts.supervisor')

@section('title', 'Detail Mahasiswa Bimbingan')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <p class="text-primary fw-semibold mb-1">Pengawas Bidang</p>
        <h1 class="h3 fw-bold mb-1">Detail Mahasiswa Bimbingan</h1>
        <p class="text-secondary mb-0">
            Informasi periode magang, riwayat absensi, dan laporan kegiatan.
        </p>
    </div>

    <a href="{{ route('dashboard.supervisor') }}"
       class="btn btn-outline-primary">
        Kembali ke Dashboard
    </a>
</div>

{{-- IDENTITAS MAHASISWA --}}
<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Identitas Mahasiswa</h2>
    </div>

    <div class="card-body">
        <div class="row g-3">

            <div class="col-md-6">
                <div class="text-secondary small">Nama mahasiswa</div>
                <div class="fw-semibold">
                    {{ $internship->student?->name ?? '—' }}
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-secondary small">Email</div>
                <div class="fw-semibold">
                    {{ $internship->student?->email ?? '—' }}
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-secondary small">Institusi pendidikan</div>
                <div class="fw-semibold">
                    {{ $internship->application?->institution_name ?? '—' }}
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-secondary small">Unit penempatan</div>
                <div class="fw-semibold">
                    {{ $internship->unit_name ?? '—' }}
                </div>
            </div>

        </div>
    </div>
</section>

{{-- INFORMASI PERIODE --}}
<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Informasi Periode Magang</h2>
    </div>

    <div class="card-body">
        <div class="row g-3">

            <div class="col-md-6">
                <div class="text-secondary small">Tanggal mulai</div>
                <div class="fw-semibold">
                    {{ $internship->start_date->format('d/m/Y') }}
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-secondary small">Tanggal selesai</div>
                <div class="fw-semibold">
                    {{ $internship->end_date->format('d/m/Y') }}
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-secondary small">Pembimbing Utama</div>
                <div class="fw-semibold">
                    {{ $internship->primarySupervisor?->name ?? '—' }}
                </div>
            </div>

            <div class="col-md-6">
                <div class="text-secondary small">Pengawas Bidang</div>
                <div class="fw-semibold">
                    {{ $internship->fieldSupervisor?->name ?? '—' }}
                </div>
            </div>

        </div>
    </div>
</section>

{{-- RIWAYAT ABSENSI --}}
<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Riwayat Absensi</h2>
        <p class="text-secondary small mb-0">
            Catatan Check-In dan Check-Out mahasiswa.
        </p>
    </div>

    <div class="card-body p-0">

        @if ($attendanceRecords->isEmpty())

            <div class="text-center py-5">
                <h3 class="h6">Belum ada catatan absensi</h3>
                <p class="text-secondary mb-0">
                    Riwayat absensi akan ditampilkan di sini.
                </p>
            </div>

        @else

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Tanggal</th>
                            <th>Check-In</th>
                            <th>Validasi GPS Masuk</th>
                            <th>Check-Out</th>
                            <th>Validasi GPS Pulang</th>
                            <th class="pe-3">Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($attendanceRecords as $record)

                            <tr>
                                <td class="ps-3">
                                    {{ $record->attendance_date?->format('d/m/Y') ?? '—' }}
                                </td>

                                <td>
                                    {{ $record->check_in_at?->format('H:i:s') ?? 'Belum tercatat' }}
                                </td>

                                <td>
                                    @if ($record->check_in_location_validated === true)
                                        <span class="badge bg-success">Valid</span>
                                    @elseif ($record->check_in_location_validated === false)
                                        <span class="badge bg-danger">Tidak valid</span>
                                    @else
                                        <span class="badge bg-secondary">Belum tersedia</span>
                                    @endif
                                </td>

                                <td>
                                    {{ $record->check_out_at?->format('H:i:s') ?? 'Belum tercatat' }}
                                </td>

                                <td>
                                    @if ($record->check_out_location_validated === true)
                                        <span class="badge bg-success">Valid</span>
                                    @elseif ($record->check_out_location_validated === false)
                                        <span class="badge bg-danger">Tidak valid</span>
                                    @else
                                        <span class="badge bg-secondary">Belum tersedia</span>
                                    @endif
                                </td>

                                <td class="pe-3">
                                    {{ \Illuminate\Support\Str::headline($record->status) }}
                                </td>
                            </tr>

                        @endforeach
                    </tbody>

                </table>
            </div>

        @endif

    </div>

    @if ($attendanceRecords->hasPages())
        <div class="card-footer bg-white">
            {{ $attendanceRecords->links('pagination::bootstrap-5') }}
        </div>
    @endif
</section>

{{-- LAPORAN HARIAN --}}
<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Laporan Harian Mahasiswa</h2>
        <p class="text-secondary small mb-0">
            Daftar laporan kegiatan dan versi terakhir yang dikirim mahasiswa.
        </p>
    </div>

    <div class="card-body p-0">

        @if ($dailyReports->isEmpty())

            <div class="text-center py-5">
                <h3 class="h6">Belum ada laporan harian</h3>
                <p class="text-secondary mb-0">
                    Laporan kegiatan mahasiswa akan ditampilkan di sini.
                </p>
            </div>

        @else

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Tanggal laporan</th>
                            <th>Status</th>
                            <th>Versi</th>
                            <th class="pe-3">Kegiatan terakhir</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($dailyReports as $report)

                            @php
                                $latestVersion = $report->versions->first();
                            @endphp

                            <tr>
                                <td class="ps-3">
                                    {{ $report->report_date->format('d/m/Y') }}
                                </td>

                                <td>
                                    {{ \Illuminate\Support\Str::headline($report->status) }}
                                </td>

                                <td>
                                    {{ $report->versions->count() }}
                                </td>

                                <td class="pe-3">
                                    @if ($latestVersion)
                                        <div class="fw-semibold">
                                            Versi {{ $latestVersion->version_number }}
                                        </div>
                                        <div class="small text-secondary">
                                            {{ \Illuminate\Support\Str::limit($latestVersion->activity_description, 180) }}
                                        </div>
                                        <div class="small text-secondary">
                                            Dikirim:
                                            {{ \Illuminate\Support\Carbon::parse($latestVersion->submitted_at)->format('d/m/Y H:i') }}
                                        </div>
                                    @else
                                        Belum ada versi laporan.
                                    @endif
                                </td>
                            </tr>

                        @endforeach
                    </tbody>

                </table>
            </div>

        @endif

    </div>

    @if ($dailyReports->hasPages())
        <div class="card-footer bg-white">
            {{ $dailyReports->links('pagination::bootstrap-5') }}
        </div>
    @endif
</section>

@endsection
