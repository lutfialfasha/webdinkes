# Product Requirements Document (PRD)

## Sistem Informasi Pengelolaan Magang dan Absensi Digital
### Dinas Kesehatan Kota Banjarmasin

| Metadata | Keterangan |
|---|---|
| Dokumen | Product Requirements Document (PRD) |
| Versi | 1.1 — Manajemen periode magang dengan status otomatis berbasis tanggal |
| Status | Draft kerja; kebutuhan eksplisit dipisahkan dari keputusan yang masih terbuka |
| Produk | Aplikasi web responsif |
| Organisasi pengguna | Dinas Kesehatan Kota Banjarmasin |
| Basis teknis proyek | Laravel 13.42.0, PHP target 8.5.12, MariaDB 10.4.32, Blade, Bootstrap 5, JavaScript |
| Dokumen terkait | `BAB_I_ABSENSI_DIGITAL_DINKES.pdf`, `Analisa Kebutuhan aplikasi.pdf`, `DATABASE_DESIGN_SPECIFICATION.md`, `BUSINESS_RULES_DECISION_REGISTER.md`, `ATTENDANCE_WORKFLOW_SPECIFICATION.md` |

---

## 1. Ringkasan Produk

Sistem Informasi Pengelolaan Magang dan Absensi Digital adalah aplikasi berbasis web untuk mendukung proses pengelolaan peserta magang di Dinas Kesehatan Kota Banjarmasin, mulai dari pendaftaran pihak luar, verifikasi oleh Admin Kepegawaian, pelaksanaan magang, pencatatan kehadiran berbasis geolokasi, pelaporan kegiatan harian, validasi Pembimbing Lapangan, hingga penyusunan rekapitulasi PDF.

Aplikasi ini ditujukan untuk mengurangi proses administrasi manual, mempermudah penelusuran permohonan, meningkatkan keterlacakan kehadiran dan laporan, serta mengurangi pekerjaan rekapitulasi berulang.

## 2. Latar Belakang dan Masalah

Proses yang dijelaskan dalam dokumen kebutuhan masih melibatkan pendaftaran dengan berkas fisik, pencatatan permohonan secara manual, presensi kertas, buku log kegiatan, persetujuan laporan secara fisik, dan rekapitulasi menggunakan Microsoft Excel.

Masalah yang hendak ditangani:

1. Berkas pendaftaran dan status permohonan sulit ditelusuri.
2. Pencatatan jam kehadiran secara manual memiliki risiko kesalahan atau manipulasi.
3. Laporan kegiatan dan proses validasi dapat tertunda.
4. Rekapitulasi kehadiran dan kegiatan membutuhkan pekerjaan manual dan rawan kesalahan input.

## 3. Tujuan Produk

1. Menyediakan pendaftaran magang daring dan pengelolaan berkas secara digital.
2. Membantu Admin Kepegawaian memverifikasi permohonan; sistem membuat akun mahasiswa ketika permohonan diterima.
3. Memvalidasi Check-In dan Check-Out mahasiswa aktif berdasarkan lokasi perangkat dalam radius geofence 50 meter dari titik kantor.
4. Menyediakan pelaporan kegiatan harian secara online, termasuk bukti foto dan proses review Pembimbing Lapangan.
5. Memungkinkan Admin/Pembimbing Utama memperoleh rekap data kehadiran dalam PDF; kebutuhan fungsional menyebut filter nama dan bulan.
6. Mendukung administrasi yang lebih efisien dan mengurangi penggunaan dokumen kertas.

## 4. Pengguna dan Peran

Peran Admin Dinas Kesehatan dan Pembimbing Magang Utama dijalankan oleh orang dan satu akun aplikasi yang sama. Akun tersebut memakai role `admin` untuk mengelola administrasi sekaligus menjalankan fungsi pembimbing utama. Pengelola sistem membuatkan akun Admin berdasarkan data yang diberikan Dinas Kesehatan. Mahasiswa memakai role `student`. Pengawas bidang hanya dicatat namanya sebagai informasi opsional dan tidak memerlukan akun. Calon peserta mengakses formulir publik dan tidak diasumsikan memiliki akun sebelum diterima.

| Aktor/pengguna | Tujuan penggunaan | Hak akses utama |
|---|---|---|
| Calon Peserta Magang | Mengajukan permohonan magang | Mengakses portal publik, mengisi data diri, mengunggah berkas; tidak memerlukan akun untuk mendaftar |
| Admin Dinas Kesehatan / Pembimbing Magang Utama | Mengelola administrasi sekaligus membimbing mahasiswa yang ditugaskan kepadanya | Satu login dan satu akun role `admin`; memverifikasi pendaftaran, mengelola periode/penempatan, memverifikasi tugas luar, meninjau/mengoreksi absensi, memeriksa laporan, melihat daftar hadir dan mencetak rekap |
| Mahasiswa Magang Aktif | Mencatat kehadiran dan kegiatan | Login dengan role `student`, Check-In/Out GPS, membuat laporan kegiatan dan mengunggah foto, melihat catatan dan memberi informasi tanpa mengubah/menghapus absensi |
| Pengawas Bidang | Informasi pegawai yang ditunjuk pada penempatan bila ada | Tidak memiliki akun atau kewenangan aplikasi; nama opsional |

**CONFIRMED BY USER:** fungsi Pembimbing Utama dijalankan oleh akun role `admin` yang sama dengan akun pengelola administrasi. Pengelola sistem membuat akun Admin berdasarkan data dari Dinas Kesehatan. Penugasan pada data periode dapat digunakan untuk membatasi mahasiswa yang dikelola akun tersebut; jangan menganggap setiap akun Admin otomatis menjadi pembimbing semua mahasiswa. Tidak ada akun role supervisor terpisah sebagai bagian dari keputusan terbaru. **Kondisi implementasi yang diperiksa:** `config/roles.php` masih mendefinisikan role `supervisor`; `RequireRole` mengizinkan role yang dikonfigurasi; `routes/web.php` membuat route `/dashboard/supervisor` yang hanya menampilkan placeholder generik, sedangkan route Admin memakai role `admin`. Tidak ditemukan dashboard supervisor khusus. Role/route supervisor tersebut merupakan **LEGACY DESIGN TO REVIEW** dan tidak dihapus pada tahap ini.

### 4.1 Matriks Hak Akses

Matriks berikut mengikuti koreksi matriks aktor-fitur yang disampaikan pengguna dan dicatat dalam DDS.

| Fitur | Calon Peserta | Admin / Pembimbing Utama | Mahasiswa | Pengawas Bidang |
|---|:---:|:---:|:---:|:---:|
| Registrasi dan unggah berkas | x | - | - | - |
| Verifikasi pendaftaran | - | x | - | - |
| Aktivasi akun | - | x | - | - |
| Login dan logout | - | x | x | - |
| Check-In/Out GPS | - | - | x | - |
| Input laporan | - | - | x | - |
| Edit/revisi laporan harian | - | - | x | - |
| Melihat daftar hadir harian sesuai kewenangan | - | x | - | - |
| Verifikasi tugas luar dan koreksi absensi sesuai penugasan | - | x | - | - |
| Memeriksa laporan kegiatan sesuai penugasan | - | x | - | - |
| Cetak rekapitulasi PDF sesuai kewenangan | - | x | - | - |

