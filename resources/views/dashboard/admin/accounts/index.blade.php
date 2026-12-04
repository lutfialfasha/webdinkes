@extends('layouts.admin')

@section('title', 'Manajemen Akun Pengawas Bidang')

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <p class="text-primary fw-semibold mb-1">Administrasi Akun</p>
            <h1 class="h3 fw-bold mb-1">Manajemen Akun Pengawas Bidang</h1>
            <p class="text-body-secondary mb-0">Kelola akun Pengawas Bidang, pembaruan data, aktivasi, serta penonaktifan akses.</p>
        </div>
        <a href="{{ route('dashboard.admin.accounts.create') }}" class="btn btn-primary">Tambah akun Pengawas</a>
    </div>

    <section class="card border-0 shadow-sm">
        @if ($supervisors->isEmpty())
            <div class="card-body py-5 text-center">
                <p class="h5">Belum ada akun Pengawas Bidang.</p>
                <p class="text-body-secondary mb-0">Buat akun untuk mulai menetapkan Pengawas pada periode magang.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle text-nowrap mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="ps-3">Nama</th>
                            <th scope="col">Email</th>
                            <th scope="col">Bimbingan</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="pe-3 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($supervisors as $supervisor)
                            @php
                                $hasHistory = ($supervisor->internships_as_field_supervisor_count ?? 0) > 0
                                    || ($supervisor->reviewed_report_reviews_count ?? 0) > 0
                                    || ($supervisor->evaluations_as_evaluator_count ?? 0) > 0
                                    || ($supervisor->reviewed_attendance_requests_count ?? 0) > 0;
                            @endphp
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $supervisor->name }}</td>
                                <td>{{ $supervisor->email }}</td>
                                <td>
                                    <span class="badge text-bg-light border text-dark">
                                        {{ $supervisor->internships_as_field_supervisor_count ?? 0 }} periode
                                    </span>
                                </td>
                                <td>
                                    @if ($supervisor->is_active)
                                        <span class="badge text-bg-success">Aktif</span>
                                    @elseif ($supervisor->email_verified_at !== null)
                                        <span class="badge text-bg-warning">Nonaktif</span>
                                    @else
                                        <span class="badge text-bg-secondary">Menunggu aktivasi</span>
                                    @endif
                                </td>
                                <td class="pe-3 text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        <a href="{{ route('dashboard.admin.accounts.edit', $supervisor) }}"
                                           class="btn btn-sm btn-outline-primary">
                                            Edit
                                        </a>

                                        @if ($supervisor->is_active)
                                            <form method="POST" action="{{ route('dashboard.admin.accounts.toggle', $supervisor) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-warning">Nonaktifkan</button>
                                            </form>
                                        @elseif ($supervisor->email_verified_at !== null)
                                            <form method="POST" action="{{ route('dashboard.admin.accounts.toggle', $supervisor) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-success">Aktifkan</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('dashboard.admin.accounts.activation.resend', $supervisor) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">Kirim ulang aktivasi</button>
                                            </form>
                                        @endif

                                        @if (! $hasHistory)
                                            <form method="POST"
                                                  action="{{ route('dashboard.admin.accounts.destroy', $supervisor) }}"
                                                  class="d-inline"
                                                  onsubmit="return confirm('Hapus akun Pengawas Bidang ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($supervisors->hasPages())
                <div class="card-footer bg-white">{{ $supervisors->links('pagination::bootstrap-5') }}</div>
            @endif
        @endif
    </section>
@endsection
