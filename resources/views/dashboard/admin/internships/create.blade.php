@extends('layouts.admin')

@section('title', 'Tambah Periode Magang')

@section('content')
    <div class="mb-4">
        <p class="text-primary fw-semibold mb-1">Administrasi Magang</p>
        <h1 class="h3 mb-1">Tambah Periode Magang</h1>
        <p class="text-body-secondary mb-0">Data hanya dapat dicatat untuk mahasiswa dengan pendaftaran diterima dan akun aktif.</p>
    </div>

    <div class="alert alert-info" role="status">
        Status periode ditentukan otomatis dari tanggal mulai dan tanggal selesai dalam zona waktu {{ config('app.timezone') }}. Status periode berbeda dari status pendaftaran.
    </div>

    @if ($errors->has('database'))
        <div class="alert alert-danger" role="alert">{{ $errors->first('database') }}</div>
    @endif

    <section class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('dashboard.admin.internships.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-12">
                        <label for="intern_application_id" class="form-label">Mahasiswa <span class="text-danger">*</span></label>
                        <select id="intern_application_id" name="intern_application_id" class="form-select @error('intern_application_id') is-invalid @enderror" required>
                            <option value="">Pilih mahasiswa</option>
                            @foreach ($eligibleApplications as $application)
                                <option value="{{ $application->id }}" @selected(old('intern_application_id') == $application->id)>
                                    {{ $application->applicant?->name }} — {{ $application->applicant?->email }} — {{ $application->institution_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('intern_application_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($eligibleApplications->isEmpty())
                            <div class="form-text">Belum ada pendaftaran accepted yang terhubung dengan akun mahasiswa aktif.</div>
                        @endif
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="start_date" class="form-label">Tanggal mulai <span class="text-danger">*</span></label>
                        <input id="start_date" name="start_date" type="date" value="{{ old('start_date') }}" class="form-control @error('start_date') is-invalid @enderror" required>
                        @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="end_date" class="form-label">Tanggal selesai <span class="text-danger">*</span></label>
                        <input id="end_date" name="end_date" type="date" value="{{ old('end_date') }}" class="form-control @error('end_date') is-invalid @enderror" required>
                        @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="unit_name" class="form-label">Unit/bidang penempatan <span class="text-danger">*</span></label>
                        <input id="unit_name" name="unit_name" type="text" maxlength="255" value="{{ old('unit_name') }}" class="form-control @error('unit_name') is-invalid @enderror" required>
                        @error('unit_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="primary_supervisor_id" class="form-label">Pembimbing utama <span class="text-danger">*</span></label>
                        <select id="primary_supervisor_id" name="primary_supervisor_id" class="form-select @error('primary_supervisor_id') is-invalid @enderror" required>
                            <option value="">Pilih Admin sebagai pembimbing utama</option>
                            @foreach ($activeAdmins as $admin)
                                <option value="{{ $admin->id }}" @selected(old('primary_supervisor_id') == $admin->id)>{{ $admin->name }} — {{ $admin->email }}</option>
                            @endforeach
                        </select>
                        @error('primary_supervisor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Pembimbing tetap harus dipilih secara eksplisit, termasuk jika hanya ada satu akun Admin aktif.</div>
                    </div>
                    <div class="col-12">
                        <label for="field_supervisor_id" class="form-label">Pengawas Bidang <span class="text-danger">*</span></label>
                        <select id="field_supervisor_id" name="field_supervisor_id" class="form-select @error('field_supervisor_id') is-invalid @enderror" required>
                            <option value="">Pilih Pengawas Bidang</option>
                            @foreach ($activeSupervisors as $supervisor)
                                <option value="{{ $supervisor->id }}" @selected(old('field_supervisor_id') == $supervisor->id)>{{ $supervisor->name }} — {{ $supervisor->email }}</option>
                            @endforeach
                        </select>
                        @error('field_supervisor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($activeSupervisors->isEmpty())
                            <div class="form-text">Belum ada akun Pengawas Bidang aktif. Buat dan aktifkan akun melalui Manajemen Akun.</div>
                        @endif
                    </div>
                    <div class="col-12">
                        <label for="field_supervisor_name" class="form-label">Nama Pengawas Bidang lama <span class="text-body-secondary">(opsional)</span></label>
                        <input id="field_supervisor_name" name="field_supervisor_name" type="text" maxlength="255" value="{{ old('field_supervisor_name') }}" class="form-control @error('field_supervisor_name') is-invalid @enderror">
                        @error('field_supervisor_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Simpan periode magang</button>
                    <a href="{{ route('dashboard.admin.internships.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
                </div>
            </form>
        </div>
    </section>
@endsection