**Catatan keputusan:** BAB I menyebut manfaat pemantauan status permohonan bagi calon peserta, tetapi matriks akses tidak memberikan hak login kepada calon. Mekanisme pemantauan status (misalnya kode pelacakan tanpa akun) belum ditetapkan. Jangan mengimplementasikan mekanisme tersebut sebagai keputusan final sebelum ditentukan.

## 5. Ruang Lingkup Produk

### 5.1 Termasuk dalam Ruang Lingkup

- Portal pendaftaran publik.
- Formulir data calon peserta dan unggah Surat Rekomendasi dalam format PDF, Word `.doc`, atau Word `.docx`.
- Panel Admin Kepegawaian untuk memeriksa, menerima, atau menolak pendaftaran.
- Satu akun role `admin` untuk mengelola administrasi sekaligus menjalankan fungsi Pembimbing Magang Utama pada internship yang ditugaskan kepadanya.
- Pembuatan akun mahasiswa otomatis setelah pendaftaran diterima. Pembuatan akun tidak berarti sistem otomatis membuat record/periode magang.
- Login, logout, dan dashboard sesuai peran.
- Absensi kantor: Check-In dan Check-Out menggunakan GPS terhadap titik kantor Dinas Kesehatan dengan radius tetap 50 meter.
- Absensi tugas luar untuk kegiatan resmi Dinas Kesehatan di luar radius kantor, dengan Check-In dan Check-Out terpisah serta bukti foto sebelum pengajuan final kepada pembimbing utama.
- Administrasi periode magang oleh Admin berdasarkan informasi yang telah dikonfirmasi.
- Pencatatan waktu absensi berdasarkan waktu server dalam zona WITA.
- Laporan kegiatan harian berbasis teks.
- Unggah foto laporan berformat JPG/PNG dengan ukuran maksimal 2 MB per file.
- Pengiriman laporan untuk diperiksa oleh akun role `admin` yang ditugaskan sebagai Pembimbing Utama, dengan keputusan/catatan sesuai aturan laporan.
- Pemantauan daftar hadir oleh akun Admin/Pembimbing Utama sesuai kewenangan dan penugasan.
- Ekspor rekap kehadiran PDF berdasarkan filter nama dan bulan.
- Notifikasi internal dalam aplikasi untuk versi purwarupa.

### 5.2 Di Luar Ruang Lingkup

- Aplikasi native Android (APK) atau iOS.
- Integrasi database dengan Smart Campus atau sistem akademik perguruan tinggi.
- Pengiriman notifikasi otomatis melalui WhatsApp API atau email selain email aktivasi akun mahasiswa yang saat ini diterapkan sebagai rekomendasi teknis sementara.
- Fitur lain yang tidak dinyatakan dalam kebutuhan awal, kecuali disetujui kemudian melalui perubahan ruang lingkup.

## 6. Alur Pengguna Utama

### 6.1 Pendaftaran Calon Peserta dan Verifikasi Admin

1. Calon peserta membuka halaman pendaftaran publik.
2. Calon peserta wajib mengisi semua field identitas yang tersedia pada prototype: nama lengkap, email, nomor telepon, dan nama instansi/sekolah. Tidak ada field identitas tambahan yang ditetapkan pada tahap ini. Surat Rekomendasi dari instansi/institusi pendidikan yang mempunyai PKS dengan Dinas Kesehatan wajib disertakan dan merupakan satu-satunya dokumen wajib yang telah ditetapkan. Format yang diperbolehkan adalah PDF, Word `.doc`, dan Word `.docx`. Tidak ada batas bisnis untuk jumlah dokumen atau ukuran file yang ditetapkan pembimbing.
3. Sistem menyimpan permohonan dan berkas.
4. Admin membuka panel pendaftaran dan memeriksa data serta berkas, termasuk kesesuaian institusi penerbit Surat Rekomendasi dengan ketentuan PKS. Sistem tidak diasumsikan memiliki integrasi otomatis untuk memeriksa daftar institusi yang mempunyai PKS.
5. Admin menetapkan keputusan menerima atau menolak.
6. Jika diterima, sistem membuat akun mahasiswa secara otomatis dengan role `student`. Pembuatan akun tidak membuat record/periode magang secara otomatis.
7. Implementasi sementara mengirim tautan aktivasi melalui email dengan token Password Broker Laravel sekali pakai dan kedaluwarsa. Mahasiswa menetapkan password sendiri; akun tetap tidak aktif sampai berhasil. Mekanisme email/aktivasi ini tetap rekomendasi teknis sementara, bukan keputusan bisnis pembimbing.
8. Cara calon memeriksa status pendaftaran masih perlu diputuskan.

**Status implementasi saat ini:** halaman pendaftaran publik menerima submission dan dokumen privat. Admin dapat memeriksa serta memutuskan pendaftaran. Pada transisi `pending` ke `accepted`, sistem membuat akun `student` inactive dan menghubungkannya lewat `applicant_id`; penolakan tidak membuat akun. Aktivasi password memakai Password Broker dan tabel `password_reset_tokens` bawaan, tanpa tabel baru. Data accepted lama tidak di-backfill. Pembuatan akun tidak membuat `internship`.

### 6.2 Kehadiran dan Pelaporan Mahasiswa

1. Mahasiswa masuk menggunakan akun aktif.
2. Untuk absensi kantor, mahasiswa melakukan Check-In dan Check-Out berbasis GPS terhadap titik kantor dengan radius tetap 50 meter. Radius tidak dapat diubah tanpa persetujuan pembimbing.
3. Satu mahasiswa hanya memiliki satu sesi absensi kantor pada setiap hari kerja. Satu sesi terdiri dari satu Check-In dan satu Check-Out yang sah. Sistem memakai waktu server.
4. Sebelum Check-Out dicatat, harus terdapat konfirmasi terlebih dahulu. Mahasiswa tidak dapat mengubah atau menghapus catatan Check-In/Check-Out sendiri.
5. Mahasiswa melaporkan Check-Out kantor yang keliru kepada pembimbing utama melalui komunikasi yang berlaku. Pembimbing memeriksa catatan dan dapat membatalkan Check-Out yang keliru, membuka kembali sesi, lalu mahasiswa melakukan Check-Out saat benar-benar selesai.
6. Jika mahasiswa lupa Check-Out atau waktu Check-Out salah, pembimbing utama dapat memperbaiki catatan setelah pemeriksaan berdasarkan informasi yang dapat dipertanggungjawabkan. Waktu aktual tidak boleh diisi otomatis tanpa dasar yang dapat diperiksa. Waktu asli dan hasil koreksi harus tetap dapat ditelusuri.
7. Setiap koreksi menyimpan referensi catatan, nilai sebelum dan sesudah, jenis tindakan, alasan, identitas pembimbing, dan waktu server. Catatan asli tidak dihapus atau ditimpa tanpa jejak.
8. Jika GPS tidak memenuhi validasi, sistem tidak langsung menyatakan kehadiran berhasil. Mahasiswa dapat mengajukan pengecualian/koreksi dengan alasan dan bukti bila diperlukan; Admin melalui fungsi Pembimbing Utama memeriksa dan memutuskan. Kehadiran baru sah setelah disetujui. Proses ini berbeda dari koreksi Check-Out biasa.
9. Untuk kegiatan resmi Dinas Kesehatan di luar radius kantor, mahasiswa tidak perlu menyiapkan titik GPS sementara. Mahasiswa melakukan Check-In secara terpisah saat kegiatan dimulai dan Check-Out saat kegiatan selesai.
10. Mahasiswa wajib melampirkan sekurang-kurangnya satu foto dokumentasi yang menunjukkan dirinya berada di lokasi kegiatan tugas luar ketika kegiatan berlangsung. Surat undangan tidak diwajibkan.
11. Foto boleh diunggah setelah Check-Out. Pengajuan dapat disiapkan sebelum atau selama kegiatan, tetapi pengajuan final kepada pembimbing hanya dapat dilakukan setelah Check-In, Check-Out, dan minimal satu bukti foto tersedia.
12. Pembimbing utama menjadi satu-satunya verifier tugas luar; fungsi tersebut dijalankan oleh akun Admin yang sama. Verifikasi tidak harus berlangsung seketika saat kegiatan berlangsung. Pengawas bidang bukan verifier.
13. Catatan atau permintaan penjelasan jika bukti bermasalah dapat dipertimbangkan; rincian hak, status, dan alurnya belum diputuskan. Alur revisi dokumen yang kompleks bukan proses utama yang ditetapkan.
14. Waktu Check-In/Check-Out absensi kantor berasal dari waktu server dengan acuan WITA. Cara mencatat waktu persiapan/pengajuan tugas luar yang dimulai sebelum kegiatan masih perlu diputuskan.

