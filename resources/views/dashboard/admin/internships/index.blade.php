@extends('layouts.admin')

@section('title', 'Manajemen Data Magang')

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <p class="text-primary fw-semibold mb-1">Administrasi Magang</p>
            <h1 class="h3 mb-1">Manajemen Data Magang</h1>
            <p class="text-body-secondary mb-0">Daftar periode dan penempatan mahasiswa yang tercatat.</p>
        </div>
        <a href="{{ route('dashboard.admin.internships.create') }}" class="btn btn-primary">Tambah periode magang</a>
    </div>

    <section class="card border-0 shadow-sm">
        @if ($internships->isEmpty())
            <div class="card-body py-5 text-center">
                <p class="h5">Belum ada periode magang.</p>
                <p class="text-body-secondary mb-0">Data periode akan ditampilkan setelah pencatatan tersedia.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle text-nowrap mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Mahasiswa</th>
                            <th scope="col">Institusi/sekolah</th>
                            <th scope="col">Unit/bidang</th>
                            <th scope="col">Tanggal mulai</th>
                            <th scope="col">Tanggal selesai</th>
                            <th scope="col">Status periode</th>
                            <th scope="col">Pembimbing utama</th>
                            <th scope="col">Pengawas Bidang</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($internships as $internship)
                            <tr>
                                <td>{{ $internship->student?->name ?? '—' }}</td>
                                <td>{{ $internship->application?->institution_name ?? '—' }}</td>
                                <td>{{ $internship->unit_name ?? '—' }}</td>
                                <td>{{ $internship->start_date?->format('d M Y') ?? '—' }}</td>
                                <td>{{ $internship->end_date?->format('d M Y') ?? '—' }}</td>
                                @php
                                    $status = $internship->currentStatus();
                                @endphp
                                <td><span class="badge {{ config('internships.statuses.'.$status.'.badge_class') }}">{{ config('internships.statuses.'.$status.'.label') }}</span></td>
                                <td>{{ $internship->primarySupervisor?->name ?? '—' }}</td>
                                <td>{{ $internship->fieldSupervisor?->name ?? $internship->field_supervisor_name ?? '—' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('dashboard.admin.internships.show', $internship) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-white">{{ $internships->links() }}</div>
        @endif
    </section>
@endsection
