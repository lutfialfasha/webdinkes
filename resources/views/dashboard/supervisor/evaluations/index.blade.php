
@extends('layouts.supervisor')

@section('title', 'Penilaian Mahasiswa')

@section('content')
<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">Area Pengawas Bidang</p>
    <h1 class="h3 fw-bold mb-1">Penilaian Mahasiswa</h1>
    <p class="text-secondary mb-0">
        Berikan evaluasi akhir kepada mahasiswa yang telah menyelesaikan periode magang.
    </p>
</div>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="text-secondary small mb-1">Total Bobot Komponen Aktif</div>
                <div class="h3 fw-bold mb-0">{{ $activeWeight }}%</div>
            </div>

            @if ($isWeightComplete)
                <span class="badge text-bg-success">Bobot Siap Digunakan</span>
            @else
                <span class="badge text-bg-warning">Bobot Belum 100%</span>
            @endif
        </div>

        @unless ($isWeightComplete)
            <div class="alert alert-warning mt-3 mb-0">
                Evaluasi baru belum dapat dimulai karena total bobot komponen aktif
                belum tepat 100%. Silakan hubungi Admin untuk memperbaiki pengaturan.
            </div>
        @endunless
    </div>
</section>

<section class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-1">Daftar Mahasiswa</h2>
        <p class="text-secondary small mb-0">
            Hanya periode magang yang telah selesai dan ditugaskan kepada Anda.
        </p>
    </div>

    @if ($internships->isEmpty())
        <div class="card-body text-center py-5">
            <h3 class="h6 fw-semibold">Belum Ada Mahasiswa yang Siap Dinilai</h3>
            <p class="text-secondary mb-0">
                Mahasiswa akan muncul setelah tanggal selesai periode magangnya terlewati.
            </p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Mahasiswa</th>
                        <th>Unit Penempatan</th>
                        <th>Periode Magang</th>
                        <th>Absensi</th>
                        <th>Laporan</th>
                        <th>Status Penilaian</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($internships as $internship)
                        @php
                            $evaluation = $internship->evaluation;
                        @endphp

                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold">
                                    {{ $internship->student?->name ?? 'Mahasiswa' }}
                                </div>
                                <small class="text-secondary">
                                    {{ $internship->student?->email ?? '' }}
                                </small>
                            </td>

                            <td>{{ $internship->unit_name ?? '—' }}</td>

                            <td class="text-nowrap">
                                {{ $internship->start_date->format('d/m/Y') }}
                                <div class="small text-secondary">
                                    s.d. {{ $internship->end_date->format('d/m/Y') }}
                                </div>
                            </td>

                            <td>{{ $internship->attendance_records_count }} catatan</td>

                            <td>{{ $internship->daily_reports_count }} laporan</td>

                            <td>
                                @if ($evaluation === null)
                                    <span class="badge text-bg-secondary">Belum Dinilai</span>
                                @elseif ($evaluation->status === 'draft')
                                    <span class="badge text-bg-warning">Draf</span>
                                @else
                                    <span class="badge text-bg-success">Selesai</span>
                                    <div class="small text-secondary mt-1">
                                        Nilai: {{ number_format((float) $evaluation->final_score, 2, ',', '.') }}
                                    </div>
                                @endif
                            </td>

                            <td class="text-end pe-3">
                                <a href="{{ route('dashboard.supervisor.evaluations.show', $internship->id) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    {{ $evaluation?->status === 'submitted' ? 'Lihat Hasil' : 'Buka Penilaian' }}
                                </a>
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
