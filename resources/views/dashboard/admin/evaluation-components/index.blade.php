
@extends('layouts.admin')

@section('title', 'Komponen Penilaian')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <p class="text-primary fw-semibold mb-1">Administrasi Penilaian</p>
        <h1 class="h3 fw-bold mb-1">Komponen Penilaian</h1>
        <p class="text-secondary mb-0">
            Atur komponen, bobot, dan urutan penilaian akhir magang.
        </p>
    </div>

    <a href="{{ route('dashboard.admin.evaluation-components.create') }}"
       class="btn btn-primary">
        + Tambah Komponen
    </a>
</div>

<div class="row g-3 mb-4">

    {{-- Total bobot komponen aktif --}}
    <div class="col-12 col-md-6">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small mb-1">
                    Total Bobot Komponen Aktif
                </div>

                <div class="d-flex align-items-baseline gap-2">
                    <span class="h2 fw-bold mb-0">
                        {{ $activeWeight }}%
                    </span>

                    @if ($isWeightComplete)
                        <span class="badge text-bg-success">
                            Lengkap
                        </span>
                    @else
                        <span class="badge text-bg-warning">
                            Belum 100%
                        </span>
                    @endif
                </div>

                <div class="progress mt-3"
                     role="progressbar"
                     aria-label="Total bobot komponen aktif"
                     aria-valuenow="{{ min((float) $activeWeight, 100) }}"
                     aria-valuemin="0"
                     aria-valuemax="100"
                     style="height: 8px;">
                    <div class="progress-bar"
                         style="width: {{ min((float) $activeWeight, 100) }}%">
                    </div>
                </div>

                <p class="small text-secondary mt-2 mb-0">
                    Total harus tepat 100% sebelum evaluasi dapat dimulai.
                </p>
            </div>
        </section>
    </div>

    {{-- Jumlah komponen aktif --}}
    <div class="col-12 col-md-6">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small mb-1">
                    Jumlah Komponen Aktif
                </div>

                <div class="h2 fw-bold mb-0">
                    {{ $activeComponentCount }}
                </div>

                <p class="small text-secondary mt-2 mb-0">
                    Hanya komponen aktif yang digunakan pada evaluasi baru.
                </p>
            </div>
        </section>
    </div>

</div>

<div class="alert alert-info border-0">
    <strong>Informasi pengaturan:</strong>
    Bobot boleh disusun secara bertahap. Komponen yang sudah digunakan
    dalam evaluasi tidak dapat dihapus, tetapi dapat dinonaktifkan.
    Perubahan komponen tidak mengubah snapshot penilaian yang sudah tersimpan.
</div>

<section class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Daftar Komponen Penilaian</h2>
    </div>

    @if ($components->isEmpty())
        <div class="card-body text-center py-5">
            <h3 class="h6 fw-semibold">Belum Ada Komponen Penilaian</h3>
            <p class="text-secondary mb-3">
                Tambahkan komponen sesuai rubrik yang telah ditetapkan.
            </p>
            <a href="{{ route('dashboard.admin.evaluation-components.create') }}"
               class="btn btn-primary">
                Tambah Komponen Pertama
            </a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Urutan</th>
                        <th>Nama Komponen</th>
                        <th>Bobot</th>
                        <th>Penggunaan</th>
                        <th>Status</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($components as $component)
                        <tr>
                            <td class="ps-3">{{ $component->sort_order }}</td>

                            <td>
                                <div class="fw-semibold">{{ $component->name }}</div>
                                @if ($component->description)
                                    <small class="text-secondary">
                                        {{ \Illuminate\Support\Str::limit($component->description, 100) }}
                                    </small>
                                @endif
                            </td>

                            <td class="text-nowrap">
                                {{ number_format((float) $component->weight, 2, ',', '.') }}%
                            </td>

                            <td>{{ $component->evaluation_items_count }} evaluasi</td>

                            <td>
                                @if ($component->is_active)
                                    <span class="badge text-bg-success">Aktif</span>
                                @else
                                    <span class="badge text-bg-secondary">Nonaktif</span>
                                @endif
                            </td>

                            <td class="text-end pe-3">
                                <div class="d-flex flex-wrap justify-content-end gap-1">
                                    <a href="{{ route('dashboard.admin.evaluation-components.edit', $component) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        Ubah
                                    </a>

                                    <form method="POST"
                                          action="{{ route('dashboard.admin.evaluation-components.toggle', $component) }}">
                                        @csrf
                                        <button type="submit"
                                                class="btn btn-sm btn-outline-warning">
                                            {{ $component->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    @if ($component->evaluation_items_count === 0)
                                        <form method="POST"
                                              action="{{ route('dashboard.admin.evaluation-components.destroy', $component) }}"
                                              onsubmit="return confirm('Hapus komponen ini? Tindakan ini tidak dapat dibatalkan.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-danger">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="card-footer bg-white">
            {{ $components->links('pagination::bootstrap-5') }}
        </div>
    @endif
</section>
@endsection
