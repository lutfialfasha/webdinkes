
@extends('layouts.supervisor')

@section('title', 'Detail Penilaian Mahasiswa')

@section('content')
@php
    $timezone = config('app.timezone', 'Asia/Makassar');

    $evaluationStatus = [
        'draft' => ['label' => 'Draf', 'class' => 'text-bg-warning'],
        'submitted' => ['label' => 'Telah Dikirim', 'class' => 'text-bg-success'],
    ];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <p class="text-primary fw-semibold mb-1">Area Pengawas Bidang</p>
        <h1 class="h3 fw-bold mb-1">Detail Penilaian Mahasiswa</h1>
        <p class="text-secondary mb-0">
            {{ $internship->student?->name ?? 'Mahasiswa' }}
            &middot;
            {{ $internship->unit_name ?? '—' }}
        </p>
    </div>

    <a href="{{ route('dashboard.supervisor.evaluations.index') }}"
       class="btn btn-outline-secondary">
        Kembali ke Daftar
    </a>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Terjadi kesalahan:</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Identitas dan Periode Magang</h2>
    </div>

    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <div class="text-secondary small">Nama Mahasiswa</div>
                <div class="fw-semibold">
                    {{ $internship->student?->name ?? '—' }}
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="text-secondary small">Email</div>
                <div class="fw-semibold">
                    {{ $internship->student?->email ?? '—' }}
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="text-secondary small">Institusi Pendidikan</div>
                <div class="fw-semibold">
                    {{ $internship->application?->institution_name ?? '—' }}
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="text-secondary small">Unit Penempatan</div>
                <div class="fw-semibold">
                    {{ $internship->unit_name ?? '—' }}
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="text-secondary small">Tanggal Mulai</div>
                <div class="fw-semibold">
                    {{ $internship->start_date->format('d/m/Y') }}
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="text-secondary small">Tanggal Selesai</div>
                <div class="fw-semibold">
                    {{ $internship->end_date->format('d/m/Y') }}
                </div>
            </div>
        </div>
    </div>
</section>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Ringkasan Aktivitas Mahasiswa</h2>
    </div>

    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="border rounded p-3 h-100">
                    <div class="text-secondary small">Catatan Absensi Kantor</div>
                    <div class="h3 fw-bold mb-0">{{ $attendanceCount }}</div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="border rounded p-3 h-100">
                    <div class="text-secondary small">Sanggah Disetujui</div>
                    <div class="h3 fw-bold mb-0">{{ $approvedAppealCount }}</div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="border rounded p-3 h-100">
                    <div class="text-secondary small">Laporan Harian Disetujui</div>
                    <div class="h3 fw-bold mb-0">{{ $approvedReportCount }}</div>
                </div>
            </div>
        </div>

        <p class="small text-secondary mb-0 mt-3">
            Ringkasan ini merupakan informasi pendukung untuk pertimbangan Pengawas Bidang.
            Jumlah catatan bukan persentase kehadiran dan tidak otomatis menjadi nilai.
            Sanggah yang disetujui dicatat secara terpisah dari catatan GPS asli.
        </p>
    </div>
</section>

@if ($evaluation === null)

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h2 class="h5 fw-bold mb-0">Mulai Evaluasi Akhir</h2>
        </div>

        <div class="card-body">
            <p class="text-secondary">
                Evaluasi akan menggunakan komponen dan bobot aktif yang dikonfigurasi Admin.
                Setelah draf dibuat, nama komponen dan bobotnya disimpan sebagai snapshot.
            </p>

            @if ($activeComponents->isEmpty())
                <div class="alert alert-warning mb-0">
                    Belum ada komponen penilaian yang aktif. Hubungi Admin untuk mengatur rubrik penilaian.
                </div>
            @else
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Komponen Aktif</th>
                                <th class="text-end">Bobot</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activeComponents as $component)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $component->name }}</div>
                                        @if ($component->description)
                                            <small class="text-secondary">
                                                {{ $component->description }}
                                            </small>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        {{ number_format((float) $component->weight, 2, ',', '.') }}%
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th>Total Bobot</th>
                                <th class="text-end">{{ $activeWeight }}%</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if (! $isWeightComplete)
                    <div class="alert alert-warning mb-0">
                        Evaluasi belum dapat dimulai karena total bobot komponen aktif
                        harus tepat 100%. Hubungi Admin untuk memperbaiki pengaturan.
                    </div>
                @else
                    <div class="alert alert-info border-0">
                        Setelah draf dibuat, komponen dan bobot yang digunakan
                        akan tersimpan. Perubahan konfigurasi Admin setelah itu
                        tidak mengubah draf ini.
                    </div>

                    <form method="POST"
                          action="{{ route('dashboard.supervisor.evaluations.start', $internship->id) }}"
                          onsubmit="return confirm('Buat draf evaluasi untuk mahasiswa ini?')">
                        @csrf

                        <button type="submit" class="btn btn-primary">
                            Mulai Penilaian
                        </button>
                    </form>
                @endif
            @endif
        </div>
    </section>

