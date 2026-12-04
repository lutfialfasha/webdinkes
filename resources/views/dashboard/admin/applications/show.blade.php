@extends('layouts.admin')

@section('title', 'Detail Pendaftaran')

@section('content')
    @php
        $statusCode = $internApplication->status;
        $statusClass = match ($statusCode) {
            config('intern-applications.codes.pending') => 'text-bg-warning',
            config('intern-applications.codes.accepted') => 'text-bg-success',
            config('intern-applications.codes.rejected') => 'text-bg-danger',
            default => 'text-bg-secondary',
        };
        $isPending = $statusCode === config('intern-applications.codes.pending');
    @endphp

    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <p class="text-primary fw-semibold mb-1">Pendaftaran #{{ $internApplication->id }}</p>
            <h1 class="h3 mb-2">{{ $internApplication->applicant_name }}</h1>
            <span class="badge {{ $statusClass }}">{{ $statusLabels[$statusCode] ?? 'Status tidak dikenal' }}</span>
        </div>
        <a href="{{ route('dashboard.admin.applications.index') }}" class="btn btn-outline-primary">Kembali ke daftar</a>
    </div>

    @if ($statusCode === config('intern-applications.codes.accepted'))
        @if ($studentRole !== null && $internApplication->applicant?->role === $studentRole)
            @if ($internApplication->applicant->is_active)
                <div class="alert alert-success" role="status">Akun mahasiswa telah aktif.</div>
            @else
                <div class="alert alert-warning" role="status">Akun mahasiswa telah dibuat dan belum aktif. Tautan aktivasi berlaku {{ config('auth.passwords.users.expire') }} menit.</div>
                <form method="POST" action="{{ route('dashboard.admin.applications.activation.resend', $internApplication) }}" class="mb-4">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">Kirim ulang tautan aktivasi</button>
                </form>
            @endif
        @else
            <div class="alert alert-secondary" role="status">Pendaftaran ini telah diterima sebelum provisioning akun diterapkan. Akun lama tidak dibuat otomatis.</div>
        @endif
    @endif

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <section class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h2 class="h5 mb-0">Informasi calon peserta</h2>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Nama</dt>
                        <dd class="col-sm-8">{{ $internApplication->applicant_name }}</dd>
                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8">{{ $internApplication->applicant_email ?? '—' }}</dd>
                        <dt class="col-sm-4">Nomor telepon</dt>
                        <dd class="col-sm-8">{{ $internApplication->applicant_phone ?? '—' }}</dd>
                        <dt class="col-sm-4">Instansi/sekolah</dt>
                        <dd class="col-sm-8">{{ $internApplication->institution_name ?? '—' }}</dd>
                        <dt class="col-sm-4">Diajukan</dt>
                        <dd class="col-sm-8">{{ $internApplication->submitted_at?->format('d M Y H:i') ?? '—' }}</dd>
                        <dt class="col-sm-4">Akun terkait</dt>
                        <dd class="col-sm-8">
                            @if ($studentRole !== null && $internApplication->applicant?->role === $studentRole)
                                {{ $internApplication->applicant->name }} <span class="badge {{ $internApplication->applicant->is_active ? 'text-bg-success' : 'text-bg-warning' }}">{{ $internApplication->applicant->is_active ? 'Aktif' : 'Menunggu aktivasi' }}</span>
                            @else
                                Belum ada akun mahasiswa
                            @endif
                        </dd>
                    </dl>
                </div>
            </section>

            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h5 mb-0">Dokumen persyaratan</h2>
                </div>
                @if ($internApplication->documents->isEmpty())
                    <div class="card-body text-body-secondary">Belum ada dokumen yang tercatat untuk pendaftaran ini.</div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Dokumen</th>
                                    <th scope="col">Informasi file</th>
                                    <th scope="col" class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($internApplication->documents as $document)
                                    <tr>
                                        <td>
                                            <span class="d-block fw-medium">{{ $document->document_type }}</span>
                                            <span class="small text-body-secondary">{{ $document->original_filename }}</span>
                                        </td>
                                        <td>
                                            <span class="d-block">{{ $document->mime_type }}</span>
                                            <span class="small text-body-secondary">{{ number_format($document->file_size_bytes / 1024, 1) }} KB · {{ $document->uploaded_at?->format('d M Y H:i') ?? '—' }}</span>
                                        </td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-outline-primary" href="{{ route('dashboard.admin.applications.documents.download', ['internApplication' => $internApplication, 'document' => $document]) }}">Unduh</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <div class="col-12 col-xl-5">
            <section class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h2 class="h5 mb-0">Keputusan verifikasi</h2>
                </div>
                <div class="card-body">
                    <dl class="row mb-3">
                        <dt class="col-sm-5">Waktu keputusan</dt>
                        <dd class="col-sm-7">{{ $internApplication->decided_at?->format('d M Y H:i') ?? 'Belum diputuskan' }}</dd>
                        <dt class="col-sm-5">Diputuskan oleh</dt>
                        <dd class="col-sm-7">{{ $internApplication->decidedBy?->name ?? '—' }}</dd>
                        <dt class="col-sm-5">Catatan</dt>
                        <dd class="col-sm-7">{{ $internApplication->decision_note ?? '—' }}</dd>
                    </dl>

                    @if ($isPending)
                        <p class="small text-body-secondary">Keputusan tidak dapat diubah setelah disimpan.</p>
                        <form method="POST" action="{{ route('dashboard.admin.applications.decide', $internApplication) }}" class="mb-3">
                            @csrf
                            <input type="hidden" name="decision" value="{{ config('intern-applications.codes.accepted') }}">
                            <label for="acceptDecisionNote" class="form-label">Catatan keputusan <span class="text-body-secondary">(opsional)</span></label>
                            <textarea id="acceptDecisionNote" name="decision_note" rows="3" maxlength="5000" class="form-control mb-3" placeholder="Tambahkan catatan untuk keputusan"></textarea>
                            <button type="submit" class="btn btn-success w-100">Terima pendaftaran</button>
                        </form>
                        <form method="POST" action="{{ route('dashboard.admin.applications.decide', $internApplication) }}">
                            @csrf
                            <input type="hidden" name="decision" value="{{ config('intern-applications.codes.rejected') }}">
                            <label for="rejectDecisionNote" class="form-label">Catatan keputusan <span class="text-body-secondary">(opsional)</span></label>
                            <textarea id="rejectDecisionNote" name="decision_note" rows="3" maxlength="5000" class="form-control mb-3" placeholder="Tambahkan catatan untuk keputusan"></textarea>
                            <button type="submit" class="btn btn-outline-danger w-100">Tolak pendaftaran</button>
                        </form>
                    @else
                        <div class="alert alert-secondary mb-0" role="status">Pendaftaran ini sudah diputuskan. Perubahan keputusan belum tersedia.</div>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
