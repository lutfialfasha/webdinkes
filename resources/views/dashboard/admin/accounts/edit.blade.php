@extends('layouts.admin')

@section('title', 'Ubah Akun Pengawas Bidang')

@section('content')
    <div class="mb-4">
        <p class="text-primary fw-semibold mb-1">Administrasi Akun</p>
        <h1 class="h3 fw-bold mb-1">Ubah Akun Pengawas Bidang</h1>
        <p class="text-body-secondary mb-0">Perbarui nama atau alamat email Pengawas Bidang.</p>
    </div>

    <section class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('dashboard.admin.accounts.update', $supervisor) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="name" class="form-label fw-medium">Nama lengkap <span class="text-danger">*</span></label>
                    <input id="name"
                           name="name"
                           type="text"
                           maxlength="255"
                           value="{{ old('name', $supervisor->name) }}"
                           class="form-control @error('name') is-invalid @enderror"
                           autocomplete="name"
                           required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label fw-medium">Email <span class="text-danger">*</span></label>
                    <input id="email"
                           name="email"
                           type="email"
                           maxlength="255"
                           value="{{ old('email', $supervisor->email) }}"
                           class="form-control @error('email') is-invalid @enderror"
                           autocomplete="email"
                           required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <p class="form-text mb-0">Role akun tetap <strong>Pengawas Bidang</strong>. Perubahan password hanya dilakukan oleh pemilik akun.</p>

                <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Simpan perubahan</button>
                    <a href="{{ route('dashboard.admin.accounts.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
                </div>
            </form>
        </div>
    </section>
@endsection
