@extends('layouts.admin')

@section('title', 'Sertifikat Magang')

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <p class="text-primary fw-semibold mb-1">Administrasi Magang</p>
            <h1 class="h3 mb-1">Sertifikat Magang</h1>
            <p class="text-body-secondary mb-0">Pantau kelayakan, terbitkan, dan unduh sertifikat magang mahasiswa.</p>
        </div>
        <a href="{{ route('dashboard.admin.certificates.settings') }}" class="btn btn-outline-primary">
            Pengaturan Sertifikat
        </a>
    </div>

    @if (blank($settings->signer_name) || blank($settings->signer_title))
        <div class="alert alert-warning" role="alert">
            <strong>Pengaturan penandatangan belum lengkap.</strong>
            Silakan isi nama dan jabatan penandatangan resmi melalui
            <a href="{{ route('dashboard.admin.certificates.settings') }}" class="alert-link">Pengaturan Sertifikat</a>
            sebelum menerbitkan sertifikat.
        </div>
    @endif

    <section class="card border-0 shadow-sm">
        @if ($internships->isEmpty())
            <div class="card-body py-5 text-center">
                <p class="h5">Belum ada periode magang.</p>
                <p class="text-body-secondary mb-0">Data periode magang akan muncul di sini.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle text-nowrap mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Mahasiswa</th>
                            <th scope="col">Institusi</th>
                            <th scope="col">Unit/bidang</th>
                            <th scope="col">Periode</th>
                            <th scope="col">Status Periode</th>
                            <th scope="col">Nilai Akhir</th>
                            <th scope="col">Status Sertifikat</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($internships as $internship)
                            @php
                                $periodStatus = $internship->currentStatus();
                                $eligibility = $internship->getAttribute('certificate_eligibility');
                                $activeCertificate = $internship->activeCertificate;
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $internship->student?->name ?? '—' }}</div>
                                    <small class="text-body-secondary">{{ $internship->student?->email ?? '—' }}</small>
                                </td>
                                <td>{{ $internship->application?->institution_name ?? '—' }}</td>
                                <td>{{ $internship->unit_name ?? '—' }}</td>
                                <td>
                                    {{ $internship->start_date?->format('d/m/Y') }} – {{ $internship->end_date?->format('d/m/Y') }}
                                </td>
                                <td>
                                    <span class="badge {{ config('internships.statuses.'.$periodStatus.'.badge_class') }}">
                                        {{ config('internships.statuses.'.$periodStatus.'.label') }}
                                    </span>
                                </td>
                                <td>
                                    @if ($internship->evaluation?->status === 'submitted')
                                        <span class="badge text-bg-success">
                                            {{ number_format((float) $internship->evaluation->final_score, 2, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="text-body-secondary">Belum selesai</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($activeCertificate !== null)
                                        <span class="badge text-bg-success">Terbit</span>
                                        <div class="small text-body-secondary">{{ $activeCertificate->certificate_number }}</div>
                                    @elseif ($eligibility['eligible'])
                                        <span class="badge text-bg-primary">Siap Diterbitkan</span>
                                    @else
                                        <span class="badge text-bg-secondary">Belum Memenuhi Syarat</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        @if ($activeCertificate !== null)
                                            <a href="{{ route('dashboard.admin.certificates.download', $activeCertificate) }}"
                                               class="btn btn-sm btn-success">
                                                Unduh PDF
                                            </a>
                                        @endif
                                        <a href="{{ route('dashboard.admin.internships.show', $internship) }}"
                                           class="btn btn-sm btn-outline-primary">
                                            Kelola di Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-white">
                {{ $internships->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </section>
@endsection
