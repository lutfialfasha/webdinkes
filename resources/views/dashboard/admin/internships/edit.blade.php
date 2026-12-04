@extends('layouts.admin')

@section('title', 'Ubah Periode Magang')

@section('content')
    <div class="mb-4">
        <p class="text-primary fw-semibold mb-1">Periode magang #{{ $internship->id }}</p>
        <h1 class="h3 mb-1">Ubah Periode Magang</h1>
        <p class="text-body-secondary mb-0">Mahasiswa dan pendaftaran tidak berubah saat periode ini diperbarui.</p>
    </div>

    <section class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('dashboard.admin.internships.update', $internship) }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label">Mahasiswa</label>
                    <div class="form-control-plaintext">{{ $internship->student?->name ?? '—' }} — {{ $internship->student?->email ?? '—' }}</div>
                </div>
                <div class="mb-3">
                    <label for="start_date" class="form-label">Tanggal mulai <span class="text-danger">*</span></label>
                    <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $internship->start_date?->toDateString()) }}" class="form-control @error('start_date') is-invalid @enderror" required>
                    @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="end_date" class="form-label">Tanggal selesai <span class="text-danger">*</span></label>
                    <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $internship->end_date?->toDateString()) }}" class="form-control @error('end_date') is-invalid @enderror" required>
                    @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="unit_name" class="form-label">Unit/bidang penempatan <span class="text-danger">*</span></label>
                    <input id="unit_name" name="unit_name" type="text" maxlength="255" value="{{ old('unit_name', $internship->unit_name) }}" class="form-control @error('unit_name') is-invalid @enderror" required>
                    @error('unit_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="primary_supervisor_id" class="form-label">Pembimbing utama <span class="text-danger">*</span></label>
                    <select id="primary_supervisor_id" name="primary_supervisor_id" class="form-select @error('primary_supervisor_id') is-invalid @enderror" required>
                        <option value="">Pilih Admin sebagai pembimbing utama</option>
                        @foreach ($activeAdmins as $admin)
                            <option value="{{ $admin->id }}" @selected(old('primary_supervisor_id', $internship->primary_supervisor_id) == $admin->id)>{{ $admin->name }} — {{ $admin->email }}</option>
                        @endforeach
                    </select>
                    @error('primary_supervisor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="field_supervisor_id" class="form-label">Pengawas Bidang <span class="text-danger">*</span></label>
                    <select id="field_supervisor_id" name="field_supervisor_id" class="form-select @error('field_supervisor_id') is-invalid @enderror" required>
                        <option value="">Pilih Pengawas Bidang</option>
                        @foreach ($activeSupervisors as $supervisor)
                            <option value="{{ $supervisor->id }}" @selected(old('field_supervisor_id', $internship->field_supervisor_id) == $supervisor->id)>{{ $supervisor->name }} — {{ $supervisor->email }}</option>
                        @endforeach
                    </select>
                    @error('field_supervisor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if ($activeSupervisors->isEmpty())
                        <div class="form-text">Belum ada akun Pengawas Bidang aktif. Buat dan aktifkan akun melalui Manajemen Akun.</div>
                    @endif
                </div>
                <div class="mb-3">
                    <label for="field_supervisor_name" class="form-label">Nama Pengawas Bidang lama</label>
                    <input id="field_supervisor_name" name="field_supervisor_name" type="text" maxlength="255" value="{{ old('field_supervisor_name', $internship->field_supervisor_name) }}" class="form-control @error('field_supervisor_name') is-invalid @enderror">
                    @error('field_supervisor_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Simpan perubahan</button>
                    <a href="{{ route('dashboard.admin.internships.show', $internship) }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </section>
@endsection
