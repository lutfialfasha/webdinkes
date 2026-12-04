@extends('layouts.admin')

@section('title', 'Pendaftaran Magang')

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <p class="text-primary fw-semibold mb-1">Verifikasi</p>
            <h1 class="h3 mb-1">Pendaftaran Magang</h1>
            <p class="text-body-secondary mb-0">Cari dan tinjau pendaftaran calon peserta.</p>
        </div>
        <a href="{{ route('dashboard.admin') }}" class="btn btn-outline-primary">Kembali ke dashboard</a>
    </div>

    <section class="card border-0 shadow-sm">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('dashboard.admin.applications.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-6">
                    <label for="q" class="form-label">Cari nama, email, atau instansi</label>
                    <input id="q" name="q" type="search" value="{{ request('q') }}" maxlength="100" class="form-control" placeholder="Nama, email, atau instansi calon peserta">
                </div>
                <div class="col-12 col-sm-8 col-lg-4">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach ($statusLabels as $status => $label)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-sm-2 col-lg-1 d-grid">
                    <button type="submit" class="btn btn-primary">Cari</button>
                </div>
                <div class="col-6 col-sm-2 col-lg-1 d-grid">
                    <a href="{{ route('dashboard.admin.applications.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>

        @if ($applications->isEmpty())
            <div class="card-body py-5 text-center">
                <p class="h5">Tidak ada pendaftaran yang cocok.</p>
                <p class="text-body-secondary mb-0">Ubah kata pencarian atau filter status, atau periksa kembali nanti.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle text-nowrap mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Nomor</th>
                            <th scope="col">Nama calon peserta</th>
                            <th scope="col">Email</th>
                            <th scope="col">Nomor telepon</th>
                            <th scope="col">Instansi/sekolah</th>
                            <th scope="col">Tanggal pengajuan</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($applications as $application)
                            @php
                                $statusClass = match ($application->status) {
                                    config('intern-applications.codes.pending') => 'text-bg-warning',
                                    config('intern-applications.codes.accepted') => 'text-bg-success',
                                    config('intern-applications.codes.rejected') => 'text-bg-danger',
                                    default => 'text-bg-secondary',
                                };
                            @endphp
                            <tr>
                                <td>#{{ $application->id }}</td>
                                <td class="fw-medium">{{ $application->applicant_name }}</td>
                                <td>{{ $application->applicant_email ?? '—' }}</td>
                                <td>{{ $application->applicant_phone ?? '—' }}</td>
                                <td>{{ $application->institution_name ?? '—' }}</td>
                                <td>{{ $application->submitted_at?->format('d M Y H:i') ?? '—' }}</td>
                                <td><span class="badge {{ $statusClass }}">{{ $statusLabels[$application->status] ?? 'Status tidak dikenal' }}</span></td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('dashboard.admin.applications.show', $application) }}">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                <span class="small text-body-secondary">Menampilkan {{ $applications->firstItem() }}–{{ $applications->lastItem() }} dari {{ $applications->total() }} pendaftaran</span>
                {{ $applications->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </section>
@endsection
