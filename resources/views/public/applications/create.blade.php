<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Formulir pendaftaran magang Dinas Kesehatan Kota Banjarmasin.">
        <link rel="icon" type="image/png" href="{{ asset('images/logo-banjarmasin.png') }}">
        <title>Pendaftaran Magang · Dinas Kesehatan Kota Banjarmasin</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-body-tertiary">
        <header>
            <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top" aria-label="Navigasi utama">
                <div class="container py-1">
                    <div class="d-flex align-items-center justify-content-between flex-nowrap flex-grow-1">
                        <a class="navbar-brand d-flex align-items-center gap-2 text-wrap flex-shrink-1 me-2" href="{{ url('/') }}">
                            <img src="{{ asset('images/logo-banjarmasin.png') }}" alt="Logo Pemerintah Kota Banjarmasin" class="app-brand-logo">
                            <span>
                                <span class="d-block fw-bold lh-sm" style="font-size: 0.98rem;">Magang &amp; Absensi Digital</span>
                                <span class="d-block small text-body-secondary lh-sm">Dinas Kesehatan Kota Banjarmasin</span>
                            </span>
                        </a>
                        <button class="navbar-toggler flex-shrink-0 d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#applicationNavigation" aria-controls="applicationNavigation" aria-expanded="false" aria-label="Buka navigasi">
                            <span class="navbar-toggler-icon"></span>
                        </button>
                    </div>
                    <div class="collapse navbar-collapse" id="applicationNavigation">
                        <ul class="navbar-nav me-auto py-2 py-lg-0">
                            <li class="nav-item">
                                <a class="nav-link active fw-medium" aria-current="page" href="{{ route('applications.create') }}">Pendaftaran Magang</a>
                            </li>
                        </ul>
                        <div class="py-2 py-lg-0">
                            <a class="btn btn-primary px-4 py-2" href="{{ route('login') }}">Login Pengguna Internal</a>
                        </div>
                    </div>
                </div>
            </nav>
        </header>

        <main class="container py-4 py-md-5">
            <div class="row justify-content-center">
                <div class="col-12 col-xl-10">
                    <div class="mb-4">
                        <a class="link-primary text-decoration-none" href="{{ url('/') }}">&larr; Beranda</a>
                    </div>

                    <section class="card border-0 shadow-sm mb-4" aria-labelledby="applicationHeading">
                        <div class="card-body p-4 p-md-5">
                            <p class="text-primary fw-semibold text-uppercase small mb-2">Dinas Kesehatan Kota Banjarmasin</p>
                            <h1 class="h2 mb-3" id="applicationHeading">Formulir Pendaftaran Magang</h1>
                            <p class="text-body-secondary mb-4">Lengkapi identitas dan dokumen persyaratan untuk mengajukan pendaftaran magang.</p>
                            @if (session('application_submitted'))
                                <div class="alert alert-success mb-0" role="status">Pendaftaran berhasil dikirim dan menunggu verifikasi Admin.</div>
                            @elseif (session('submission_error'))
                                <div class="alert alert-danger mb-0" role="alert">{{ session('submission_error') }}</div>
                            @endif
                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    <p class="fw-semibold mb-2">Periksa kembali isian berikut:</p>
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    </section>

                    <form method="POST" action="{{ route('applications.store') }}" enctype="multipart/form-data">
                        @csrf
                        <section class="card border-0 shadow-sm mb-4" aria-labelledby="applicantHeading">
                            <div class="card-header bg-white border-0 px-4 px-md-5 pt-4">
                                <p class="text-primary fw-semibold small mb-1">Bagian A</p>
                                <h2 class="h4 mb-0" id="applicantHeading">Identitas calon peserta</h2>
                            </div>
                            <div class="card-body px-4 px-md-5 pb-4">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label for="applicantName" class="form-label">Nama lengkap</label>
                                        <input id="applicantName" name="applicant_name" type="text" class="form-control" value="{{ old('applicant_name') }}" maxlength="255" autocomplete="name" required>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="applicantEmail" class="form-label">Email</label>
                                        <input id="applicantEmail" name="applicant_email" type="email" class="form-control" value="{{ old('applicant_email') }}" maxlength="255" autocomplete="email" required>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="applicantPhone" class="form-label">Nomor telepon</label>
                                        <input id="applicantPhone" name="applicant_phone" type="tel" class="form-control" value="{{ old('applicant_phone') }}" maxlength="32" autocomplete="tel" required>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="educationalInstitution" class="form-label">Nama instansi/sekolah</label>
                                        <input id="educationalInstitution" name="institution_name" type="text" class="form-control" value="{{ old('institution_name') }}" maxlength="255" required>
                                        <div class="form-text">Nama instansi/sekolah diperlukan agar Admin mengetahui asal calon peserta.</div>
                                    </div>
                                </div>
                            </div>
                        </section>
                    <section class="card border-0 shadow-sm mb-4" aria-labelledby="documentsHeading">
                        <div class="card-header bg-white border-0 px-4 px-md-5 pt-4">
                            <p class="text-primary fw-semibold small mb-1">Bagian B</p>
                            <h2 class="h4 mb-0" id="documentsHeading">Dokumen persyaratan</h2>
                        </div>
                        <div class="card-body px-4 px-md-5 pb-4">
                            <article class="border rounded-3 p-3 p-md-4">
                                <div class="d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-2 mb-3">
                                    <div>
                                        <h3 class="h5 mb-2">Surat Rekomendasi</h3>
                                        <p class="text-body-secondary mb-0">Surat Rekomendasi dari instansi/institusi pendidikan yang mempunyai Perjanjian Kerja Sama (PKS) dengan Dinas Kesehatan.</p>
                                    </div>
                                    <span class="badge text-bg-light border align-self-sm-start">PDF, DOC, DOCX</span>
                                </div>
                                <label for="recommendationDocument" class="form-label">Unggah Surat Rekomendasi <span class="text-danger">(wajib)</span></label>
                                <input id="recommendationDocument" name="recommendation_document" type="file" class="form-control" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required aria-describedby="documentUploadHelp">
                                <div id="documentUploadHelp" class="form-text">Format PDF, DOC, atau DOCX. Batas teknis per file {{ number_format(config('intern-applications.uploads.max_file_size_kilobytes') / 1024, 2) }} MB dan total dokumen {{ number_format(config('intern-applications.uploads.max_total_size_kilobytes') / 1024, 2) }} MB. Batas ini merupakan pengamanan operasional aplikasi, bukan ketentuan bisnis pembimbing.</div>
                            </article>
                            <div class="mt-3">
                                <label for="supportingDocuments" class="form-label">Dokumen tambahan <span class="text-body-secondary">(opsional)</span></label>
                                <input id="supportingDocuments" name="supporting_documents[]" type="file" class="form-control" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" multiple aria-describedby="supportingDocumentsHelp">
                                <div id="supportingDocumentsHelp" class="form-text">Format PDF, DOC, atau DOCX. Dokumen tambahan tidak wajib.</div>
                            </div>
                            <div class="alert alert-warning mt-3 mb-0" role="note">
                                Surat Rekomendasi dari instansi/institusi pendidikan yang telah mempunyai Perjanjian Kerja Sama (PKS) dengan Dinas Kesehatan wajib disertakan. Tidak ada dokumen wajib tambahan dan tidak ditetapkan batas jumlah dokumen atau batas ukuran file sebagai ketentuan bisnis. Pengamanan upload operasional aplikasi dapat membatasi ukuran file.
                            </div>
                        </div>
                    </section>

                    <section class="card border-0 shadow-sm" aria-labelledby="submissionHeading">
                        <div class="card-header bg-white border-0 px-4 px-md-5 pt-4">
                            <p class="text-primary fw-semibold small mb-1">Bagian C</p>
                            <h2 class="h4 mb-0" id="submissionHeading">Pengiriman</h2>
                        </div>
                        <div class="card-body px-4 px-md-5 pb-4">
                            <p class="text-body-secondary">Pastikan identitas dan dokumen telah sesuai sebelum mengirim pendaftaran.</p>
                            <button type="submit" class="btn btn-primary btn-lg">Kirim pendaftaran</button>
                        </div>
                    </section>
                    </form>
                </div>
            </div>
        </main>

        <footer class="bg-white border-top mt-5">
            <div class="container py-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                <p class="fw-semibold mb-0">Sistem Informasi Pengelolaan Magang dan Absensi Digital</p>
                <p class="text-body-secondary small mb-0">Dinas Kesehatan Kota Banjarmasin</p>
            </div>
        </footer>
    </body>
</html>
