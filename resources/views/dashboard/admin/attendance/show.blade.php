@extends('layouts.admin')

@section('title', 'Detail Absensi')

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <p class="text-primary fw-semibold mb-1">Review Absensi</p>
            <h1 class="h3 mb-1">Detail Absensi</h1>
            <p class="text-body-secondary mb-0">{{ $record->internship->student?->name ?? 'Mahasiswa' }} · {{ $record->attendance_date?->format('d M Y') }}</p>
        </div>
        <a href="{{ route('dashboard.admin.attendance.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-6">
            <section class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Informasi absensi</h2></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Nama mahasiswa</dt><dd class="col-sm-7">{{ $record->internship->student?->name ?? '—' }}</dd>
                        <dt class="col-sm-5">Institusi</dt><dd class="col-sm-7">{{ $record->internship->application?->institution_name ?? '—' }}</dd>
                        <dt class="col-sm-5">Unit penempatan</dt><dd class="col-sm-7">{{ $record->internship->unit_name ?? '—' }}</dd>
                        <dt class="col-sm-5">Tanggal absensi</dt><dd class="col-sm-7">{{ $record->attendance_date?->format('d M Y') ?? '—' }}</dd>
                        <dt class="col-sm-5">Waktu Check-In</dt><dd class="col-sm-7">{{ $record->check_in_at?->format('d M Y H:i:s') ?? '—' }} WITA</dd>
                        <dt class="col-sm-5">Waktu Check-Out</dt><dd class="col-sm-7">{{ $record->check_out_at?->format('d M Y H:i:s') ?? '—' }}{{ $record->check_out_at ? ' WITA' : '' }}</dd>
                        <dt class="col-sm-5">Status</dt><dd class="col-sm-7">{{ match ($record->status) { 'completed' => 'Selesai', 'appeal_approved' => 'Hadir (Sanggah Disetujui)', default => 'Check-In tercatat' } }}</dd>
                    </dl>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-6">
            <section class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Informasi GPS dan validasi lokasi</h2></div>
                <div class="card-body">
                    <h3 class="h6">Check-In</h3>
                    <dl class="row">
                        <dt class="col-sm-5">Koordinat</dt><dd class="col-sm-7">{{ $record->check_in_latitude ?? '—' }}, {{ $record->check_in_longitude ?? '—' }}</dd>
                        <dt class="col-sm-5">Akurasi GPS</dt><dd class="col-sm-7">{{ $record->check_in_accuracy_meters !== null ? $record->check_in_accuracy_meters.' m' : '—' }}</dd>
                        <dt class="col-sm-5">Jarak ke kantor</dt><dd class="col-sm-7">{{ $record->check_in_distance_meters !== null ? $record->check_in_distance_meters.' m' : '—' }}</dd>
                        <dt class="col-sm-5">Validasi lokasi</dt><dd class="col-sm-7">{{ $record->check_in_location_validated === null ? '—' : ($record->check_in_location_validated ? 'Valid' : 'Tidak valid') }}</dd>
                        <dt class="col-sm-5">Alasan validasi</dt><dd class="col-sm-7">{{ $record->check_in_validation_reason ?? '—' }}</dd>
                        <dt class="col-sm-5">Koordinat kantor</dt><dd class="col-sm-7">{{ $record->check_in_office_latitude ?? '—' }}, {{ $record->check_in_office_longitude ?? '—' }}</dd>
                        <dt class="col-sm-5">Radius geofence</dt><dd class="col-sm-7">{{ $record->check_in_geofence_radius_meters !== null ? $record->check_in_geofence_radius_meters.' m' : '—' }}</dd>
                    </dl>
                    <hr>
                    <h3 class="h6">Check-Out</h3>
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Koordinat</dt><dd class="col-sm-7">{{ $record->check_out_latitude ?? '—' }}, {{ $record->check_out_longitude ?? '—' }}</dd>
                        <dt class="col-sm-5">Akurasi GPS</dt><dd class="col-sm-7">{{ $record->check_out_accuracy_meters !== null ? $record->check_out_accuracy_meters.' m' : '—' }}</dd>
                        <dt class="col-sm-5">Jarak ke kantor</dt><dd class="col-sm-7">{{ $record->check_out_distance_meters !== null ? $record->check_out_distance_meters.' m' : '—' }}</dd>
                        <dt class="col-sm-5">Validasi lokasi</dt><dd class="col-sm-7">{{ $record->check_out_location_validated === null ? '—' : ($record->check_out_location_validated ? 'Valid' : 'Tidak valid') }}</dd>
                        <dt class="col-sm-5">Alasan validasi</dt><dd class="col-sm-7">{{ $record->check_out_validation_reason ?? '—' }}</dd>
                        <dt class="col-sm-5">Koordinat kantor</dt><dd class="col-sm-7">{{ $record->check_out_office_latitude ?? '—' }}, {{ $record->check_out_office_longitude ?? '—' }}</dd>
                        <dt class="col-sm-5">Radius geofence</dt><dd class="col-sm-7">{{ $record->check_out_geofence_radius_meters !== null ? $record->check_out_geofence_radius_meters.' m' : '—' }}</dd>
                    </dl>
                    <p class="small text-body-secondary mt-3 mb-0">Koreksi waktu tidak mengubah bukti GPS yang tercatat.</p>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-6">
            <section class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Koreksi Check-Out</h2></div>
                <div class="card-body">
                    <p class="text-body-secondary">Isi waktu berdasarkan pemeriksaan dan informasi yang dapat dipertanggungjawabkan. Waktu menggunakan WITA.</p>
                    <form method="POST" action="{{ route('dashboard.admin.attendance.checkout.update', $record->id) }}">
                        @csrf
                        <div class="mb-3">
                            <label for="check_out_at" class="form-label">Waktu Check-Out</label>
                            <input id="check_out_at" name="check_out_at" type="datetime-local" step="60" value="{{ old('check_out_at', $record->check_out_at?->format('Y-m-d\TH:i')) }}" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="reason" class="form-label">Alasan dan dasar informasi</label>
                            <textarea id="reason" name="reason" rows="3" maxlength="2000" class="form-control" required>{{ old('reason') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan koreksi</button>
                    </form>
                </div>
            </section>
        </div>

        @if ($record->check_out_at !== null)
            <div class="col-12 col-xl-6">
                <section class="card border-0 border-danger shadow-sm h-100">
                    <div class="card-header bg-white"><h2 class="h5 mb-0">Batalkan Check-Out</h2></div>
                    <div class="card-body">
                        <p class="text-body-secondary">Pembatalan menyimpan data Check-Out saat ini di audit, mengosongkan data Check-Out, dan membuka kembali sesi.</p>
                        <form method="POST" action="{{ route('dashboard.admin.attendance.checkout.cancel', $record->id) }}">
                            @csrf
                            <div class="mb-3">
                                <label for="cancel_reason" class="form-label">Alasan pembatalan</label>
                                <textarea id="cancel_reason" name="reason" rows="3" maxlength="2000" class="form-control" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-outline-danger">Batalkan Check-Out</button>
                        </form>
                    </div>
                </section>
            </div>
        @endif

        <div class="col-12">
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Riwayat audit koreksi</h2></div>
                @if ($record->correctionAudits->isEmpty())
                    <div class="card-body text-body-secondary">Belum ada koreksi Check-Out.</div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light"><tr><th>Waktu server</th><th>Admin</th><th>Aksi</th><th>Alasan</th><th>Sebelum</th><th>Sesudah</th></tr></thead>
                            <tbody>
                                @foreach ($record->correctionAudits->sortByDesc('created_at') as $audit)
                                    <tr>
                                        <td class="text-nowrap">{{ $audit->created_at?->format('d M Y H:i:s') }} WITA</td>
                                        <td>{{ $audit->actorAdmin?->name ?? '—' }}</td>
                                        <td>{{ ['checkout_recorded' => 'Isi Check-Out terlupa', 'checkout_corrected' => 'Koreksi Check-Out', 'checkout_cancelled' => 'Pembatalan Check-Out', 'appeal_approved' => 'Sanggah absensi disetujui'][$audit->action_type] ?? $audit->action_type }}</td>
                                        <td class="text-wrap" style="min-width: 14rem">{{ $audit->reason }}</td>
                                        <td><pre class="small mb-0">{{ json_encode($audit->before_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></td>
                                        <td><pre class="small mb-0">{{ json_encode($audit->after_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
