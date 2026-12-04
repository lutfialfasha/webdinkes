
@extends('layouts.admin')

@section('title', 'Verifikasi Sanggah Absensi')

@section('content')
@php
    $statusInfo = [
        'pending' => ['label' => 'Menunggu Pemeriksaan', 'class' => 'text-bg-warning'],
        'approved' => ['label' => 'Disetujui', 'class' => 'text-bg-success'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'text-bg-danger'],
    ];
@endphp

<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">Pemeriksaan Kehadiran</p>
    <h1 class="h3 fw-bold mb-1">Verifikasi Sanggah Absensi</h1>
    <p class="text-secondary mb-0">
        Periksa pengajuan mahasiswa yang merasa hadir tetapi tercatat tidak hadir oleh sistem.
    </p>
</div>

<section class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-1">Daftar Pengajuan Sanggah</h2>
        <p class="text-secondary small mb-0">
            Pengajuan yang menunggu pemeriksaan ditampilkan terlebih dahulu.
        </p>
    </div>

    @if ($appeals->isEmpty())
        <div class="card-body text-center py-5">
            <h3 class="h6 fw-semibold">Belum Ada Pengajuan Sanggah</h3>
            <p class="text-secondary mb-0">
                Pengajuan mahasiswa akan muncul di halaman ini.
            </p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Tanggal Absensi</th>
                        <th>Mahasiswa</th>
                        <th>Unit Penempatan</th>
                        <th>Alasan</th>
                        <th>Bukti</th>
                        <th>Status</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($appeals as $appeal)
                        @php
                            $status = $statusInfo[$appeal->status] ?? [
                                'label' => ucfirst($appeal->status),
                                'class' => 'text-bg-secondary',
                            ];
                        @endphp

                        <tr>
                            <td class="ps-3 text-nowrap">
                                {{ $appeal->attendance_date->format('d/m/Y') }}
                            </td>

                            <td>
                                <span class="fw-semibold">
                                    {{ $appeal->internship->student?->name ?? 'Mahasiswa' }}
                                </span>
                                <small class="d-block text-secondary">
                                    {{ $appeal->internship->student?->email ?? '' }}
                                </small>
                            </td>

                            <td>
                                {{ $appeal->internship->unit_name ?? '—' }}
                            </td>

                            <td>
                                {{ \Illuminate\Support\Str::limit($appeal->reason, 65) }}
                            </td>

                            <td>
                                {{ $appeal->attachments->count() }} foto
                            </td>

                            <td>
                                <span class="badge {{ $status['class'] }}">
                                    {{ $status['label'] }}
                                </span>
                            </td>

                            <td class="text-end pe-3">
                                <a href="{{ route('dashboard.admin.attendance-appeals.show', $appeal->id) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    Periksa
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="card-body border-top">
            {{ $appeals->links('pagination::bootstrap-5') }}
        </div>
    @endif
</section>
@endsection
