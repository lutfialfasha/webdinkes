@extends('layouts.admin')

@section('title', 'Pengaturan Sertifikat Magang')

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <p class="text-primary fw-semibold mb-1">Sertifikat Magang</p>
            <h1 class="h3 mb-1">Pengaturan Template &amp; Penerbitan Sertifikat</h1>
            <p class="text-body-secondary mb-0">Atur identitas instansi, format nomor surat, penandatangan resmi, dan syarat kelayakan.</p>
        </div>
        <a href="{{ route('dashboard.admin.certificates.index') }}" class="btn btn-outline-secondary">
            Kembali ke Daftar Sertifikat
        </a>
    </div>

    <section class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="POST"
                  action="{{ route('dashboard.admin.certificates.settings.update') }}"
                  enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="institution_name" class="form-label fw-semibold">Nama Instansi pada Kop Sertifikat <span class="text-danger">*</span></label>
                        <input type="text"
                               id="institution_name"
                               name="institution_name"
                               class="form-control @error('institution_name') is-invalid @enderror"
                               value="{{ old('institution_name', $settings->institution_name) }}"
                               maxlength="255"
                               required>
                        @error('institution_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="number_prefix" class="form-label fw-semibold">Awalan Format Nomor Sertifikat <span class="text-danger">*</span></label>
                        <input type="text"
                               id="number_prefix"
                               name="number_prefix"
                               class="form-control @error('number_prefix') is-invalid @enderror"
                               value="{{ old('number_prefix', $settings->number_prefix) }}"
                               maxlength="64"
                               required>
                        <div class="form-text">Contoh hasil nomor: <code>{{ $settings->number_prefix ?: 'SERTIFIKAT/MAGANG/DINKES-BJM' }}/0001/{{ now()->format('Y') }}</code></div>
                        @error('number_prefix')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="institution_address" class="form-label fw-semibold">Alamat Instansi (Opsional)</label>
                        <input type="text"
                               id="institution_address"
                               name="institution_address"
                               class="form-control @error('institution_address') is-invalid @enderror"
                               value="{{ old('institution_address', $settings->institution_address) }}"
                               maxlength="500"
                               placeholder="Contoh: Jl. ... Kota Banjarmasin">
                        @error('institution_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="signer_name" class="form-label fw-semibold">Nama Pejabat Penandatangan</label>
                        <input type="text"
                               id="signer_name"
                               name="signer_name"
                               class="form-control @error('signer_name') is-invalid @enderror"
                               value="{{ old('signer_name', $settings->signer_name) }}"
                               maxlength="255"
                               placeholder="Isi sesuai pejabat resmi">
                        @error('signer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="signer_title" class="form-label fw-semibold">Jabatan Penandatangan</label>
                        <input type="text"
                               id="signer_title"
                               name="signer_title"
                               class="form-control @error('signer_title') is-invalid @enderror"
                               value="{{ old('signer_title', $settings->signer_title) }}"
                               maxlength="255"
                               placeholder="Contoh: Kepala Dinas Kesehatan">
                        @error('signer_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="signer_nip" class="form-label fw-semibold">NIP Penandatangan (Opsional)</label>
                        <input type="text"
                               id="signer_nip"
                               name="signer_nip"
                               class="form-control @error('signer_nip') is-invalid @enderror"
                               value="{{ old('signer_nip', $settings->signer_nip) }}"
                               maxlength="64">
                        @error('signer_nip')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="logo" class="form-label fw-semibold">Logo Instansi (Opsional, PNG/JPG, maks. 2 MB)</label>
                        <input type="file"
                               id="logo"
                               name="logo"
                               class="form-control @error('logo') is-invalid @enderror"
                               accept=".png,.jpg,.jpeg,image/png,image/jpeg">
                        @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="d-flex align-items-center gap-2 mt-2">
                            <img src="{{ asset('images/logo-banjarmasin.png') }}" alt="Logo Default Pemerintah Kota Banjarmasin" style="height: 36px; width: auto;" class="border rounded p-1 bg-white">
                            <span class="form-text m-0">
                                @if ($settings->logo_path)
                                    Menggunakan logo kustom yang diunggah. Hapus centang atau centang hapus di bawah untuk kembali ke logo default Banjarmasin.
                                @else
                                    Secara bawaan sertifikat menggunakan logo resmi Pemerintah Kota Banjarmasin di samping ini.
                                @endif
                            </span>
                        </div>
                        @if ($settings->logo_path)
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" value="1" id="remove_logo" name="remove_logo">
                                <label class="form-check-label small" for="remove_logo">Hapus logo kustom dan gunakan logo default</label>
                            </div>
                        @endif
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="signature_image" class="form-label fw-semibold">Gambar Tanda Tangan (Opsional, PNG/JPG, maks. 2 MB)</label>
                        <input type="file"
                               id="signature_image"
                               name="signature_image"
                               class="form-control @error('signature_image') is-invalid @enderror"
                               accept=".png,.jpg,.jpeg,image/png,image/jpeg">
                        <div class="form-text">Kosongkan jika menggunakan tanda tangan basah setelah sertifikat dicetak.</div>
                        @error('signature_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($settings->signature_image_path)
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" value="1" id="remove_signature_image" name="remove_signature_image">
                                <label class="form-check-label small" for="remove_signature_image">Hapus gambar tanda tangan yang tersimpan</label>
                            </div>
                        @endif
                    </div>

                    <div class="col-12">
                        <div class="form-check mb-2">
                            <input class="form-check-input"
                                   type="checkbox"
                                   value="1"
                                   id="require_submitted_evaluation"
                                   name="require_submitted_evaluation"
                                   @checked(old('require_submitted_evaluation', $settings->require_submitted_evaluation))>
                            <label class="form-check-label" for="require_submitted_evaluation">
                                Wajibkan evaluasi akhir berstatus <strong>Telah Dikirim</strong> sebelum sertifikat dapat diterbitkan
                            </label>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input"
                                   type="checkbox"
                                   value="1"
                                   id="show_final_score"
                                   name="show_final_score"
                                   @checked(old('show_final_score', $settings->show_final_score))>
                            <label class="form-check-label" for="show_final_score">
                                Cantumkan nilai akhir pada sertifikat PDF (jika penilaian akhir tersedia)
                            </label>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
                    <a href="{{ route('dashboard.admin.certificates.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </section>
@endsection