### 6.3 Manajemen Periode Magang

1. Admin menginput periode magang secara manual berdasarkan informasi yang telah dikonfirmasi.
2. Informasi periode mencakup tanggal mulai, tanggal selesai, unit/bidang penempatan, satu pembimbing utama, dan nama pengawas bidang opsional jika ada.
3. Sistem tidak diasumsikan membaca tanggal secara otomatis dari Surat Rekomendasi.
4. Satu akun mahasiswa dapat memiliki beberapa riwayat internship. Apakah beberapa periode boleh aktif pada waktu yang sama masih menunggu keputusan.

**Status periode — CONFIRMED BY USER:** nilai `upcoming` (Belum Dimulai), `active` (Sedang Berlangsung), dan `completed` (Selesai) ditentukan dari tanggal periode menurut zona waktu aplikasi `Asia/Makassar`. `upcoming` berlaku sebelum tanggal mulai; `active` berlaku sejak tanggal mulai sampai dengan tanggal selesai (inklusif); `completed` berlaku setelah tanggal selesai. Status bukan input Admin dan berbeda dari status pendaftaran. Implementasi menyimpan status turunan ketika record dibuat atau tanggalnya disimpan ulang, serta menghitung status saat ini saat ditampilkan agar pergantian hari tidak membutuhkan penyuntingan record atau scheduler.

**Kondisi implementasi Tahap 4B:** Admin dapat membuat periode secara manual untuk pendaftaran `accepted` yang terhubung dengan akun `student` aktif dan memilih satu akun Admin aktif sebagai Pembimbing Utama. Tanggal selesai tidak boleh sebelum tanggal mulai; unit/bidang wajib, nama Pengawas Bidang opsional. Pembuatan dilakukan dalam transaksi. Sistem tidak mengubah keputusan pendaftaran, membuat akun, atau mencatat absensi/laporan sebagai efek samping. Halaman daftar dan detail menampilkan status periode dinamis. Tidak ada migration baru pada tahap ini.

### 6.4 Peninjauan oleh Admin / Pembimbing Utama

1. Admin login menggunakan satu akun role `admin`.
2. Admin melihat daftar hadir mahasiswa yang ditugaskan kepadanya sebagai Pembimbing Utama.
3. Admin membuka dan memeriksa laporan kegiatan mahasiswa.
4. Admin memverifikasi absensi tugas luar dan meninjau/mengoreksi absensi kantor sesuai kewenangan yang telah ditetapkan.
5. Admin memberikan keputusan dan/atau catatan laporan.
6. Mahasiswa dapat melihat hasil review dan melakukan revisi jika diminta.
7. Admin dapat mencetak rekapitulasi evaluasi akhir dalam PDF.

## 7. Kebutuhan Fungsional

Persyaratan diberi ID agar dapat ditelusuri ke pengujian. Prioritas awal: **P0** = inti untuk alur utama; **P1** = penting untuk menyelesaikan operasional; **TBD** = bergantung pada keputusan bisnis yang belum ditetapkan.