@elseif ($evaluation->status === 'draft' && $isEvaluator)

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="h5 fw-bold mb-0">Formulir Evaluasi</h2>
                <span class="badge text-bg-warning">Draf</span>
            </div>
        </div>

        <div class="card-body p-4">
            <div class="alert alert-info border-0">
                Berikan nilai pada setiap komponen dengan rentang 0–100.
                Bobot mengikuti snapshot ketika evaluasi dibuat.
                Anda dapat menyimpan draf dan melanjutkan pengisian sebelum dikirim.
            </div>

            <form method="POST"
                  action="{{ route('dashboard.supervisor.evaluations.update', $internship->id) }}">
                @csrf
                @method('PUT')

                @foreach ($evaluation->items as $item)
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                            <div>
                                <h3 class="h6 fw-bold mb-1">
                                    {{ $item->component_name }}
                                </h3>

                                <span class="small text-secondary">
                                    Bobot {{ number_format((float) $item->weight, 2, ',', '.') }}%
                                </span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="score_{{ $item->id }}"
                                   class="form-label fw-semibold">
                                Nilai Komponen
                            </label>

                            <input type="number"
                                   id="score_{{ $item->id }}"
                                   name="items[{{ $item->id }}][score]"
                                   min="0"
                                   max="100"
                                   step="0.01"
                                   value="{{ old('items.'.$item->id.'.score', $item->score) }}"
                                   class="form-control @error('items.'.$item->id.'.score') is-invalid @enderror"
                                   required>

                            @error('items.'.$item->id.'.score')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label for="note_{{ $item->id }}"
                                   class="form-label fw-semibold">
                                Catatan Pengawas Bidang
                            </label>

                            <textarea id="note_{{ $item->id }}"
                                      name="items[{{ $item->id }}][note]"
                                      rows="3"
                                      maxlength="5000"
                                      class="form-control"
                                      placeholder="Catatan atau penjelasan penilaian (opsional)">{{ old('items.'.$item->id.'.note', $item->note) }}</textarea>
                        </div>
                    </div>
                @endforeach

                <div class="alert alert-warning border-0">
                    Setelah evaluasi dikirim, nilai akhir dihitung oleh sistem
                    dan formulir akan terkunci.
                    Pastikan seluruh nilai dan catatan sudah benar.
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit"
                            name="action"
                            value="save"
                            class="btn btn-outline-primary">
                        Simpan Draf
                    </button>

                    <button type="submit"
                            name="action"
                            value="submit"
                            class="btn btn-success"
                            onclick="return confirm('Kirim evaluasi akhir ini? Setelah dikirim, nilai tidak dapat diubah.')">
                        Kirim Evaluasi Akhir
                    </button>
                </div>
            </form>
        </div>
    </section>

@else

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="h5 fw-bold mb-0">Hasil Evaluasi</h2>

                <span class="badge {{ $evaluation->status === 'submitted' ? 'text-bg-success' : 'text-bg-warning' }}">
                    {{ $evaluationStatus[$evaluation->status]['label'] ?? $evaluation->status }}
                </span>
            </div>
        </div>

        <div class="card-body">
            @if ($evaluation->status === 'submitted')
                <div class="text-secondary small mb-1">Nilai Akhir Magang</div>
                <div class="display-5 fw-bold mb-3">
                    {{ number_format((float) $evaluation->final_score, 2, ',', '.') }}
                </div>

                <p class="text-secondary small">
                    Dikirim pada
                    {{ $evaluation->submitted_at?->timezone($timezone)->format('d/m/Y H:i:s') }}
                    WITA
                </p>
            @elseif (! $isEvaluator)
                <div class="alert alert-warning">
                    Draf evaluasi ini dibuat oleh Pengawas Bidang sebelumnya.
                    Anda dapat melihat informasi, tetapi tidak dapat mengubahnya.
                    Hubungi Admin apabila penugasan perlu diperiksa.
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Komponen</th>
                            <th class="text-end">Bobot</th>
                            <th class="text-end">Nilai</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($evaluation->items as $item)
                            <tr>
                                <td>{{ $item->component_name }}</td>
                                <td class="text-end">
                                    {{ number_format((float) $item->weight, 2, ',', '.') }}%
                                </td>
                                <td class="text-end">
                                    {{ number_format((float) $item->score, 2, ',', '.') }}
                                </td>
                                <td>
                                    {{ $item->note ?: '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot>
                        <tr>
                            <th>Total Bobot Snapshot</th>
                            <th class="text-end">
                                {{ number_format(
                                    $evaluation->items->sum(fn ($item) => (float) $item->weight),
                                    2,
                                    ',',
                                    '.'
                                ) }}%
                            </th>
                            <th colspan="2"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if ($evaluation->status === 'draft' && $isEvaluator)
                <div class="alert alert-info mb-0">
                    Draf ini masih dapat dilanjutkan melalui halaman penilaian,
                    tetapi belum memiliki nilai akhir yang disahkan.
                </div>
            @endif
        </div>
    </section>

@endif
@endsection
