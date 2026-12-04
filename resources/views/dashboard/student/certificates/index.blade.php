@extends('layouts.student')

@section('title', 'Sertifikat Magang')

@section('content')
    <div class="mb-4">
        <p class="text-primary fw-semibold mb-1">Layanan Mahasiswa</p>
        <h1 class="h3 fw-bold mb-1">Sertifikat Magang</h1>
        <p class="text-secondary mb-0">
            Unduh sertifikat magang digital dalam format PDF setelah periode selesai dan diterbitkan oleh Admin.
        </p>
    </div>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h2 class="h5 fw-bold mb-0">Daftar Periode &amp; Status Sertifikat</h2>
        </div>

        @if ($internships->isEmpty())
            <div class="card-body p-4 text-secondary">
                Belum ada periode magang yang terhubung ke akun Anda.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Unit Penempatan</th>
                            <th>Institusi</th>
                            <th>Periode Magang</th>
                            <th>Status Periode</th>
                            <th>Status Sertifikat</th>
                            <th class="pe-3 text-end">Unduhan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($internships as $internship)
                            @php
                                $periodStatus = $internship->currentStatus();
                                $statusInfo = config('internships.statuses.'.$periodStatus);
                                $eligibility = $internship->getAttribute('certificate_eligibility');
                                $certificate = $internship->activeCertificate;
                            @endphp
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $internship->unit_name ?? 'Belum ditentukan' }}</td>
                                <td>{{ $internship->application?->institution_name ?? '—' }}</td>
                                <td>{{ $internship->start_date->format('d/m/Y') }} – {{ $internship->end_date->format('d/m/Y') }}</td>
                                <td>
                                    <span class="badge {{ $statusInfo['badge_class'] }}">
                                        {{ $statusInfo['label'] }}
                                    </span>
                                </td>
                                <td>
                                    @if ($certificate !== null && $periodStatus === 'completed')
                                        <span class="badge text-bg-success">Tersedia</span>
                                        <div class="small text-secondary">{{ $certificate->certificate_number }}</div>
                                    @elseif ($periodStatus !== 'completed')
                                        <span class="badge text-bg-secondary">Periode Belum Selesai</span>
                                    @elseif (! $eligibility['eligible'])
                                        <span class="badge text-bg-warning">Menunggu Kelengkapan / Penilaian</span>
                                    @else
                                        <span class="badge text-bg-info">Menunggu Penerbitan Admin</span>
                                    @endif
                                </td>
                                <td class="pe-3 text-end">
                                    @if ($certificate !== null && $periodStatus === 'completed')
                                        <a href="{{ route('dashboard.student.certificates.download', $internship->id) }}"
                                           class="btn btn-sm btn-primary">
                                            Unduh PDF
                                        </a>
                                    @else
                                        <span class="text-secondary small">Belum tersedia</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