| ID | Kebutuhan | Aktor | Prioritas | Sumber/Status |
|---|---|---|---|---|
| FR-REG-01 | Sistem menyediakan halaman pendaftaran publik. | Calon | P0 | KF-01, eksplisit |
| FR-REG-02 | Sistem menerima nama lengkap, email, nomor telepon, nama instansi/sekolah, dan Surat Rekomendasi dari instansi/institusi pendidikan yang memiliki PKS dengan Dinas Kesehatan. Semua field identitas pada prototype wajib diisi. Format dokumen yang diperbolehkan adalah PDF, `.doc`, dan `.docx`. | Calon | P0 | Dikonfirmasi pembimbing. Tidak ada dokumen wajib tambahan, batas maksimal jumlah dokumen, atau batas ukuran bisnis. Terapkan pengamanan teknis upload yang wajar secara terpisah dari batas bisnis. |
| FR-ADM-01 | Admin dapat melihat dan memeriksa daftar permohonan serta berkas yang diunggah. | Admin | P0 | KF-02, eksplisit |
| FR-ADM-02 | Admin dapat menerima atau menolak permohonan. | Admin | P0 | KF-02, eksplisit |
| FR-ADM-03 | Saat Admin menerima permohonan, sistem membuat akun mahasiswa role `student` dalam keadaan inactive dan menautkannya ke permohonan. | Admin/Sistem | P0 | Diimplementasikan pada transisi pending→accepted. Konflik email membatalkan transaksi; penolakan tidak membuat akun. Tidak mencakup record/periode `internship`. |
| FR-AUTH-01 | Admin/Pembimbing Utama dan mahasiswa dapat login dan logout dengan akun sesuai role. Fungsi Pembimbing Utama memakai akun role `admin` yang sama dengan administrasi. | Admin/Pembimbing Utama, Mahasiswa | P0 | Matriks akses dan keputusan **CONFIRMED BY USER** |
| FR-AUTH-02 | Sistem mengarahkan pengguna ke dashboard sesuai peran dan membatasi akses fitur berdasarkan peran. | Semua pengguna login | P0 | KF-03, eksplisit |
| FR-AUTH-03 | Mahasiswa mengaktifkan akun dengan menetapkan password melalui tautan email bertoken, satu kali, dan kedaluwarsa. | Mahasiswa/Sistem | P0 | Rekomendasi teknis sementara yang diimplementasikan; transport email perlu dikonfigurasi. Akun inactive sampai berhasil. |
| FR-ATT-01 | Mahasiswa aktif dapat meminta lokasi perangkat melalui Browser Geolocation untuk absensi. | Mahasiswa | P0 | KF-04, eksplisit |
| FR-ATT-02 | Absensi kantor menerima Check-In/Out berdasarkan titik kantor Dinas Kesehatan dengan radius tetap 50 meter. Radius tidak boleh berbeda tanpa persetujuan pembimbing. | Mahasiswa/Sistem | P0 | Dikonfirmasi pembimbing; absensi tugas luar merupakan alur terpisah di luar geofence kantor. |
| FR-ATT-03 | Sistem merekam waktu absensi menggunakan waktu server dengan acuan WITA, bukan jam perangkat pengguna. | Sistem | P0 | KF-05, eksplisit |
| FR-ATT-04 | Akun role `admin` yang ditugaskan sebagai Pembimbing Utama dapat melihat daftar hadir mahasiswa sesuai penugasan. | Admin/Pembimbing Utama | P0 | Matriks akses dan keputusan **CONFIRMED BY USER** |
| FR-ATT-05 | Absensi tugas luar digunakan untuk kegiatan resmi Dinas Kesehatan di luar radius kantor. Check-In dilakukan saat kegiatan dimulai dan Check-Out saat kegiatan selesai, sebagai tindakan terpisah; tidak perlu membuat titik GPS sementara. | Mahasiswa | P0 | Dikonfirmasi pembimbing. Penggunaan GPS perangkat pada titik tugas luar belum ditetapkan. |
| FR-ATT-06 | Pengajuan final tugas luar mensyaratkan Check-In, Check-Out, dan minimal satu foto yang menunjukkan mahasiswa berada di lokasi ketika kegiatan berlangsung. Foto dapat diunggah setelah Check-Out; Surat undangan tidak diwajibkan. | Mahasiswa | P0 | Dikonfirmasi pembimbing. Format foto dan limit operasional upload masih pending. |
| FR-ATT-07 | Pembimbing utama adalah satu-satunya verifier tugas luar; fungsi ini dijalankan oleh akun role `admin` yang sama dengan akun administrasi. Verifikasi tidak harus seketika. Pengawas bidang bukan verifier. | Admin/Pembimbing Utama | P0 | Kewenangan tunggal dikonfirmasi pembimbing; identitas Admin dan Pembimbing Utama sebagai satu orang/satu akun dikonfirmasi pengguna. Catatan/permintaan klarifikasi dapat dipertimbangkan, alurnya belum diputuskan. |
| FR-ATT-08 | Setiap mahasiswa memiliki paling banyak satu sesi absensi kantor per hari kerja; sesi sah terdiri dari satu Check-In dan satu Check-Out sah. Harus ada konfirmasi sebelum Check-Out dicatat. Waktu catatan berasal dari server. | Mahasiswa/Sistem | P0 | **CONFIRMED BY USER.** Kriteria hari kerja dan cara menjamin satu sesi bersama alur tugas luar perlu ditetapkan dalam desain. |
| FR-ATT-09 | Mahasiswa tidak dapat mengubah atau menghapus catatan Check-In/Check-Out. Pembimbing utama (akun role `admin` yang sama) dapat meninjau, membatalkan Check-Out keliru/membuka kembali sesi, atau mengoreksi Check-Out lupa/salah setelah pemeriksaan dan berdasarkan informasi yang dapat dipertanggungjawabkan. | Mahasiswa/Admin-Pembimbing Utama | P0 | **CONFIRMED BY USER.** Simpan nilai asli dan hasil koreksi, alasan, tindakan, pembimbing, serta waktu server; tidak boleh menghapus jejak. |
| FR-ATT-10 | Kehadiran yang gagal validasi GPS tidak dianggap berhasil. Mahasiswa dapat meminta pengecualian/koreksi dengan alasan dan bukti bila diperlukan; Admin dalam fungsi Pembimbing Utama memeriksa dan menyetujui sebelum kehadiran sah. | Mahasiswa/Admin-Pembimbing Utama | P0 | **CONFIRMED BY USER.** Jalur ini berbeda dari koreksi Check-Out biasa; verifier adalah akun Admin/Pembimbing Utama yang ditugaskan. |
| FR-INT-01 | Admin menginput periode secara manual dengan tanggal mulai/selesai, unit/bidang, satu pembimbing utama, dan nama pengawas bidang opsional. | Admin | P0 | Dikonfirmasi pembimbing. Sistem tidak membaca tanggal otomatis dari Surat Rekomendasi. |
| FR-INT-02 | Satu akun mahasiswa dapat memiliki beberapa riwayat internship. | Mahasiswa/Admin | P1 | Dikonfirmasi pembimbing; jumlah periode aktif bersamaan masih TBD. |
| FR-REP-01 | Mahasiswa dapat membuat dan mengirim laporan kegiatan harian berbasis teks. | Mahasiswa | P0 | Alur sistem, eksplisit |
| FR-REP-02 | Mahasiswa dapat mengunggah foto dokumentasi JPG/PNG maksimal 2 MB per file. | Mahasiswa | P0 | KF-06, eksplisit |
| FR-REP-03 | Mahasiswa dapat memperbaiki laporan jika diminta pembimbing. | Mahasiswa | P0 | Matriks akses dan alur, eksplisit |
| FR-REV-01 | Akun role `admin` yang ditugaskan sebagai Pembimbing Utama dapat meninjau laporan, memberikan keputusan, dan menambahkan catatan. | Admin/Pembimbing Utama | P0 | KF-07; satu akun sesuai keputusan **CONFIRMED BY USER**; istilah/status final TBD |
| FR-REV-02 | Sistem menyampaikan hasil review kepada mahasiswa melalui mekanisme internal aplikasi. | Sistem, Mahasiswa | P1 | Implikasi alur; bentuk notifikasi TBD |
| FR-PDF-01 | Admin dapat mengekspor rekap data absensi ke PDF dengan filter nama dan bulan. | Admin | P1 | KF-08 dan matriks, eksplisit |
| FR-PDF-02 | Akun role `admin` yang ditugaskan sebagai Pembimbing Utama dapat mencetak rekapitulasi evaluasi akhir dalam PDF sesuai kewenangannya. | Admin/Pembimbing Utama | P1 | Matriks dan alur sistem; satu akun sesuai keputusan **CONFIRMED BY USER** |
| FR-STATUS-01 | Calon peserta dapat memantau status permohonan. | Calon | TBD | Disebut di BAB I; mekanisme dan akses bertentangan dengan matriks |
| FR-NOTIF-01 | Sistem menyediakan notifikasi internal untuk purwarupa, tanpa email/WhatsApp otomatis. | Pengguna portal | P1 | Batasan sistem, eksplisit; penerima dan bentuk TBD |

## 8. Kriteria Penerimaan Tingkat Fitur

Kriteria berikut menjadi dasar pengujian. Kriteria yang bergantung pada keputusan bisnis ditandai TBD dan tidak boleh dianggap final sebelum keputusan tersedia.

| ID Uji | Fitur | Kriteria penerimaan |
|---|---|---|
| AC-REG-01 | Pendaftaran publik | Formulir meminta nama lengkap, email, nomor telepon, dan nama instansi/sekolah; semuanya wajib diisi. Surat Rekomendasi dari instansi/institusi pendidikan yang memiliki PKS dengan Dinas Kesehatan wajib disertakan. Tidak ada dokumen wajib tambahan. Format yang diperbolehkan adalah PDF, Word `.doc`, dan Word `.docx`. Tidak ada batas bisnis jumlah dokumen atau ukuran file; pengamanan teknis upload tetap diterapkan dan tidak boleh disebut sebagai ketentuan pembimbing. Admin memeriksa kesesuaian institusi penerbit dengan ketentuan PKS; tidak diasumsikan ada pemeriksaan otomatis daftar institusi PKS. |
| AC-ADM-01 | Verifikasi | Admin yang berwenang dapat membuka permohonan dan berkasnya; pengguna tanpa hak admin tidak dapat mengakses panel verifikasi. |
| AC-ADM-02 | Keputusan | Admin dapat menyimpan keputusan terima/tolak. Keputusan tercatat dan dapat ditelusuri. |
| AC-ADM-03 | Pembuatan akun setelah penerimaan | Transisi pending ke accepted membuat satu akun `student` inactive dan mengisi `applicant_id`; konflik email membatalkan penerimaan. Penolakan tidak membuat akun. Akun tidak membuat `internship`. Aktivasi email dan set password menggunakan rekomendasi teknis sementara. |
| AC-AUTH-01 | Hak akses | Pengguna yang login hanya dapat mengakses dashboard dan tindakan yang diizinkan untuk perannya. Akses URL langsung tanpa hak harus ditolak. |
| AC-ATT-01 | Absensi kantor | Check-In/Out meminta lokasi Browser Geolocation dan server memvalidasi koordinat kantor (-3.336911, 114.631849), radius maksimal 50 meter, dan akurasi maksimal 30 meter pada setiap tindakan. GPS gagal, akurasi tidak memenuhi batas, atau lokasi di luar radius tidak membuat absensi valid. Kriteria dan bukti pengecualian GPS tetap perlu ditetapkan. |
| AC-ATT-02 | Waktu | Waktu absensi berasal dari server dan tampil konsisten dalam WITA. Jam perangkat tidak digunakan sebagai sumber waktu absensi. |
| AC-ATT-03 | Absensi tugas luar | Check-In dan Check-Out terpisah; pengajuan final belum dapat dikirim tanpa kedua waktu dan minimal satu foto dokumentasi lokasi kegiatan. Foto boleh ditambahkan setelah Check-Out dan undangan tidak wajib. Status/persistensi yang dibutuhkan perlu didukung schema hasil desain berikutnya. |
| AC-ATT-04 | Verifikasi tugas luar | Hanya akun Admin yang ditugaskan sebagai Pembimbing Utama yang dapat memverifikasi; keduanya merupakan fungsi satu akun. Verifikasi tidak dipersyaratkan berlangsung seketika. Pengawas bidang tidak dapat bertindak sebagai verifier. Alur penanganan pending/klarifikasi TBD. |
| AC-ATT-05 | Sesi kantor dan konfirmasi Check-Out | Maksimal satu sesi kantor per mahasiswa per hari kerja; satu Check-In dan satu Check-Out sah; sebelum Check-Out dicatat harus ada konfirmasi; waktu berasal dari server. Mahasiswa tidak memiliki operasi edit/hapus. |
| AC-ATT-06 | Koreksi dan pembukaan kembali | Pembimbing utama dapat melakukan tindakan koreksi setelah memeriksa informasi yang dapat dipertanggungjawabkan. Log menyimpan nilai sebelum/sesudah, tindakan, alasan, pembimbing, dan waktu server; catatan asli tetap dapat ditelusuri. |
| AC-ATT-07 | Pengecualian GPS | Validasi GPS gagal tidak otomatis menghasilkan kehadiran berhasil. Kehadiran menjadi sah hanya setelah pengecualian/koreksi beralasan diperiksa dan disetujui akun role `admin` yang bertindak sebagai Pembimbing Utama; pengawas bidang tidak memiliki akses aplikasi. |
| AC-INT-01 | Periode magang | Admin mengisi tanggal mulai, tanggal selesai, unit/bidang, dan nama pengawas bidang opsional, serta menetapkan akun role `admin` sebagai Pembimbing Utama pada internship yang ditugaskan. Tidak ada ekstraksi tanggal otomatis dari berkas. Satu mahasiswa dapat memiliki beberapa riwayat periode; periode aktif bersamaan TBD. |
| AC-REP-01 | Laporan dan foto | Mahasiswa dapat menulis laporan dan mengunggah JPG/PNG maksimal 2 MB per file. File dengan format atau ukuran yang tidak sesuai ditolak. |
| AC-REV-01 | Review | Akun role `admin` yang ditugaskan sebagai Pembimbing Utama dapat meninjau laporan dan memberikan keputusan/catatan. Mahasiswa dapat melihat hasil review dan melakukan revisi jika diminta. |
| AC-PDF-01 | Ekspor | Admin dapat menghasilkan PDF berdasarkan nama dan bulan; hasil memuat data sesuai filter dan hak akses. |
| AC-PDF-02 | Ekspor oleh Admin/Pembimbing Utama | Akun Admin yang ditugaskan dapat menghasilkan rekap evaluasi mahasiswa bimbingannya. Format akhir mengikuti standar instansi yang perlu disediakan. |
| AC-STATUS-01 | Status calon | TBD: tentukan metode pemeriksaan status tanpa memberi akses login yang bertentangan dengan matriks, atau revisi matriks secara resmi. |

## 9. Kebutuhan Non-Fungsional

### 9.1 Kebutuhan yang Bersumber dari Dokumen

- **NFR-01 Platform:** aplikasi dibangun berbasis web, bukan aplikasi native Android/iOS.
- **NFR-02 Responsif:** halaman dapat digunakan melalui browser desktop dan browser mobile.
- **NFR-03 Geolokasi:** ketepatan deteksi lokasi bergantung pada kualitas sensor GPS perangkat dan koneksi internet.
- **NFR-04 Waktu:** absensi menggunakan waktu lokal server WITA untuk mengurangi manipulasi jam perangkat.
- **NFR-05 Integrasi:** sistem tidak terintegrasi dengan database Smart Campus.
- **NFR-06 Notifikasi:** versi purwarupa menggunakan notifikasi internal tanpa WhatsApp API atau email otomatis.

### 9.2 Rekomendasi Teknis untuk Implementasi

Butir berikut merupakan rekomendasi teknis, bukan persyaratan bisnis eksplisit:

- Terapkan autentikasi dan otorisasi server-side; jangan hanya menyembunyikan menu berdasarkan role.
- Simpan dokumen dan foto di private storage; akses unduh/tampil harus melalui pemeriksaan otorisasi.
- Validasi MIME/konten dan ukuran file di server, bukan hanya berdasarkan ekstensi atau nama file browser.
- Gunakan nama file internal yang dibuat server dan simpan nama asli hanya sebagai metadata.
- Simpan koordinat, akurasi, jarak, hasil validasi, serta input titik/radius yang digunakan untuk audit kehadiran, setelah kebijakan retensi disetujui.
- Jangan mengklaim Browser Geolocation sepenuhnya mencegah spoofing atau manipulasi lokasi.
- Terapkan proteksi CSRF, validasi input, rate limiting untuk login dan mekanisme pemeriksaan status, serta hash kata sandi menggunakan fasilitas Laravel.
- Catat aktor dan waktu untuk keputusan Admin serta review oleh akun role `admin` yang ditugaskan sebagai Pembimbing Utama.
- Pisahkan konfigurasi rahasia dari source control; jangan commit kredensial database.

## 10. Aturan Bisnis dan Keputusan yang Masih Terbuka

Tidak semua rincian operasional ditentukan oleh dokumen awal. Hal-hal berikut harus tetap dianggap terbuka, meskipun pengerjaan fitur lain dapat dimulai secara bertahap:

1. Apakah calon peserta tidak login dan memeriksa status menggunakan kode pelacakan, atau kebutuhan akses calon diubah.
2. Aturan pendaftaran ganda dan penanganannya. Field identitas yang saat ini tersedia—nama lengkap, email, nomor telepon, dan nama instansi/sekolah—telah dikonfirmasi wajib; tidak ada field tambahan yang boleh diasumsikan.
3. Apakah dokumen opsional selain Surat Rekomendasi boleh diunggah dan bagaimana penanganannya. Surat Rekomendasi adalah satu-satunya dokumen wajib yang telah ditetapkan; format PDF, `.doc`, dan `.docx` telah dikonfirmasi. Tidak ada batas bisnis jumlah dokumen atau ukuran file; pengamanan teknis upload ditetapkan sebagai kontrol implementasi, bukan keputusan pembimbing.
4. Daftar status pendaftaran dan apakah permintaan perbaikan berkas diperlukan.
5. Cara menyampaikan informasi login, aktivasi akun, dan penetapan/reset password. Pembuatan akun otomatis saat permohonan diterima sudah terkonfirmasi dan bukan lagi keputusan pending.
6. Satu atau beberapa periode magang untuk satu permohonan.
7. Setiap penempatan memiliki satu pembimbing utama; prosedur pergantian/serah-terima pembimbing bila terjadi masih pending.
8. Jumlah sesi absensi per hari dan jam kerja yang berlaku.
9. Kriteria dan bukti pengecualian GPS. Ambang akurasi maksimal 30 meter untuk absensi kantor telah diterapkan; GPS gagal validasi tidak otomatis sah dan pengecualian/koreksi harus disetujui Pembimbing Utama. Radius kantor tetap 50 meter.
10. Apakah koordinat GPS perangkat tetap direkam saat tugas luar, mengingat absensi tersebut dilakukan di luar radius kantor dan bukti foto diwajibkan.
11. Format foto bukti tugas luar, batas operasional ukuran/jumlah file, dan masa retensi. Batas tersebut belum ditetapkan; jangan menganggap format JPG/PNG atau limit laporan sebagai keputusan untuk tugas luar.
12. Cara menyimpan waktu saat persiapan pengajuan dimulai sebelum kegiatan. Check-In saat kegiatan dimulai dan Check-Out saat selesai tetap terpisah; arti waktu draft, waktu final submit, dan pengaruhnya pada rekap masih perlu diputuskan.
13. Status dan penanganan pengajuan yang menunggu verifikasi, termasuk proses jika pembimbing belum meninjau. Verifikasi tidak harus seketika saat kegiatan berlangsung.
14. Apakah pembimbing utama dapat meminta klarifikasi bila bukti tidak memadai dan bentuk minimal catatannya. Alur revisi dokumen yang kompleks bukan proses utama yang ditetapkan.
15. Aturan terlambat, izin, sakit, serta koreksi di luar pembatalan/koreksi Check-Out dan pengecualian GPS yang telah diputuskan.
16. Apakah satu mahasiswa boleh memiliki lebih dari satu internship aktif dalam rentang waktu yang sama. Beberapa riwayat internship untuk satu akun sudah dikonfirmasi.
17. Mekanisme perubahan/serah-terima pembimbing utama pada suatu periode bila kondisi itu terjadi.
18. Strategi penyimpanan timestamp: UTC disimpan lalu ditampilkan sebagai WITA, atau pilihan lain yang disetujui. Waktu absensi kantor memakai waktu server dengan acuan WITA.
19. Penyelarasan PHP CLI dan runtime web dengan target proyek PHP 8.5.12.
20. Definisi hari kerja untuk batas satu sesi kantor, termasuk hari libur/akhir pekan dan kemungkinan sesi jenis lain pada tanggal yang sama.
21. Sumber informasi yang dapat dipertanggungjawabkan untuk koreksi Check-Out yang lupa/salah dan bukti yang diperlukan untuk pengecualian GPS; mekanisme komunikasi mahasiswa kepada pembimbing juga belum ditentukan.
22. Cakupan penugasan pembimbing di antara akun Admin bila terdapat lebih dari satu akun: batasi data mahasiswa berdasarkan internship yang ditugaskan, atau tentukan cakupan lain. Jangan otomatis memberi semua Admin akses pembimbing untuk seluruh mahasiswa.

Keputusan dicatat dalam `docs/BUSINESS_RULES_DECISION_REGISTER.md`. Ketika pembimbing memberikan koreksi, PRD dan DDS harus diperbarui secara konsisten.

### 10.1 IMPLEMENTATION READINESS AND NEXT STEPS

| Status | Ketentuan |
|---|---|
| **CONFIRMED BY SUPERVISOR** | Ketentuan pendaftaran dan provisioning yang telah tercatat di atas. Absensi kantor memakai Check-In/Check-Out GPS terhadap titik kantor dengan radius tetap 50 m. Absensi tugas luar resmi di luar radius tidak memerlukan titik GPS sementara; Check-In dan Check-Out terpisah, masing-masing saat kegiatan dimulai/selesai; final submit memerlukan minimal satu foto yang memperlihatkan mahasiswa di lokasi saat kegiatan, boleh diunggah setelah Check-Out; undangan tidak wajib; pembimbing utama satu-satunya verifier dan verifikasi tidak harus seketika. Setiap periode diinput Admin manual dengan tanggal mulai/selesai, unit/bidang, satu pembimbing utama, dan nama pengawas bidang opsional. Satu akun dapat memiliki beberapa riwayat internship. |
| **CONFIRMED BY USER** | Admin Dinas Kesehatan dan Pembimbing Magang Utama adalah orang yang sama dan memakai satu akun role `admin`; pengelola sistem membuat akun dari data Dinas Kesehatan. Akun itu melakukan verifikasi pendaftaran, pengelolaan periode/penempatan, verifikasi tugas luar, peninjauan/koreksi absensi, serta pemeriksaan laporan. Mahasiswa memakai role `student`; pengawas bidang tidak memerlukan akun dan hanya nama opsional. |
| **CONFIRMED BY USER** | Satu sesi absensi kantor per mahasiswa per hari kerja dengan satu Check-In dan satu Check-Out sah; konfirmasi sebelum Check-Out; waktu dari server; mahasiswa tidak dapat mengubah/menghapus catatan. Pembimbing utama dapat meninjau dan mengoreksi setelah pemeriksaan, termasuk membatalkan Check-Out keliru/membuka kembali sesi atau memperbaiki Check-Out lupa/salah; seluruh koreksi menyimpan nilai sebelum/sesudah, tindakan, alasan, pembimbing, dan waktu server tanpa menghapus catatan asli. GPS gagal validasi tidak otomatis sah; pengecualian/koreksi beralasan harus disetujui pembimbing utama. |
| **TEMPORARY TECHNICAL RECOMMENDATION** | Tautan email memakai token Password Broker sekali pakai/kedaluwarsa, password ditetapkan mahasiswa, dan password tidak dikirim. Ini telah diimplementasikan sementara, tetapi bukan keputusan bisnis pembimbing. Pengiriman ulang dibatasi dan mengganti token lama. Mailer `log` tidak digunakan untuk token; SMTP (`MAIL_HOST`, `MAIL_PORT`, kredensial, enkripsi, `MAIL_FROM_ADDRESS`/`MAIL_FROM_NAME`) dan `APP_URL` HTTPS perlu dikonfigurasi untuk deployment. Limit upload tetap proteksi operasional, bukan batas bisnis. |
| **BUSINESS DECISION PENDING** | Definisi hari kerja dan sumber informasi/bukti yang dapat dipertanggungjawabkan untuk koreksi Check-Out atau pengecualian GPS; mekanisme komunikasi untuk memberitahu pembimbing; aturan terlambat, izin, sakit, dan koreksi lain; serta seluruh keputusan pendaftaran, tugas luar, periode, dan operasional yang tercantum pada bagian 10. |
| **CONFIRMED BY USER** | Status periode magang ialah `upcoming`, `active`, dan `completed`, dihitung otomatis dari tanggal mulai/selesai menurut `Asia/Makassar`; tanggal selesai inklusif untuk `active`. Status periode berbeda dari `pending`, `accepted`, atau `rejected` pada pendaftaran. |
| **IMPLEMENTATION REQUIREMENT** | Status periode tidak diinput manual. Saat dibuat atau tanggal disimpan ulang, aplikasi menyimpan kode status hasil kalkulasi; daftar dan detail menghitung status saat ini dari tanggal agar tetap benar saat hari berganti tanpa edit atau scheduler. Pembuatan divalidasi terhadap pendaftaran accepted, akun student aktif, dan Pembimbing Utama Admin aktif serta disimpan dalam transaksi. Periode tidak otomatis membuat akun/absensi/laporan dan tidak mengubah status pendaftaran. |
| **IMPLEMENTATION REQUIREMENT** | Schema `attendance_records` belum menjamin satu sesi kantor per hari (indeks hari saat ini non-unik), tidak menyimpan riwayat pembatalan/pembukaan kembali/koreksi, alasan, actor pembimbing, waktu koreksi, atau permintaan/keputusan pengecualian GPS. Rancang penyimpanan audit append-only, pembatasan unik yang terlingkup pada sesi kantor, otorisasi role `admin` sesuai penugasan internship, dan workflow pengecualian. Relasi Admin Pembimbing ke `internships.primary_supervisor_id` sudah tersedia. |
| **LEGACY DESIGN TO REVIEW** | Konfigurasi aplikasi masih memiliki role `supervisor` dan route `/dashboard/supervisor` menuju placeholder generik. Audit kode/route pada tahap ini hanya mendokumentasikan keberadaan dan penggunaannya; jangan menghapus role atau route sebelum audit dampak terpisah. |

Urutan backend yang direkomendasikan:

1. Submission publik, validasi wajib, upload privat, dan integrasi daftar/detail Admin telah selesai; pertahankan tes keamanan file dan akses.
2. Keputusan Admin atomik dengan row locking; provisioning `student` inactive hanya pada pending→accepted telah selesai, termasuk konflik email dan relasi `applicant_id`.
3. Aktivasi password via Password Broker dan pengiriman ulang telah selesai sebagai rekomendasi sementara; konfigurasi mail non-log dan URL produksi tetap perlu disiapkan sebelum digunakan.
4. Lanjutkan finalisasi keputusan status pendaftaran, aturan pendaftaran ganda, akses cek status, dan keputusan bisnis lain yang masih pending.
5. Setelah kebijakan pembimbing ditentukan, evaluasi apakah email aktivasi sementara perlu dipertahankan atau diubah; jangan membuat `internship` otomatis tanpa keputusan.
6. Jalankan pengujian integrasi penuh dan uji manual email pada mail catcher/SMTP yang aman sebelum deployment.

## 11. Keterkaitan dengan Desain Database

DDS saat ini mengusulkan 11 tabel bisnis: `users`, `intern_applications`, `application_documents`, `internships`, `attendance_records`, `daily_reports`, `report_versions`, `report_attachments`, `report_reviews`, `notifications`, dan `institution_settings`.

PRD mendefinisikan perilaku produk; DDS mendefinisikan struktur penyimpanan. PRD tidak mengunci semua kolom atau constraint. Perubahan database harus mengikuti kebutuhan yang telah disepakati dan dicatat dalam DDS terlebih dahulu.

Migration Laravel bawaan yang sudah berjalan tidak boleh diedit untuk mengubah struktur historis. Perubahan terhadap tabel bawaan, seperti penambahan role atau status aktif pada `users`, dilakukan melalui migration baru setelah implementasi disetujui.

## 12. Teknologi dan Lingkungan Proyek

| Komponen | Kondisi/target |
|---|---|
| Framework backend | Laravel 13.42.0 |
| PHP | Target CLI/runtime 8.5.12 |
| Database | MariaDB 10.4.32 melalui XAMPP, koneksi Laravel `mysql` |
| Frontend | Blade, Bootstrap 5, JavaScript |
| Zona waktu bisnis | `Asia/Makassar` (WITA) |
| Platform | Web responsif untuk browser desktop dan mobile |

Kondisi proyek yang dilaporkan: project Laravel telah dibuat; database `absensi_dinkes` telah dibuat dan dikonfigurasi; tiga migration bawaan Laravel telah berjalan. Status aktual harus diperiksa kembali di terminal sebelum membuat migration bisnis.

## 13. Prioritas dan Tahapan Implementasi

Tahapan berikut adalah urutan kerja yang disarankan, bukan janji bahwa semua rincian pending telah diputuskan.

| Tahap | Hasil yang ditargetkan | Ketergantungan |
|---|---|---|
| 0. Pemeriksaan fondasi | PHP CLI 8.5.12 aktif, koneksi DB dan migration bawaan terverifikasi, baseline repo bersih | Tidak mengubah skema |
| 1. Finalisasi spesifikasi minimum | PRD dan DDS sinkron; keputusan yang diperlukan untuk skema awal ditandai; asumsi dicatat | Review dokumen |
| 2. Database awal | Migration tambahan untuk tabel yang telah disepakati; model, relasi, factory/seeder | Skema disetujui; migration lama dipertahankan |
| 3. Autentikasi dan role | Login, logout, role middleware, dashboard dasar | Struktur user dan role ditetapkan |
| 4. Pendaftaran dan verifikasi | Form pendaftaran, unggah PDF/Word (`.doc`, `.docx`), panel admin, keputusan, pembuatan akun | Status pendaftaran final ditetapkan; field identitas dan dokumen wajib sudah dikonfirmasi |
| 5. Absensi GPS | Check-In/Out, geofence, pencatatan waktu dan audit lokasi | Titik kantor, aturan Check-Out dan sesi disepakati |
| 6. Laporan dan review | Form laporan, foto, review, catatan, revisi | Status laporan dan keputusan versioning ditetapkan |
| 7. Rekap PDF dan notifikasi | Filter nama/bulan, PDF, notifikasi internal | Format rekap dan penerima notifikasi dikonfirmasi |
| 8. Pengujian dan demonstrasi | Skenario end-to-end untuk pendaftar publik, akun Admin/Pembimbing Utama, mahasiswa, dan penanganan nama Pengawas Bidang tanpa akun; daftar isu dan demo konsultasi | Fitur inti selesai |

## 14. Kriteria Selesai Produk (Definition of Done)

Satu fitur dinyatakan selesai jika:

1. Berjalan sesuai kebutuhan fungsional dan acceptance criteria yang terkait.
2. Hak akses dan validasi input diuji, termasuk kondisi gagal.
3. Data tersimpan dan dapat dibaca kembali dengan benar.
4. Tidak merusak migration atau data yang sudah ada.
5. Memiliki hasil uji yang dapat diulang dan bukti demonstrasi.
6. Dokumentasi PRD/DDS diperbarui bila ada perubahan requirement atau keputusan pembimbing.

Produk tahap awal siap didemonstrasikan apabila alur pendaftaran dan verifikasi, aktivasi/login, absensi GPS, laporan dan review, serta rekap PDF dapat ditunjukkan dengan akun uji masing-masing peran. Fitur yang belum selesai harus ditandai sebagai belum tersedia, bukan ditampilkan seolah sudah berfungsi.

## 15. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Akses pemantauan status calon belum diputuskan | Perubahan alur pendaftaran/autentikasi | Catat sebagai TBD; jangan mengasumsikan calon memiliki akun |
| Status dan aturan operasional belum lengkap | Perubahan logika aplikasi atau constraint | Gunakan daftar keputusan bisnis; jangan mengunci state machine secara sepihak |
| Ketidakakuratan atau manipulasi GPS | Hasil kehadiran dapat keliru | Catat akurasi/jarak dan siapkan prosedur pengecualian; jelaskan keterbatasan geolokasi browser |
| File pribadi dapat diakses tanpa hak | Kebocoran dokumen/foto | Private storage dan otorisasi setiap akses |
| Perbedaan PHP CLI/runtime | Perintah Artisan atau Composer gagal | Verifikasi dan selaraskan PHP sebelum implementasi |
| Revisi laporan menimpa riwayat | Jejak review hilang | Pertimbangkan versioning dan tetapkan kebijakan koreksi |

## 16. Traceability Kebutuhan

| Sumber | Bagian PRD |
|---|---|
| BAB I — Latar Belakang | Bagian 2 |
| BAB I — Tujuan | Bagian 3 |
| BAB I — Manfaat dan Ruang Lingkup | Bagian 3, 5, 9 |
| Analisa Kebutuhan — Daftar Aktor dan Matriks Aktor × Fitur | Bagian 4 |
| Analisa Kebutuhan — KF-01 s.d. KF-08 | Bagian 7 dan 8 |
| Analisa Kebutuhan — Batasan Sistem | Bagian 5.2 dan 9 |
| Analisa Kebutuhan — Rancangan Alur Sistem | Bagian 6 |
| DATABASE_DESIGN_SPECIFICATION.md | Bagian 10–13 |
| BUSINESS_RULES_DECISION_REGISTER.md | Bagian 10 dan 13 |

---

## Catatan Versi

- **v0.1:** Draft awal PRD berdasarkan BAB I, Analisa Kebutuhan aplikasi, DDS, dan Business Rules Decision Register. Kebutuhan eksplisit, rekomendasi teknis, dan keputusan terbuka dipisahkan. Dokumen ini menjadi acuan kerja awal dan perlu diperbarui setiap kali ada keputusan atau revisi dari pembimbing.
- **v0.2:** Menambahkan Surat Rekomendasi dari institusi pendidikan yang mempunyai PKS dengan Dinas Kesehatan sebagai persyaratan dokumen terkonfirmasi; daftar dokumen lengkap, jumlah, dan batas ukuran tetap TBD.
- **v0.3:** Mencatat keputusan pembimbing bahwa akun mahasiswa ber-role `student` dibuat otomatis setelah pendaftaran diterima. Pembuatan record/periode magang tidak diasumsikan otomatis. Cara penyampaian login dan aktivasi password masih pending; tautan aktivasi email bertoken hanya rekomendasi teknis sementara. Memperjelas bahwa field identitas, daftar/jumlah dokumen, format lengkap, dan batas ukuran masih pending; PDF yang tercatat sebelumnya dipertahankan.
- **v0.4:** Mengonfirmasi semua field identitas yang tersedia pada prototype (nama, email, telepon, instansi/sekolah) wajib; Surat Rekomendasi adalah satu-satunya dokumen wajib yang ditetapkan; format PDF, `.doc`, dan `.docx` diperbolehkan. Tidak ada batas bisnis jumlah dokumen atau ukuran file. Mencatat kolom institusi belum ada pada schema aktif dan perlu perubahan schema mendatang. Rekomendasi email aktivasi tetap belum dikonfirmasi.
- **v0.5:** Finalisasi kesiapan backend pendaftaran: dokumentasikan keadaan prototype, schema/model, relasi banyak dokumen, dukungan format PDF/Word, pemisahan limit teknis dan batas bisnis, pembuatan akun hanya pada penerimaan, status pending, dan urutan implementasi backend.
- **v0.6:** Mencatat submission publik, upload privat, dan integrasi Admin yang sudah tersedia; provisioning akun inactive `student` hanya ketika pendaftaran diterima; konflik email membatalkan transaksi; tidak ada backfill atau pembuatan `internship`; aktivasi Password Broker dan resend email diimplementasikan sebagai rekomendasi teknis sementara. Mailer `log` menolak pengiriman token; transport email perlu dikonfigurasi.
- **v0.7:** Mencatat keputusan absensi kantor dengan radius tetap 50 m, alur tugas luar dengan Check-In/Check-Out terpisah dan minimal satu foto sebelum final submit, verifikasi eksklusif oleh pembimbing utama, ketiadaan akun untuk pengawas bidang, serta input periode manual oleh Admin. Mencatat gap migration/model dan keputusan operasional yang masih pending.
- **v0.8:** Mencatat keputusan pengguna tentang satu sesi kantor per hari kerja, konfirmasi sebelum Check-Out, larangan edit/hapus oleh mahasiswa, peninjauan dan koreksi oleh pembimbing utama, audit trail yang mempertahankan nilai asli, serta penanganan pengecualian GPS yang terpisah dari koreksi Check-Out biasa. Menandai kekurangan schema dan kebutuhan audit trail/constraint untuk tahap implementasi berikutnya.
- **v0.9:** Mencatat keputusan bahwa Admin Dinas Kesehatan dan Pembimbing Utama adalah orang/satu akun role `admin`, mahasiswa memakai role `student`, dan Pengawas Bidang tidak memiliki akun. Menandai role `supervisor` serta route placeholder yang masih ada sebagai legacy untuk ditinjau; mencatat kebutuhan assignment pembimbing ke akun Admin tanpa memberikan cakupan otomatis seluruh mahasiswa kepada semua Admin.
- **v1.0:** Mencatat migration additive dan halaman baca Manajemen Data Magang. Pembuatan record belum tersedia karena status awal internship belum disepakati; status pendaftaran tidak digunakan sebagai nilai status internship.
- **v1.1:** Mencatat keputusan status periode `upcoming`/`active`/`completed` berdasarkan tanggal dalam `Asia/Makassar`, lalu menyelesaikan form, endpoint transaksi pembuatan periode, validasi akun terkait, serta badge status saat ini pada halaman daftar/detail Admin. Tidak ada migration baru.
