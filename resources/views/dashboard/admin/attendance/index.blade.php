@extends('layouts.admin')

@section('title', 'Review Absensi')

@section('content')
    <div class="mb-4">
        <p class="text-primary fw-semibold mb-1">Administrasi Magang</p>
        <h1 class="h3 mb-1">Review Absensi</h1>
        <p class="text-body-secondary mb-0">Catatan absensi mahasiswa pada periode yang Anda bimbing.</p>
    </div>

    <section class="card border-0 shadow-sm">
        @if ($records->isEmpty())
            <div class="card-body py-5 text-center">
                <p class="h5">Belum ada catatan absensi.</p>
                <p class="text-body-secondary mb-0">Catatan dari periode magang yang Anda bimbing akan ditampilkan di sini.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle text-nowrap mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Mahasiswa</th>
                            <th scope="col">Institusi</th>
                            <th scope="col">Unit penempatan</th>
                            <th scope="col">Tanggal absensi</th>
                            <th scope="col">Check-In</th>
                            <th scope="col">Check-Out</th>
                            <th scope="col">Status absensi</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($records as $record)
                            <tr>
                                <td>{{ $record->internship->student?->name ?? '—' }}</td>
                                <td>{{ $record->internship->application?->institution_name ?? '—' }}</td>
                                <td>{{ $record->internship->unit_name ?? '—' }}</td>
                                <td>{{ $record->attendance_date?->format('d M Y') ?? '—' }}</td>
                                <td>{{ $record->check_in_at?->format('H:i') ?? '—' }}</td>
                                <td>{{ $record->check_out_at?->format('H:i') ?? '—' }}</td>
                                <td>
                                    @if ($record->status === 'completed')
                                        <span class="badge text-bg-success">Selesai</span>
                                    @elseif ($record->status === 'appeal_approved')
                                        <span class="badge text-bg-info">Hadir (Sanggah Disetujui)</span>
                                    @else
                                        <span class="badge text-bg-warning">Check-In tercatat</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('dashboard.admin.attendance.show', $record->id) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white">{{ $records->links() }}</div>
        @endif
    </section>
@endsection
