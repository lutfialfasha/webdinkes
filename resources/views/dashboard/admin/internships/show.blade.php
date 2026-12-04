@extends('layouts.admin')

@section('title', 'Detail Periode Magang')

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <p class="text-primary fw-semibold mb-1">Periode magang #{{ $internship->id }}</p>
            <h1 class="h3 mb-0">Detail Periode Magang</h1>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('dashboard.admin.internships.edit', $internship) }}" class="btn btn-primary">Ubah periode</a>
            <a href="{{ route('dashboard.admin.internships.index') }}" class="btn btn-outline-primary">Kembali ke daftar</a>
        </div>
    </div>

    <section class="card border-0 shadow-sm">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4">Nama mahasiswa</dt>
                <dd class="col-sm-8">{{ $internship->student?->name ?? '—' }}</dd>
                <dt class="col-sm-4">Email mahasiswa</dt>
                <dd class="col-sm-8">{{ $internship->student?->email ?? '—' }}</dd>
                <dt class="col-sm-4">Institusi/sekolah</dt>
                <dd class="col-sm-8">{{ $internship->application?->institution_name ?? '—' }}</dd>
                <dt class="col-sm-4">Tanggal mulai</dt>
                <dd class="col-sm-8">{{ $internship->start_date?->format('d M Y') ?? '—' }}</dd>
                <dt class="col-sm-4">Tanggal selesai</dt>
                <dd class="col-sm-8">{{ $internship->end_date?->format('d M Y') ?? '—' }}</dd>
                @php
                    $status = $internship->currentStatus();
                @endphp
                <dt class="col-sm-4">Status periode</dt>
                <dd class="col-sm-8"><span class="badge {{ config('internships.statuses.'.$status.'.badge_class') }}">{{ config('internships.statuses.'.$status.'.label') }}</span></dd>
                <dt class="col-sm-4">Unit/bidang penempatan</dt>
                <dd class="col-sm-8">{{ $internship->unit_name ?? '—' }}</dd>
                <dt class="col-sm-4">Pembimbing utama</dt>
                <dd class="col-sm-8">{{ $internship->primarySupervisor?->name ?? '—' }}</dd>
                <dt class="col-sm-4">Pengawas Bidang</dt>
                <dd class="col-sm-8">{{ $internship->fieldSupervisor?->name ?? $internship->field_supervisor_name ?? '—' }}</dd>
            </dl>
        </div>
    </section>

    <section class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Penilaian Akhir Magang</h2>
    </div>

    <div class="card-body">
        @if ($internship->evaluation === null)
            <div class="alert alert-info mb-0">
                Belum ada evaluasi akhir untuk periode magang ini.
            </div>
        @else
            @php
                $evaluation = $internship->evaluation;
            @endphp

            @if ($evaluation->status === 'submitted')
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <div>
                        <div class="text-secondary small">Nilai Akhir</div>
                        <div class="display-6 fw-bold">
                            {{ number_format((float) $evaluation->final_score, 2, ',', '.') }}
                        </div>
                    </div>

                    <span class="badge text-bg-success">Evaluasi Selesai</span>
                </div>
            @else
                <div class="alert alert-warning">
                    Evaluasi masih berupa draf dan belum menjadi nilai akhir resmi.
                </div>
            @endif

            <dl class="row">
                <dt class="col-sm-4">Pengawas Penilai</dt>
                <dd class="col-sm-8">
                    {{ $evaluation->evaluator?->name ?? '—' }}
                </dd>

                <dt class="col-sm-4">Status Evaluasi</dt>
                <dd class="col-sm-8">
                    {{ $evaluation->status === 'submitted' ? 'Telah dikirim' : 'Draf' }}
                </dd>

                @if ($evaluation->submitted_at)
                    <dt class="col-sm-4">Waktu Pengiriman</dt>
                    <dd class="col-sm-8">
                        {{ $evaluation->submitted_at
                            ->timezone(config('app.timezone', 'Asia/Makassar'))
                            ->format('d/m/Y H:i:s') }} WITA
                    </dd>
                @endif
            </dl>

            <h3 class="h6 fw-bold mt-3">Rincian Komponen</h3>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Komponen</th>
                            <th class="text-end">Bobot</th>
                            <th class="text-end">Nilai</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($evaluation->items as $item)
                            <tr>
                                <td>{{ $item->component_name }}</td>
                                <td class="text-end">
                                    {{ number_format((float) $item->weight, 2, ',', '.') }}%
                                </td>
                                <td class="text-end">
                                    {{ number_format((float) $item->score, 2, ',', '.') }}
                                </td>
                                <td>{{ $item->note ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>

    <section class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h2 class="h5 fw-bold mb-0">Sertifikat Magang</h2>
            <a href="{{ route('dashboard.admin.certificates.settings') }}" class="btn btn-sm btn-outline-secondary">
                Pengaturan Sertifikat
            </a>
        </div>

        <div class="card-body">
            @php
                $activeCertificate = $internship->activeCertificate;
                $revokedCertificates = $internship->certificates->where('status', 'revoked');
            @endphp

            @if ($activeCertificate !== null)
                <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <strong>Sertifikat Aktif Tersedia</strong>
                        <div class="small">Nomor: {{ $activeCertificate->certificate_number }}</div>
                    </div>
                    <a href="{{ route('dashboard.admin.certificates.download', $activeCertificate) }}"
                       class="btn btn-success btn-sm">
                        Unduh Sertifikat PDF
                    </a>
                </div>

                <dl class="row mb-4">
                    <dt class="col-sm-4">Nomor Sertifikat</dt>
                    <dd class="col-sm-8">{{ $activeCertificate->certificate_number }}</dd>
                    <dt class="col-sm-4">Diterbitkan Pada</dt>
                    <dd class="col-sm-8">{{ $activeCertificate->issued_at->timezone(config('app.timezone', 'Asia/Makassar'))->format('d/m/Y H:i:s') }} WITA</dd>
                    <dt class="col-sm-4">Penandatangan</dt>
                    <dd class="col-sm-8">{{ $activeCertificate->signer_name }} — {{ $activeCertificate->signer_title }}</dd>
                </dl>

                @if ($certificateEligibility['eligible'])
                    <div class="border rounded p-3">
                        <h3 class="h6 fw-bold mb-2">Terbitkan Ulang Sertifikat</h3>
                        <p class="small text-secondary">
                            Sertifikat aktif saat ini akan dicabut dan diganti dengan nomor sertifikat baru.
                        </p>
                        <form method="POST" action="{{ route('dashboard.admin.certificates.reissue', $internship) }}">
                            @csrf
                            <div class="row g-2 mb-3">
                                <div class="col-12 col-md-4">
                                    <label for="reissue_signer_name" class="form-label small fw-semibold">Nama Penandatangan</label>
                                    <input type="text" id="reissue_signer_name" name="signer_name" class="form-control form-control-sm"
                                           value="{{ old('signer_name', $certificateSettings->signer_name ?: $activeCertificate->signer_name) }}">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="reissue_signer_title" class="form-label small fw-semibold">Jabatan Penandatangan</label>
                                    <input type="text" id="reissue_signer_title" name="signer_title" class="form-control form-control-sm"
                                           value="{{ old('signer_title', $certificateSettings->signer_title ?: $activeCertificate->signer_title) }}">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="reissue_signer_nip" class="form-label small fw-semibold">NIP (Opsional)</label>
                                    <input type="text" id="reissue_signer_nip" name="signer_nip" class="form-control form-control-sm"
                                           value="{{ old('signer_nip', $certificateSettings->signer_nip ?: $activeCertificate->signer_nip) }}">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="revoke_reason" class="form-label small fw-semibold">Alasan Penerbitan Ulang <span class="text-danger">*</span></label>
                                <textarea id="revoke_reason" name="revoke_reason" rows="2" class="form-control form-control-sm" required
                                          placeholder="Contoh: Perbaikan nama atau gelar penandatangan...">{{ old('revoke_reason') }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-warning btn-sm"
                                    onclick="return confirm('Cabut sertifikat aktif dan terbitkan ulang dengan nomor baru?')">
                                Terbitkan Ulang Sertifikat
                            </button>
                        </form>
                    </div>
                @endif
            @elseif (! $certificateEligibility['eligible'])
                <div class="alert alert-info mb-0">
                    <strong>Sertifikat belum dapat diterbitkan:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($certificateEligibility['reasons'] as $reason)
                            <li>{{ $reason }}</li>
                        @endforeach
                    </ul>
                </div>
            @else
                <div class="alert alert-primary border-0">
                    Periode magang memenuhi seluruh syarat penerbitan sertifikat.
                </div>

                <form method="POST" action="{{ route('dashboard.admin.certificates.issue', $internship) }}">
                    @csrf
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-4">
                            <label for="signer_name" class="form-label fw-semibold">Nama Penandatangan <span class="text-danger">*</span></label>
                            <input type="text" id="signer_name" name="signer_name" class="form-control"
                                   value="{{ old('signer_name', $certificateSettings->signer_name) }}"
                                   placeholder="Isi nama pejabat penandatangan" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="signer_title" class="form-label fw-semibold">Jabatan Penandatangan <span class="text-danger">*</span></label>
                            <input type="text" id="signer_title" name="signer_title" class="form-control"
                                   value="{{ old('signer_title', $certificateSettings->signer_title) }}"
                                   placeholder="Contoh: Kepala Dinas Kesehatan" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="signer_nip" class="form-label fw-semibold">NIP (Opsional)</label>
                            <input type="text" id="signer_nip" name="signer_nip" class="form-control"
                                   value="{{ old('signer_nip', $certificateSettings->signer_nip) }}">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        Terbitkan Sertifikat Magang
                    </button>
                </form>
            @endif

            @if ($revokedCertificates->isNotEmpty())
                <h3 class="h6 fw-bold mt-4">Riwayat Sertifikat Dicabut</h3>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Nomor</th>
                                <th>Diterbitkan</th>
                                <th>Dicabut</th>
                                <th>Alasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($revokedCertificates as $revoked)
                                <tr>
                                    <td>{{ $revoked->certificate_number }}</td>
                                    <td>{{ $revoked->issued_at->format('d/m/Y H:i') }}</td>
                                    <td>{{ $revoked->revoked_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td>{{ $revoked->revoke_reason ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection
