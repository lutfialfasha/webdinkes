# Database Design Specification (DDS)

## 1. Pendahuluan

Dokumen ini memuat rancangan database dan catatan implementasi untuk **Sistem Informasi Pengelolaan Magang dan Absensi Digital Dinas Kesehatan Kota Banjarmasin**. Dokumen kebutuhan adalah sumber utama. Struktur tabel, tipe data, indeks, dan kebijakan integritas yang tidak dinyatakan di sana ditandai sebagai rekomendasi teknis, asumsi sementara, atau keputusan tertunda.

ERD tetap menjadi rancangan target untuk ditinjau sebelum implementasi. Catatan **Implementasi Saat Ini** di bawah membedakan rancangan dari kode/schema yang telah diterapkan; tidak ada perubahan database atau migration pada tahap provisioning akun ini.

### Implementasi Saat Ini (19 November 2026)

- Pendaftaran publik, penyimpanan metadata dokumen, dan panel Admin telah diimplementasikan. Batas upload operasional saat ini adalah 2 MB per file dan 7 MB total; ini bukan batas bisnis dari pembimbing.
- Pada transisi `pending` ke `accepted`, aplikasi mengunci baris pendaftaran, membuat akun `student` yang inactive, mengisi `intern_applications.applicant_id`, dan menyimpan keputusan dalam satu transaksi. Konflik email membatalkan transaksi dan menjaga status tetap pending. Penolakan tidak membuat akun.
- Akun baru memakai password acak yang di-hash oleh mekanisme Laravel; rahasia mentah tidak dikirim. Token aktivasi memakai repository Password Broker dan tabel `password_reset_tokens` Laravel yang sudah ada. Tautan email dan pengaturan password sendiri adalah **rekomendasi teknis sementara**, bukan keputusan pembimbing. Akun aktif setelah token valid ditukar dengan password dan sebelum itu ditolak dari login/dashboard.
- Email baru dikirim sesudah transaksi commit. Mailer `log` ditolak agar token tidak masuk application log. Pengiriman ulang hanya tersedia untuk Admin, rate-limited, dan token baru menggantikan token sebelumnya. Deployment memerlukan SMTP/non-log (`MAIL_HOST`, `MAIL_PORT`, kredensial, enkripsi, `MAIL_FROM_ADDRESS`/`MAIL_FROM_NAME`) dan `APP_URL` HTTPS; rahasia hanya disimpan pada environment/secret manager, bukan source code.
- Tidak ada backfill untuk permohonan accepted lama dan tidak ada pembuatan record/periode `internships` otomatis.
- Audit role saat ini: `config/roles.php` memuat `admin`, `student`, dan `supervisor`; `RequireRole` memvalidasi role dari config. Route Admin dibatasi role `admin`, sedangkan loop route internal membuat `/dashboard/supervisor` ber-middleware `role:supervisor` yang merender `dashboard.placeholder`; tidak ada dashboard/view supervisor khusus. Fungsi bisnis pembimbing utama sekarang dikonfirmasi berjalan melalui akun role `admin`. Role dan route `supervisor` tetap diperlakukan sebagai **LEGACY DESIGN TO REVIEW** dan tidak dihapus pada perubahan ini.

## 2. Tujuan Database

Database diusulkan untuk menyimpan permohonan dan dokumen pendaftaran, keputusan admin, periode magang, absensi GPS, laporan kegiatan dan review pembimbing, notifikasi internal, serta konfigurasi geofence. Rancangan mengutamakan integritas relasi dan perlindungan data historis.

## 3. Referensi Kebutuhan

1. `docs/referensi/BAB_I_ABSENSI_DIGITAL_DINKES.pdf` — latar belakang, tujuan, ruang lingkup, aktor, GPS 50 m, web responsif, Laravel/MySQL/Bootstrap.
2. `docs/referensi/Analisa Kebutuhan aplikasi.pdf` — daftar aktor, matriks fitur yang telah dikoreksi pengguna, KF-01–KF-08, proses saat ini, dan batasan sistem.
3. Keputusan pengguna: Admin Dinas Kesehatan dan Pembimbing Magang Utama adalah orang dan satu akun role `admin`; mahasiswa role `student`; Pengawas Bidang hanya nama opsional tanpa akun. Admin mengelola administrasi sekaligus fungsi pembimbing utama.
4. Spesifikasi proyek pada permintaan DDS ini — stack, database, status migration, dan batasan pekerjaan.

**Perbedaan nama file:** instruksi menyebut `Analisa_Kebutuhan_Aplikasi.pdf`, sedangkan file tersedia adalah `Analisa Kebutuhan aplikasi.pdf`. Analisis menggunakan file yang tersedia tersebut. Ekstraksi teks PDF tidak menangkap tanda centang matriks; pemetaan dalam DDS mengikuti koreksi visual yang diberikan pengguna dan konsisten dengan uraian aktor.

### Kebutuhan eksplisit yang terkait database

- Portal pendaftaran publik dengan Surat Rekomendasi sebagai satu-satunya dokumen wajib; format upload PDF, Word `.doc`, dan Word `.docx` (KF-01 dan keputusan pembimbing terbaru).
- Admin memverifikasi dan menerima/menolak; keputusan pembimbing terbaru mengonfirmasi akun mahasiswa ber-role `student` dibuat otomatis pada penerimaan (KF-02). Cara aktivasi/login masih pending.
- Dasbor/hak akses berbeda menurut peran (KF-03).
- Pemeriksaan geofence 50 m sebelum Check-In/Out (KF-04).
- Waktu absensi berdasarkan zona waktu server WITA (KF-05).
- Foto laporan JPG/PNG, maksimum 2 MB (KF-06).
- Pembimbing memvalidasi laporan dan memberi catatan. Terdapat perbedaan “Menyetujui/Menolak” (KF-07) dengan “Setujui/Revisi” (BAB I).
- Ekspor rekap absensi berdasarkan nama dan bulan ke PDF (KF-08).
- Notifikasi internal untuk purwarupa; tidak ada kebutuhan email/WhatsApp otomatis yang telah dikonfirmasi. Email aktivasi akun merupakan rekomendasi teknis sementara saja, bukan keputusan atau fitur yang tersedia.
- Tidak ada integrasi database Smart Campus.

### Matriks Aktor dan Hak Akses (keputusan terbaru pengguna)

| Fitur | Calon Peserta | Admin / Pembimbing Utama | Mahasiswa | Pengawas Bidang |
|---|:---:|:---:|:---:|:---:|
| Registrasi dan Upload Berkas | x | - | - | - |
| Verifikasi Pendaftaran | - | x | - | - |
| Aktivasi Akun Otomatis | - | x | - | - |
| Login dan Logout | - | x | x | - |
| Check-In/Out GPS | - | - | x | - |
| Input/Edit Laporan | - | - | x | - |
| Tampil Daftar Hadir sesuai kewenangan | - | x | - | - |
| Verifikasi tugas luar/koreksi absensi sesuai penugasan | - | x | - | - |
| Memeriksa laporan sesuai penugasan | - | x | - | - |
| Cetak Rekapitulasi PDF sesuai kewenangan | - | x | - | - |

Calon peserta menggunakan portal publik tanpa akun sebelum diterima. Fungsi Admin dan Pembimbing Utama ada pada satu akun role `admin`. Pengawas Bidang tidak mempunyai akun atau akses aplikasi.
## 4. Teknologi dan Lingkungan Database

| Komponen | Nilai |
|---|---|
| Laravel | 13.42.0, terpasang (dikonfirmasi melalui Composer) |
| PHP target proyek | 8.5.12; pengembang melaporkan pernah menggunakannya melalui `C:\Users\lenovo\.config\herd-lite\bin\php.exe` |
| PHP CLI untuk tahap ini | 8.5.12 dari PHP Herd `C:\Users\lenovo\.config\herd-lite\bin\php.exe` |
| Database | MariaDB 10.4.32 pada XAMPP; pengembang melaporkan koneksi Laravel `mysql` dan tiga migration bawaan berhasil dijalankan |
| Nama database | `absensi_dinkes` |
| Zona waktu aplikasi | `Asia/Makassar` (WITA) |
| Frontend | Bootstrap 5, Blade, JavaScript |

BAB I menyebut MySQL, sedangkan spesifikasi proyek menetapkan MariaDB; DDS ini mengikuti MariaDB. MariaDB menegakkan CHECK constraints; jangan mengunci daftar status yang belum disepakati. Referensi teknis: [MariaDB CHECK constraints](https://mariadb.com/docs/server/reference/sql-statements/data-definition/constraint), [Laravel 13 migrations](https://laravel.com/docs/13.x/migrations).

### Kondisi koneksi dan migration

Menurut pemeriksaan sebelumnya, aplikasi terhubung melalui koneksi Laravel bernama `mysql` ke MariaDB XAMPP. Kolom `institution_name` sudah ditambahkan lewat migration additive setelah pemeriksaan database sebelumnya. Pada tahap provisioning ini tidak ada koneksi atau perintah migration yang dijalankan; test memakai SQLite in-memory.

File migration yang diperiksa: `0001_01_01_000000_create_users_table.php`, `0001_01_01_000001_create_cache_table.php`, dan `0001_01_01_000002_create_jobs_table.php`.

Migration `users` membuat `users`, `password_reset_tokens`, dan `sessions`; migration cache membuat `cache` dan `cache_locks`; migration jobs membuat `jobs`, `job_batches`, dan `failed_jobs`. Tabel selain `users` merupakan tabel pendukung Laravel, bukan tabel bisnis magang. Tidak ada migration bawaan yang dibuat ulang dalam DDS.

Struktur aktual `users` pada file migration:

| Kolom | Definisi saat ini |
|---|---|
| `id` | `$table->id()` — BIGINT UNSIGNED auto-increment |
| `name` | string, NOT NULL |
| `email` | string, NOT NULL, UNIQUE |
| `email_verified_at` | TIMESTAMP | NULL / NULL | — | Diisi ketika email mahasiswa diverifikasi melalui aktivasi akun. |
| `password` | string, NOT NULL |
| `remember_token` | nullable |
| `created_at`, `updated_at` | timestamps Laravel |

Kolom `role` dan `is_active` tersedia pada schema aplikasi aktif. Akun role `admin` adalah satu akun yang menjalankan fungsi Admin Dinas Kesehatan sekaligus Pembimbing Utama; akun tersebut dibuat oleh pengelola sistem berdasarkan data dari Dinas Kesehatan. Akun role `student` dibuat setelah pendaftaran diterima dan inactive sampai aktivasi berhasil. `config/roles.php` masih mempunyai key `supervisor`; status itu merupakan **LEGACY DESIGN TO REVIEW**, bukan kebutuhan akun supervisor terpisah.

## 5. Daftar Tabel

| Tabel | Fungsi | Status |
|---|---|---|
| `users` | Akun Admin/Pembimbing Utama dan mahasiswa | Sudah ada; satu akun role `admin` menjalankan administrasi/pembimbing utama; provisioning `student` saat penerimaan diimplementasikan |
| `intern_applications` | Permohonan dan keputusan | Sudah ada; termasuk relasi `applicant_id` dan `institution_name` |
| `application_documents` | Metadata dokumen pendaftaran | Sudah ada; satu pendaftaran dapat memiliki banyak dokumen |
| `internships` | Periode magang | Sudah ada; schema/model belum menyimpan unit atau pembimbing |
| `attendance_records` | Sesi absensi dan hasil GPS | Sudah ada; belum menjamin satu sesi kantor per hari atau menyimpan audit koreksi/pengecualian GPS, dan belum mendukung alur tugas luar/foto bukti |
| `daily_reports` | Identitas laporan dan status terkini | Usulan |
| `report_versions` | Riwayat isi laporan sebelum/sesudah revisi | Rekomendasi, menunggu persetujuan |
| `report_attachments` | Foto yang melekat ke versi laporan | Usulan |
| `report_reviews` | Review pembimbing per versi laporan | Usulan |
| `notifications` | Notifikasi database internal Laravel | Usulan |
| `institution_settings` | Titik kantor dan radius geofence | Usulan |

Sepuluh tabel bisnis awal dievaluasi. `report_versions` adalah satu-satunya tambahan, direkomendasikan khusus untuk menyimpan riwayat revisi. Belum ditambahkan tabel role, cuti, kampus, penilaian, atau assignment pembimbing terpisah karena belum ada kebutuhan eksplisit. Tabel Laravel `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, dan `failed_jobs` tetap dikelola migration bawaan.

## 6. Data Dictionary Setiap Tabel

### Konvensi

- ID memakai BIGINT UNSIGNED; `$table->id()` Laravel menjadi auto-increment primary key.
- Teks terstruktur VARCHAR, narasi panjang TEXT, tanggal DATE, waktu DATETIME/TIMESTAMP.
- GPS menggunakan DECIMAL untuk menghindari pembulatan floating point. BOOLEAN pada MariaDB adalah TINYINT(1).
- `created_at` dan `updated_at` mengikuti timestamps Laravel dan nullable.
- Kecuali ditandai nullable, kolom NOT NULL. PK = primary key, FK = foreign key, UQ = unique, IDX = index.
- Pada kolom Null/default, jika hanya tertulis NOT NULL tanpa nilai default, berarti tidak diusulkan default database.
- Index ditentukan dari query yang direncanakan dan harus diperiksa agar tidak duplikat dengan index FK yang dibuat database.

### 6.1 `users`

| Kolom | Tipe | Null/default | Kunci/index | Fungsi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | PK | ID bawaan. |
| `name` | VARCHAR(255) | NOT NULL | — | Nama pengguna. |
| `email` | VARCHAR(255) | NOT NULL | UQ (sudah ada) | Identitas login. |
| `email_verified_at` | TIMESTAMP | NULL / NULL | — | Diisi ketika email mahasiswa diverifikasi melalui aktivasi akun. |
| `password` | VARCHAR(255) | NOT NULL | — | Hash kata sandi, bukan teks biasa. |
| `remember_token` | VARCHAR(100) | NULL / NULL | — | Token remember-me bawaan. |
| `role` | VARCHAR(32) | NOT NULL / tanpa default | IDX (`role`, `is_active`) usulan | Implementasi config saat ini memuat `admin`, `student`, dan `supervisor`. Kebutuhan terkonfirmasi memakai `admin` untuk fungsi administrasi/Pembimbing Utama dan `student` untuk mahasiswa; `supervisor` adalah **LEGACY DESIGN TO REVIEW**, bukan akun pembimbing terpisah. |
| `is_active` | BOOLEAN/TINYINT(1) | NOT NULL / 1 | bagian IDX di atas | Akun mahasiswa hasil provisioning disimpan `false` hingga aktivasi; middleware/login menolak akun nonaktif. |
| `created_at`, `updated_at` | TIMESTAMP | NULL / NULL | — | Timestamps Laravel. |

**CONFIRMED BY USER:** tidak diperlukan role terpisah untuk fungsi Admin dan Pembimbing Utama. Keduanya memakai satu akun role `admin`; akun mahasiswa memakai `student`. Model role tunggal sesuai keputusan ini, tidak diperlukan role tambahan/pivot untuk memisahkan fungsi admin dan pembimbing. Pemeriksaan bahwa user yang ditugaskan memang role `admin` tetap dilakukan oleh aplikasi; FK hanya memastikan user ada. Role `supervisor` di konfigurasi dan rancangan lama tetap berstatus **LEGACY DESIGN TO REVIEW** sampai audit dampak menyeluruh menyetujui penanganannya.

Keputusan pembimbing terbaru mengonfirmasi bahwa permohonan yang diterima/disetujui Admin memicu pembuatan akun `users` baru dengan role `student`. Akun mahasiswa adalah identitas login dan tidak sama dengan record/periode pada `internships`; pembuatan akun tidak dengan sendirinya membuat record internship. Keputusan ini tidak mengubah schema yang sudah diterapkan. `role` dan `is_active` pada tabel `users` aktif harus diperlakukan mengikuti schema aktual saat implementasi.

Cara penyampaian informasi login dan aktivasi masih merupakan **business decision pending**. **Rekomendasi teknis sementara yang telah diimplementasikan:** akun dibuat `is_active = false`; Password Broker menggunakan `password_reset_tokens` yang sudah tersedia untuk token sekali pakai dan kedaluwarsa; mahasiswa menetapkan password sendiri; aktivasi mengisi `email_verified_at` serta mengaktifkan akun. Password tidak dikirim dan akun tidak dapat login sebelum aktif. Tidak diperlukan tabel atau migration token baru. Email tidak dikirim bila mailer aktif adalah `log`; konfigurasi SMTP/non-log diperlukan.

### 6.2 `intern_applications`

Field identitas yang belum didefinisikan dokumen ditandai sebagai kandidat desain.

| Kolom | Tipe | Null/default | Kunci/index | Fungsi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | PK | ID permohonan. |
| `applicant_id` | BIGINT UNSIGNED | NULL / NULL | FK `users.id`, IDX | Null sebelum penerimaan; diisi dengan akun `student` yang dibuat saat keputusan accepted. |
| `applicant_name` | VARCHAR(255) | NOT NULL | IDX opsional | Nama calon; field identitas wajib. |
| `institution_name` | VARCHAR(255) | NULL pada data/migrasi lama; required pada submission baru | — | Nama institusi/sekolah; ditambahkan lewat migration additive. |

| `applicant_email` | VARCHAR(255) | NULL pada schema aktif | IDX opsional | Field formulir wajib diisi; nullable pada schema aktif, sehingga validasi aplikasi wajib menolak nilai kosong. |
| `applicant_phone` | VARCHAR(32) | NULL pada schema aktif | — | Field formulir wajib diisi; nullable pada schema aktif, sehingga validasi aplikasi wajib menolak nilai kosong. |
| `status` | VARCHAR(32) | NOT NULL / tanpa default | IDX (`status`, `submitted_at`) | Status permohonan; nilai belum disepakati dan harus ditentukan eksplisit oleh logika aplikasi saat record dibuat. |
| `application_code_hash` | CHAR(64) | NULL / NULL | UQ | Hash kode akses status jika alternatif A dipilih. |
| `application_code_expires_at` | DATETIME | NULL / NULL | — | Masa berlaku kode A; kebijakan belum diputuskan. |
| `submitted_at` | DATETIME | NOT NULL | bagian IDX di atas | Waktu pengajuan. |
| `decided_by_id` | BIGINT UNSIGNED | NULL / NULL | FK `users.id`, IDX | Admin pemutus; NULL sebelum keputusan. |
| `decided_at` | DATETIME | NULL / NULL | — | Waktu keputusan. |
| `decision_note` | TEXT | NULL / NULL | — | Catatan/alasan keputusan. |
| `created_at`, `updated_at` | TIMESTAMP | NULL / NULL | — | Timestamps Laravel. |

Kode status tidak disimpan sebagai teks rahasia. Jika dipilih, gunakan kode acak berentropi tinggi dan simpan hash; hash SHA-256 heksadesimal 64 karakter adalah opsi implementasi, bukan requirement. Perlu pembatasan percobaan pemeriksaan kode.

Keputusan pembimbing mengonfirmasi seluruh field identitas yang tersedia pada formulir (nama lengkap, email, nomor telepon, dan nama instansi/sekolah) wajib diisi. Kolom `institution_name` sudah ditambahkan melalui migration additive dan nullable untuk menjaga data lama; submission baru wajib mengisinya. Email dan telepon tetap nullable di schema aktif meskipun wajib pada formulir, sehingga backend memvalidasi semuanya required. Perubahan nullability bukan bagian tahap ini.

Setelah permohonan diterima, sistem membuat akun mahasiswa role `student` dan mengisi relasi `applicant_id` dalam transaksi keputusan. Email duplikat membatalkan penerimaan dan tidak mengubah akun yang ada. Akun tersebut tidak berarti baris `internships` dibuat otomatis. Akun inactive sampai mahasiswa mengatur password melalui tautan aktivasi email yang merupakan rekomendasi teknis sementara. Token memakai `password_reset_tokens` bawaan; tidak diperlukan tabel atau migration baru. Tidak ada backfill pada data accepted lama.

### 6.3 `application_documents`

| Kolom | Tipe | Null/default | Kunci/index | Fungsi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | PK | ID file. |
| `intern_application_id` | BIGINT UNSIGNED | NOT NULL | FK, IDX | Permohonan pemilik. |
| `document_type` | VARCHAR(64) | NOT NULL | IDX komposit bersama FK opsional | Kategori dokumen; Surat Rekomendasi dari instansi/institusi pendidikan yang mempunyai PKS dengan Dinas Kesehatan adalah satu-satunya jenis dokumen wajib yang ditetapkan. |
| `storage_path` | VARCHAR(1024) | NOT NULL | — | Path relatif di private storage. |
| `original_filename` | VARCHAR(255) | NOT NULL | — | Nama asli sebagai metadata. |
| `mime_type` | VARCHAR(127) | NOT NULL | — | MIME type hasil deteksi server. |
| `file_size_bytes` | BIGINT UNSIGNED | NOT NULL | — | Ukuran aktual file. |
| `uploaded_at` | DATETIME | NOT NULL | — | Waktu unggah. |
| `created_at`, `updated_at` | TIMESTAMP | NULL / NULL | — | Timestamps Laravel. |

Surat Rekomendasi dari instansi/institusi pendidikan yang mempunyai PKS dengan Dinas Kesehatan adalah satu-satunya dokumen wajib yang telah ditetapkan. Format berkas yang diperbolehkan: PDF, Word `.doc`, dan Word `.docx`. Tidak ada batas bisnis jumlah dokumen atau ukuran file. Penerimaan berkas opsional selain Surat Rekomendasi belum dijelaskan. Admin perlu memeriksa kesesuaian institusi penerbit dengan ketentuan PKS; tidak diasumsikan ada integrasi otomatis daftar institusi PKS. Catatan ini tidak mengubah struktur tabel.

### 6.4 `internships` — schema migration saat ini

| Kolom | Tipe | Null/default | Kunci/index | Fungsi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | PK | ID periode. |
| `intern_application_id` | BIGINT UNSIGNED | NOT NULL | FK, IDX | Permohonan asal. Tidak diberi UNIQUE karena batas satu periode per permohonan belum ditetapkan. |
| `student_id` | BIGINT UNSIGNED | NOT NULL | FK `users.id`, IDX | Mahasiswa dalam periode. |
| `primary_supervisor_id` | BIGINT UNSIGNED | NULL untuk kompatibilitas data lama | FK `users.id` dengan RESTRICT, indeks FK | Akun role `admin` yang ditugaskan sebagai Pembimbing Utama; endpoint pembuatan wajib memilih akun aktif saat diaktifkan. |
| `start_date` | DATE | NOT NULL | IDX opsional | Tanggal mulai. |
| `end_date` | DATE | NOT NULL | — | Tanggal selesai. |
| `unit_name` | VARCHAR(255) | NULL untuk kompatibilitas data lama | â€” | Unit/bidang penempatan; endpoint pembuatan wajib mewajibkan nilai saat diaktifkan. |
| `field_supervisor_name` | VARCHAR(255) | NULL | â€” | Nama pengawas bidang opsional tanpa akun/relasi user. |
| `status` | VARCHAR(32) | NOT NULL / tanpa default | Tidak ada indeks khusus pada schema aktif | Kode turunan `upcoming`, `active`, atau `completed`; status pendaftaran tetap domain terpisah. |
| `created_at`, `updated_at` | TIMESTAMP | NULL / NULL | — | Timestamps Laravel. |

Migration dasar `2026_11_17_091840_create_internships_table.php` tidak diubah. Migration additive `2026_11_19_154343_add_placement_details_to_internships_table.php` menambahkan `primary_supervisor_id`, `unit_name`, dan `field_supervisor_name`; dua kolom assignment/unit nullable agar kompatibel dengan data lama, dan FK pembimbing memakai `RESTRICT`. Migration berstatus Ran pada database `absensi_dinkes`. Pemeriksaan setelah migration menemukan 0 baris internship; tidak ada data lama yang diubah atau dihapus. `Internship` kini memiliki `primarySupervisor()` dan `User` memiliki `internshipsAsPrimarySupervisor()`; relasi mahasiswa `User::internshipsAsStudent()` tetap `HasMany`, sedangkan `InternApplication::internships()` tetap `HasMany`. Tidak ada constraint periode aktif bersamaan atau UNIQUE permohonan-periode.

**Kebutuhan terkonfirmasi:** Admin membuat record periode secara manual setelah akun mahasiswa aktif. Data periode memuat tanggal mulai/selesai, unit/bidang, satu pembimbing utama, dan nama pengawas bidang opsional. **CONFIRMED BY USER:** status `upcoming` berlaku sebelum tanggal mulai, `active` berlaku dari tanggal mulai sampai tanggal selesai secara inklusif, dan `completed` berlaku sesudah tanggal selesai. Kalkulasi menggunakan zona waktu aplikasi `Asia/Makassar`; status tidak diinput manual dan terpisah dari status pendaftaran. Implementasi menghitung status saat ini ketika dibaca dan menyimpan snapshot status saat record dibuat/tanggal disimpan ulang; tidak diperlukan scheduler untuk tampilan status mutakhir. Form Admin dan endpoint POST kini aktif. Pembimbing utama adalah akun role `admin`; Pengawas Bidang tidak memerlukan akun. Sistem tidak membaca tanggal otomatis dari Surat Rekomendasi. Satu akun mahasiswa boleh mempunyai beberapa riwayat; periode aktif bersamaan dan kardinalitas permohonan ke periode tetap pending.

### 6.5 `attendance_records`

Migration aktual `2026_11_17_130221_create_attendance_records_table.php` menyimpan satu baris dengan `internship_id`, `attendance_date`, kolom waktu Check-In/Check-Out nullable, koordinat/akurasi/jarak/validasi lokasi per event, snapshot titik kantor dan radius per event, `status`, serta timestamps. Tidak ada kolom jenis absensi tugas luar, foto bukti, status pengajuan/verifikasi yang terdefinisi, atau actor verifier. Migration tidak menambahkan UNIQUE per hari. `AttendanceRecord` hanya memiliki relasi `internship()`; `Internship::attendanceRecords()` adalah `HasMany`.

Migration juga tidak mendefinisikan catatan koreksi/audit, nilai Check-Out asli yang dipertahankan setelah koreksi, alasan dan jenis tindakan koreksi, identitas pembimbing pengoreksi, atau waktu koreksi. Indeks `(internship_id, attendance_date)` adalah indeks biasa, bukan UNIQUE. Model `AttendanceRecord` tidak memiliki relasi correction/verifier. Model `Internship` dan `User` kini mempunyai relasi assignment Pembimbing Utama, tetapi belum ada alur koreksi/verifikasi yang membatasi kewenangan kepada Admin yang ditugaskan.

Absensi kantor menggunakan titik kantor dengan radius tetap 50 meter. Radius tidak boleh diubah tanpa persetujuan pembimbing. Absensi tugas luar adalah kegiatan resmi di luar radius: tidak perlu titik GPS sementara; Check-In dan Check-Out dilakukan terpisah saat kegiatan dimulai/selesai; foto bukti minimal satu dapat ditambahkan setelah Check-Out tetapi harus ada sebelum pengajuan final. Surat undangan tidak diwajibkan. Pengajuan final diverifikasi hanya oleh pembimbing utama, dan verifikasi tidak harus berlangsung seketika. Perincian penyimpanan foto, state/status, waktu draft/pengajuan, dan pencatatan GPS luar belum diputuskan.

Rincian alur dan status konfirmasi/pending dipisahkan dalam `docs/ATTENDANCE_WORKFLOW_SPECIFICATION.md`.

| Kolom | Tipe | Null/default | Kunci/index | Fungsi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | PK | ID sesi. |
| `internship_id` | BIGINT UNSIGNED | NOT NULL | FK; IDX (`internship_id`, `attendance_date`) | Periode pemilik absensi. |
| `attendance_date` | DATE | NOT NULL | bagian IDX komposit | Tanggal kerja berdasarkan WITA. |
| `check_in_at` | DATETIME | NULL / NULL | — | Waktu check-in server. |
| `check_in_latitude` | DECIMAL(10,7) | NULL / NULL | — | Latitude saat masuk, rentang -90..90. |
| `check_in_longitude` | DECIMAL(10,7) | NULL / NULL | — | Longitude saat masuk, rentang -180..180. |
| `check_in_accuracy_meters` | DECIMAL(8,2) | NULL / NULL | — | Estimasi akurasi perangkat; rekomendasi teknis. |
| `check_in_distance_meters` | DECIMAL(9,2) | NULL / NULL | — | Jarak hasil perhitungan ke kantor; rekomendasi. |
| `check_in_location_validated` | BOOLEAN/TINYINT(1) | NULL / NULL | — | NULL belum dinilai, 1 valid, 0 tidak valid; rekomendasi. |
| `check_in_validation_reason` | VARCHAR(64) | NULL / NULL | — | Kode alasan validasi; rekomendasi. |
| `check_in_office_latitude` | DECIMAL(10,7) | NULL / NULL | — | Snapshot latitude titik kantor yang dipakai untuk memvalidasi Check-In; rekomendasi audit. |
| `check_in_office_longitude` | DECIMAL(10,7) | NULL / NULL | — | Snapshot longitude titik kantor yang dipakai untuk memvalidasi Check-In; rekomendasi audit. |
| `check_out_at` | DATETIME | NULL / NULL | — | Waktu check-out. |
| `check_out_latitude` | DECIMAL(10,7) | NULL / NULL | — | Latitude saat pulang. |
| `check_out_longitude` | DECIMAL(10,7) | NULL / NULL | — | Longitude saat pulang. |
| `check_out_accuracy_meters` | DECIMAL(8,2) | NULL / NULL | — | Akurasi GPS saat pulang; rekomendasi. |
| `check_out_distance_meters` | DECIMAL(9,2) | NULL / NULL | — | Jarak ke kantor saat pulang; rekomendasi. |
| `check_out_location_validated` | BOOLEAN/TINYINT(1) | NULL / NULL | — | Validasi Check-Out bila diwajibkan. |
| `check_out_validation_reason` | VARCHAR(64) | NULL / NULL | — | Kode alasan validasi. |
| `check_out_office_latitude` | DECIMAL(10,7) | NULL / NULL | — | Snapshot latitude titik kantor yang dipakai untuk memvalidasi Check-Out; rekomendasi audit. |
| `check_out_office_longitude` | DECIMAL(10,7) | NULL / NULL | — | Snapshot longitude titik kantor yang dipakai untuk memvalidasi Check-Out; rekomendasi audit. |
| `check_in_geofence_radius_meters` | SMALLINT UNSIGNED | NULL / NULL | — | Snapshot radius yang dipakai untuk validasi Check-In; NULL sebelum event divalidasi. Kebijakan geofence 50 m berasal dari dokumen. |
| `check_out_geofence_radius_meters` | SMALLINT UNSIGNED | NULL / NULL | — | Snapshot radius yang dipakai untuk validasi Check-Out; NULL bila belum/tidak dilakukan. Kebijakan geofence 50 m berasal dari dokumen. |
| `status` | VARCHAR(32) | NOT NULL | — | Status string; migration tidak menetapkan daftar nilai/transisi. |
| `created_at`, `updated_at` | TIMESTAMP | NULL / NULL | — | Timestamps Laravel. |

Data koordinat, akurasi, jarak, dan keputusan lokasi sensitif. Browser Geolocation tidak menjamin lokasi bebas manipulasi. Perlu aturan akurasi minimum, pengecualian, akses, dan masa retensi.

**Snapshot titik dan radius kantor:** untuk menghitung ulang keputusan historis setelah koordinat/radius kantor berubah, rancangan merekomendasikan snapshot terpisah per event. `check_in_office_latitude`, `check_in_office_longitude`, `check_in_geofence_radius_meters`, `check_out_office_latitude`, `check_out_office_longitude`, dan `check_out_geofence_radius_meters` merekam input kebijakan yang benar-benar dipakai untuk masing-masing event. Kolom Check-Out terisi bila event divalidasi. Sumber kebijakan `institution_settings.geofence_radius_meters` tetap 50 m sesuai dokumen; radius yang disimpan untuk absensi kantor harus 50 meter pada kedua event; perubahan memerlukan persetujuan pembimbing. Pemisahan mencegah satu nilai generik menjadi ambigu ketika audit masing-masing peristiwa. Snapshot merupakan rekomendasi teknis, bukan requirement eksplisit.

Alternatifnya adalah membuat tabel versi lokasi, misalnya `institution_location_versions`, berisi koordinat, radius, masa berlaku, dan pengguna pengubah, lalu mereferensikannya dari setiap Check-In/Out. Cara ini menormalkan riwayat konfigurasi dan cocok jika instansi memerlukan audit perubahan lokasi secara lengkap, tetapi menambah tabel, dua relasi versi pada absensi, dan aturan waktu berlaku. Untuk menjaga rancangan 11 tabel dan audit kejadian secara langsung, rekomendasi awal adalah enam nilai snapshot pada baris absensi: latitude kantor, longitude kantor, dan radius geofence untuk Check-In; serta latitude kantor, longitude kantor, dan radius geofence untuk Check-Out. Tabel versi lokasi tetap alternatif yang menunggu kebutuhan audit disetujui.

#### Kebutuhan alur tugas luar dan gap schema

| Area | Status kebutuhan | Kondisi schema saat ini / tindak lanjut |
|---|---|---|
| Jenis absensi | **IMPLEMENTATION REQUIREMENT** | `attendance_records` belum memiliki tipe absensi kantor/tugas luar. Tetapkan pemetaan dan validasi sebelum membuat migration; jangan menganggap kolom saat ini dapat membedakan keduanya. |
| Bukti foto tugas luar | **IMPLEMENTATION REQUIREMENT** | Migration tidak mempunyai relasi lampiran ke absensi. `report_attachments` terhubung ke versi laporan, bukan attendance record; jangan menganggap lampiran laporan memenuhi bukti tugas luar. Rancang penyimpanan privat dan relasi bukti pada tahap schema berikutnya. |
| Pengajuan dan verifier | **IMPLEMENTATION REQUIREMENT** | `status` hanya `VARCHAR(32)` tanpa state machine atau actor verifier. Perlu rancangan status pengajuan, waktu submit, pembimbing yang memverifikasi, dan waktu/hasil verifikasi yang sesuai alur; nilai dan detail workflow bisnis tetap pending. |
| Waktu persiapan, Check-In/Out, final submit | **BUSINESS DECISION PENDING** | Kolom Check-In/Out tersedia, tetapi timestamp draft/pengajuan dan perlakuan untuk persiapan sebelum kegiatan belum ditentukan. Check-In dan Check-Out tugas luar tetap kejadian terpisah. |
| Lokasi tugas luar | **BUSINESS DECISION PENDING** | Tidak perlu titik GPS sementara telah dikonfirmasi. Apakah GPS perangkat tetap dikumpulkan sebagai informasi di lokasi luar belum diputuskan; jangan menerapkan geofence kantor 50 m pada kegiatan di luar radius. |
| Format dan batas operasional foto | **BUSINESS DECISION PENDING / TECHNICAL CONFIGURATION** | Format dan limit operasional belum ditetapkan. Jangan menyalin batas foto laporan harian sebagai aturan. Tim implementasi dapat menetapkan kontrol server yang wajar setelah kebijakan operasional ditentukan; kontrol itu bukan batas bisnis pembimbing. |
| Satu sesi kantor per hari kerja | **CONFIRMED BY USER / IMPLEMENTATION REQUIREMENT** | Aturan membatasi satu mahasiswa pada satu sesi kantor per hari kerja dengan satu Check-In dan satu Check-Out sah. Schema hanya mempunyai indeks non-unik `(internship_id, attendance_date)` dan belum mempunyai jenis sesi. Desain constraint harus menjamin aturan pada tingkat mahasiswa/hari dan secara eksplisit membatasi jenis office; indeks sederhana per internship belum cukup jika satu mahasiswa dapat memiliki lebih dari satu internship aktif. |
| Konfirmasi dan mutasi catatan oleh mahasiswa | **CONFIRMED BY USER / IMPLEMENTATION REQUIREMENT** | Konfirmasi sebelum Check-Out adalah perilaku aplikasi; mahasiswa tidak boleh mengubah/menghapus Check-In/Out. Terapkan otorisasi pada endpoint selain kontrol antarmuka; schema saat ini tidak mengatur hak akses aplikasi. |
| Koreksi Check-Out dan audit trail | **CONFIRMED BY USER / IMPLEMENTATION REQUIREMENT** | Pembimbing utama boleh membatalkan Check-Out yang salah dan membuka kembali sesi, mengoreksi Check-Out yang terlupa berdasarkan informasi yang dapat dipertanggungjawabkan, atau memperbaiki waktu yang keliru. Schema perlu mempertahankan catatan asli dan menyimpan nilai sebelum/sesudah, referensi absensi, jenis tindakan, alasan, pembimbing, dan waktu server. Tidak boleh mengisi waktu aktual otomatis tanpa dasar yang dapat diperiksa. |
| Pengecualian GPS | **CONFIRMED BY USER / IMPLEMENTATION REQUIREMENT** | GPS yang gagal validasi tidak otomatis menjadi absensi sah. Mahasiswa dapat meminta pengecualian/koreksi dengan alasan dan bukti bila diperlukan; akun Admin dalam fungsi Pembimbing Utama memeriksa dan menyetujui. Pengecualian harus dibedakan dari kesalahan Check-Out biasa. Schema sekarang hanya menyimpan hasil validasi per event, bukan permintaan, bukti, reviewer/keputusan, atau waktu keputusan. |

Minimum final submission tugas luar yang telah dikonfirmasi adalah Check-In, Check-Out, dan satu atau lebih foto bukti kegiatan. Surat undangan tidak diwajibkan. Pengajuan dapat disiapkan sebelum atau selama kegiatan, tetapi belum dapat dikirim final sebelum semua bukti tersebut tersedia. Pembimbing utama satu-satunya verifier; verifikasi tidak harus seketika. Catatan/klarifikasi bila bukti bermasalah dapat dipertimbangkan, tetapi bukan alur revisi kompleks yang sudah diputuskan.

#### Koreksi kantor dan pengecualian GPS

Koreksi rutin Check-Out dan pengecualian karena GPS gagal adalah dua alur berbeda. Pembatalan Check-Out/membuka kembali sesi, koreksi waktu Check-Out yang lupa/salah, dan persetujuan pengecualian GPS hanya dapat dilakukan pembimbing utama setelah peninjauan. Mahasiswa dapat menyampaikan informasi/permintaan, tetapi tidak mengubah atau menghapus record langsung. Semua perubahan harus mempertahankan nilai asli dan audit trail.

**Rekomendasi teknis sementara:** gunakan tabel audit append-only terpisah yang mereferensikan `attendance_records`, menyimpan jenis tindakan, nilai sebelum/sesudah, alasan, `user_id` pembimbing, serta timestamp server; cegah pengubahan/penghapusan log melalui otorisasi aplikasi dan kebijakan penyimpanan. Untuk pengecualian GPS, rancang penyimpanan permintaan, alasan/bukti bila diperlukan, keputusan pembimbing, dan waktu keputusan yang terpisah dari flag validasi GPS. Nama tabel, field, dan state bisnis tetap ditetapkan pada desain migration berikutnya; ini bukan schema aktif.

Aturan satu sesi per mahasiswa per hari kerja memerlukan constraint yang mencakup mahasiswa, tanggal, dan jenis sesi kantor. Sebelum memilih indeks unik, tetapkan definisi hari kerja dan hubungan beberapa internship aktif; schema saat ini tidak menyimpan tipe sesi, sehingga indeks unik generik berisiko turut melarang alur tugas luar atau gagal mencegah duplikasi lintas internship.

### 6.6 `daily_reports`

| Kolom | Tipe | Null/default | Kunci/index | Fungsi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | PK | ID laporan harian. |
| `internship_id` | BIGINT UNSIGNED | NOT NULL | FK; IDX (`internship_id`, `report_date`) | Periode pemilik laporan. |
| `report_date` | DATE | NOT NULL | bagian IDX komposit | Tanggal kegiatan. |
| `status` | VARCHAR(32) | NOT NULL / tanpa default | IDX (`status`, `updated_at`) | Status terkini; nilai belum disepakati dan harus ditentukan eksplisit oleh logika aplikasi saat record dibuat. |
| `created_at`, `updated_at` | TIMESTAMP | NULL / NULL | — | Timestamps Laravel. |

Isi laporan ditempatkan di `report_versions`. Tidak ada UNIQUE per tanggal sebelum diputuskan apakah satu peserta boleh membuat beberapa laporan sehari.

### 6.7 `report_versions` (rekomendasi)

| Kolom | Tipe | Null/default | Kunci/index | Fungsi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | PK | ID versi. |
| `daily_report_id` | BIGINT UNSIGNED | NOT NULL | FK; UQ gabungan dengan `version_number` | Laporan induk. |
| `version_number` | INT UNSIGNED | NOT NULL | UQ gabungan | Nomor versi unik dalam satu laporan. |
| `author_id` | BIGINT UNSIGNED | NOT NULL | FK `users.id`, IDX | Mahasiswa yang mengirim versi. |
| `activity_description` | TEXT | NOT NULL | — | Isi kegiatan versi tersebut. |
| `submitted_at` | DATETIME | NOT NULL | IDX opsional | Waktu dikirim untuk review. |
| `created_at` | TIMESTAMP | NULL / NULL | — | Waktu versi dibuat. |

Isi (`activity_description`) dan metadata identitas/audit versi (`daily_report_id`, `version_number`, `author_id`, `submitted_at`) tidak boleh diubah setelah dikirim. Karena seluruh atribut versi immutable dalam alur normal, `updated_at` tidak disertakan: nilainya tidak akan bermakna tanpa update. Koreksi terhadap isi atau metadata yang sudah dikirim dilakukan dengan membuat versi baru, bukan mengedit versi lama. Jika instansi meminta koreksi metadata tanpa versi baru, kebijakan audit dan kebutuhan `updated_at` harus diputuskan sebelum implementasi.

### 6.8 `report_attachments`

| Kolom | Tipe | Null/default | Kunci/index | Fungsi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | PK | ID lampiran. |
| `report_version_id` | BIGINT UNSIGNED | NOT NULL | FK, IDX | Versi laporan yang dilampiri. |
| `storage_path` | VARCHAR(1024) | NOT NULL | — | Path private storage. |
| `original_filename` | VARCHAR(255) | NOT NULL | — | Nama asli metadata. |
| `mime_type` | VARCHAR(127) | NOT NULL | — | MIME yang dideteksi server. |
| `file_size_bytes` | BIGINT UNSIGNED | NOT NULL | — | Ukuran aktual; validasi aplikasi maksimum 2 MiB. |
| `uploaded_at` | DATETIME | NOT NULL | — | Waktu unggah. |
| `created_at`, `updated_at` | TIMESTAMP | NULL / NULL | — | Timestamps Laravel. |

Format JPG/PNG dan maksimum 2 MB berasal dari KF-06. Jumlah foto belum ditentukan.

### 6.9 `report_reviews`

| Kolom | Tipe | Null/default | Kunci/index | Fungsi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | PK | ID review. |
| `report_version_id` | BIGINT UNSIGNED | NOT NULL | FK; IDX (`report_version_id`, `reviewed_at`) | Versi yang ditinjau. |
| `reviewer_id` | BIGINT UNSIGNED | NOT NULL | FK `users.id`, IDX | Akun role `admin` yang ditugaskan sebagai Pembimbing Utama untuk periode terkait. |
| `decision` | VARCHAR(32) | NOT NULL | IDX opsional | Kandidat `revision`, `approved`, `rejected`; `rejected` belum final. |
| `note` | TEXT | NULL / NULL | — | Catatan pembimbing. |
| `reviewed_at` | DATETIME | NOT NULL | bagian IDX komposit | Waktu review. |
| `created_at`, `updated_at` | TIMESTAMP | NULL / NULL | — | Timestamps Laravel. |

`Pending` berarti laporan menunggu review, bukan keputusan review. Setiap pengiriman ulang membuat versi baru dan review baru. `daily_reports.status` adalah status terkini; aplikasi harus menjaga sinkron dengan review terakhir. Status dan transisi memerlukan persetujuan.

### 6.10 `notifications`

Laravel 13 menyediakan database notification dengan `id`, `type`, pasangan polimorfik `notifiable_type/notifiable_id`, `data`, `read_at`, dan timestamp. Rekomendasi: gunakan pola standar untuk user yang login, dengan catatan tidak ada FK database langsung karena notifiable polimorfik. Rujukan: [Laravel 13 Database Notifications](https://laravel.com/docs/13.x/notifications#database-notifications).

| Kolom | Tipe | Null/default | Kunci/index | Fungsi |
|---|---|---|---|---|
| `id` | CHAR(36) UUID | NOT NULL | PK | ID notification Laravel; harus konsisten dengan UUID/ULID migration. |
| `type` | VARCHAR(255) | NOT NULL | — | Class/jenis notification. |
| `notifiable_type` | VARCHAR(255) | NOT NULL | bagian IDX | Jenis model penerima. |
| `notifiable_id` | BIGINT UNSIGNED | NOT NULL | bagian IDX | ID penerima. |
| `data` | JSON (MariaDB alias LONGTEXT) | NOT NULL | — | Payload tampilan ringkas; bukan tempat berkas/rahasia. |
| `read_at` | TIMESTAMP | NULL / NULL | IDX komposit opsional | Waktu dibaca. |
| `created_at`, `updated_at` | TIMESTAMP | NULL / NULL | — | Timestamp; index notifiable dicatat terpisah di bagian 10. |

Tabel khusus dengan `user_id` lebih kuat FK-nya, tetapi menggandakan pola framework. Jika calon tanpa akun perlu memeriksa status, gunakan status permohonan dengan mekanisme akses yang disetujui, bukan notifikasi user fiktif. Email dan WhatsApp otomatis tetap di luar scope.

### 6.11 `institution_settings`

| Kolom | Tipe | Null/default | Kunci/index | Fungsi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | PK | ID konfigurasi. |
| `setting_key` | VARCHAR(32) | NOT NULL / `office_location` | UQ bersyarat | Key konfigurasi; UNIQUE hanya dipasang jika disetujui bahwa hanya boleh ada satu lokasi aktif untuk key ini. |
| `latitude` | DECIMAL(10,7) | NOT NULL | — | Latitude kantor. |
| `longitude` | DECIMAL(10,7) | NOT NULL | — | Longitude kantor. |
| `geofence_radius_meters` | SMALLINT UNSIGNED | NOT NULL / 50 | — | Radius absensi kantor tetap 50 meter; perubahan perlu persetujuan pembimbing. |
| `updated_by_id` | BIGINT UNSIGNED | NULL / NULL | FK `users.id`, IDX | Pengubah terakhir bila audit konfigurasi diperlukan. |
| `created_at`, `updated_at` | TIMESTAMP | NULL / NULL | — | Timestamps Laravel. |

Jika disetujui, UNIQUE `setting_key` mencegah dua baris aktif dengan key `office_location`, tetapi tidak memaksa seluruh tabel hanya memiliki satu baris. Batasi create/delete key tersebut di aplikasi. Kebutuhan multi-lokasi dan riwayat versi belum ditetapkan.

## 7. Primary Key dan Foreign Key

PK semua tabel bisnis adalah `id BIGINT UNSIGNED AUTO_INCREMENT`; `notifications.id` mengikuti UUID standar Laravel. Semua FK memakai tipe dan unsignedness yang sama seperti target. Semua `ON UPDATE` direkomendasikan RESTRICT karena ID tidak berubah.

| FK asal | Target | Kardinalitas dan nullable | ON DELETE usulan |
|---|---|---|---|
| `intern_applications.applicant_id` | `users.id` | User 0..N aplikasi; nullable | SET NULL; aplikasi tetap tersimpan bila akun dihapus. |
| `intern_applications.decided_by_id` | `users.id` | User 0..N keputusan; nullable sebelum keputusan | SET NULL; keputusan/catatan tetap ada. |
| `application_documents.intern_application_id` | `intern_applications.id` | Satu aplikasi 0..N dokumen; NOT NULL | RESTRICT; jangan orphan/hapus otomatis. |
| `internships.intern_application_id` | `intern_applications.id` | Satu aplikasi 0..N periode sampai aturan bisnis diputuskan; NOT NULL, bukan UNIQUE | RESTRICT. |
| `internships.student_id` | `users.id` | User mahasiswa 0..N periode; NOT NULL | RESTRICT; pertahankan histori. |
| `internships.primary_supervisor_id` | `users.id` | Satu akun role `admin` yang ditugaskan sebagai Pembimbing Utama per periode; nullable untuk menjaga kompatibilitas data lama | FK RESTRICT dan indeks FK sudah aktif. Form pembuatan baru wajib memilih Admin aktif secara eksplisit; jangan menganggap semua akun Admin otomatis ditugaskan ke seluruh periode. |
| `attendance_records.internship_id` | `internships.id` | Satu periode 0..N sesi; NOT NULL | RESTRICT; lindungi absensi. |
| `daily_reports.internship_id` | `internships.id` | Satu periode 0..N laporan; NOT NULL | RESTRICT; lindungi laporan. |
| `report_versions.daily_report_id` | `daily_reports.id` | Satu laporan 1..N versi setelah dibuat; NOT NULL | RESTRICT; lindungi riwayat. |
| `report_versions.author_id` | `users.id` | User 0..N versi; NOT NULL | RESTRICT; pertahankan atribusi. |
| `report_attachments.report_version_id` | `report_versions.id` | Versi 0..N lampiran; NOT NULL | RESTRICT; lampiran historis. |
| `report_reviews.report_version_id` | `report_versions.id` | Versi 0..N review; NOT NULL | RESTRICT; lindungi keputusan. |
| `report_reviews.reviewer_id` | `users.id` | Akun role `admin` yang ditugaskan sebagai Pembimbing Utama, 0..N review; NOT NULL | RESTRICT; pertahankan atribusi dan validasi penugasan aplikasi. |
| `institution_settings.updated_by_id` | `users.id` | User 0..N; nullable | SET NULL; konfigurasi tetap tersedia. |
| `notifications.notifiable_type/id` | Model notifiable | Polimorfik; bukan FK tunggal | n/a; batasi model yang diterima melalui aplikasi. |

Rekomendasi umum adalah menonaktifkan user, bukan menghapus akun. Untuk data historis inti tidak ada CASCADE DELETE. Index FK tidak perlu digandakan jika sudah dibuat oleh database.

## 8. Relasi Antartabel

- User menjadi pemohon opsional dan/atau pencatat keputusan permohonan.
- Satu permohonan memiliki dokumen dan dapat dihubungkan ke periode magang; jumlah periode per permohonan belum dibatasi dengan UNIQUE.
- Schema aktif menghubungkan periode dengan student dan memiliki banyak absensi/laporan. Relasi pembimbing belum ada pada migration/model. Relasi yang direncanakan menunjuk ke `users.id` milik akun role `admin` yang ditugaskan sebagai Pembimbing Utama; scope harus per periode/penugasan, bukan otomatis seluruh mahasiswa untuk semua akun Admin.
- Satu laporan memiliki satu atau lebih versi; setiap versi memiliki penulis, dapat mempunyai lampiran dan review.
- Akun Admin/Pembimbing Utama yang ditugaskan membuat review untuk versi tertentu, sehingga review revisi tidak menimpa review sebelumnya.
- Notifications memakai target polimorfik Laravel; institution settings memiliki pengubah opsional.

## 9. ERD Final Usulan

ERD mencakup semua tabel bisnis pada daftar di atas. Notifikasi polimorfik tidak ditampilkan sebagai FK database. Tabel pendukung Laravel tidak disertakan.

```mermaid
erDiagram
    USERS o|--o{ INTERN_APPLICATIONS : "applicant_id optional"
    USERS o|--o{ INTERN_APPLICATIONS : "decided_by_id"
    INTERN_APPLICATIONS ||--o{ APPLICATION_DOCUMENTS : has
    INTERN_APPLICATIONS ||--o{ INTERNSHIPS : accepted_into
    USERS ||--o{ INTERNSHIPS : "student_id"
    USERS ||--o{ INTERNSHIPS : "primary_supervisor_id"
    INTERNSHIPS ||--o{ ATTENDANCE_RECORDS : has
    INTERNSHIPS ||--o{ DAILY_REPORTS : has
    DAILY_REPORTS ||--|{ REPORT_VERSIONS : has
    USERS ||--o{ REPORT_VERSIONS : "author_id"
    REPORT_VERSIONS ||--o{ REPORT_ATTACHMENTS : has
    REPORT_VERSIONS ||--o{ REPORT_REVIEWS : reviewed_as
    USERS ||--o{ REPORT_REVIEWS : "reviewer_id"
    USERS o|--o{ INSTITUTION_SETTINGS : "updated_by_id optional"
    USERS }o..o{ NOTIFICATIONS : "polymorphic; no FK"

    USERS {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string remember_token
        string role
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
    INTERN_APPLICATIONS {
        bigint id PK
        bigint applicant_id FK "nullable"
        string applicant_name
        string applicant_email
        string applicant_phone
        string status
        char application_code_hash UK "nullable option A"
        datetime application_code_expires_at
        datetime submitted_at
        bigint decided_by_id FK "nullable"
        datetime decided_at
        text decision_note
    }
    APPLICATION_DOCUMENTS {
        bigint id PK
        bigint intern_application_id FK
        string document_type
        string storage_path
        string original_filename
        string mime_type
        bigint file_size_bytes
        datetime uploaded_at
    }
    INTERNSHIPS {
        bigint id PK
        bigint intern_application_id FK
        bigint student_id FK
        bigint primary_supervisor_id FK
        date start_date
        date end_date
        string status
    }
    ATTENDANCE_RECORDS {
        bigint id PK
        bigint internship_id FK
        date attendance_date
        datetime check_in_at
        decimal check_in_latitude
        decimal check_in_longitude
        decimal check_in_accuracy_meters
        decimal check_in_distance_meters
        boolean check_in_location_validated
        decimal check_in_office_latitude
        decimal check_in_office_longitude
        smallint check_in_geofence_radius_meters
        datetime check_out_at
        decimal check_out_latitude
        decimal check_out_longitude
        decimal check_out_accuracy_meters
        decimal check_out_distance_meters
        boolean check_out_location_validated
        decimal check_out_office_latitude
        decimal check_out_office_longitude
        smallint check_out_geofence_radius_meters
    }
    DAILY_REPORTS {
        bigint id PK
        bigint internship_id FK
        date report_date
        string status
    }
    REPORT_VERSIONS {
        bigint id PK
        bigint daily_report_id FK
        int version_number "part of composite UK with daily_report_id"
        bigint author_id FK
        text activity_description
        datetime submitted_at
    }
    REPORT_ATTACHMENTS {
        bigint id PK
        bigint report_version_id FK
        string storage_path
        string original_filename
        string mime_type
        bigint file_size_bytes
        datetime uploaded_at
    }
    REPORT_REVIEWS {
        bigint id PK
        bigint report_version_id FK
        bigint reviewer_id FK
        string decision
        text note
        datetime reviewed_at
    }
    NOTIFICATIONS {
        char id PK
        string type
        string notifiable_type
        bigint notifiable_id
        json data
        timestamp read_at
        timestamp created_at
        timestamp updated_at
    }
    INSTITUTION_SETTINGS {
        bigint id PK
        string setting_key UK "conditional on singleton approval"
        decimal latitude
        decimal longitude
        smallint geofence_radius_meters
        bigint updated_by_id FK
    }
```

`UNIQUE(report_versions.daily_report_id, version_number)` adalah **composite unique constraint**: pasangan nomor versi hanya harus unik di dalam masing-masing laporan; `version_number` bukan unique global. Tidak ada unique pada `internships.intern_application_id`, absensi per hari, atau laporan per hari. `institution_settings.setting_key` unique bersyarat pada persetujuan aturan satu lokasi aktif.

## 10. Index dan Unique Constraints

| Tabel | Usulan | Alasan/catatan |
|---|---|---|
| `users` | UQ `email` sudah ada; IDX (`role`, `is_active`) | Login dan daftar akun per role. |
| `intern_applications` | UQ `application_code_hash` nullable; IDX (`status`, `submitted_at`); nama opsional | Lookup kode, antrean admin, pencarian. Email belum unique tanpa kebijakan duplikasi. |
| `application_documents` | IDX (`intern_application_id`, `document_type`) | Daftar file per jenis. Tidak unique; tidak ada batas bisnis jumlah dokumen. Jenis optional selain Surat Rekomendasi belum ditentukan. |
| `internships` | IDX FK `intern_application_id`, `student_id`, `primary_supervisor_id`; IDX (`student_id`, `status`) | FK membentuk indeks untuk kolom single-key; belum ada indeks komposit `primary_supervisor_id,status` dan tidak ada UQ permohonan-periode karena kardinalitas belum diputuskan. |
| `attendance_records` | IDX (`internship_id`, `attendance_date`) | Daftar per peserta dan rentang tanggal. Tidak unique per tanggal. |
| `daily_reports` | IDX (`internship_id`, `report_date`), (`status`, `updated_at`) | Daftar dan antrean review. Tidak unique per hari. |
| `report_versions` | Composite UQ (`daily_report_id`, `version_number`); IDX (`author_id`, `submitted_at`) | Pasangan laporan+nomor versi unik; nomor versi tidak unik global. |
| `report_attachments` | IDX `report_version_id` | Akses lampiran versi. |
| `report_reviews` | IDX (`report_version_id`, `reviewed_at`); IDX (`reviewer_id`, `reviewed_at`) | Riwayat review dan daftar kerja. |
| `notifications` | IDX (`notifiable_type`, `notifiable_id`); pertimbangkan `read_at`/created timestamp sesuai kueri | Lookup notifikasi. Hindari index redundan. |
| `institution_settings` | UQ `setting_key` bersyarat | Diterapkan hanya jika satu office location aktif telah disetujui. |

Aturan satu sesi absensi kantor per mahasiswa per hari kerja telah dikonfirmasi, tetapi UNIQUE sederhana `(internship_id, attendance_date)` belum cukup karena schema belum membedakan sesi kantor/tugas luar dan aturan harus berlaku lintas internship mahasiswa. Rancang key/constraint setelah jenis absensi, definisi hari kerja, dan kemungkinan internship aktif bersamaan ditetapkan. Jangan menambahkan UNIQUE `(internship_id, report_date)` sebelum aturan jumlah laporan harian diputuskan. Index harus dikonfirmasi terhadap query aktual dan index FK.

## 11. Aturan Integritas Database

- Gunakan FK untuk semua relasi nonpolimorfik dan engine InnoDB.
- `application_code_hash` unique bila mekanisme kode diaktifkan.
- `file_size_bytes` unsigned; batas maksimum divalidasi aplikasi.
- Pertimbangkan CHECK untuk rentang latitude (-90..90), longitude (-180..180), kedua radius event positif saat terisi, dan nomor versi positif.
- CHECK status ditunda sampai state machine disetujui; MariaDB mendukung enforcement, tetapi nilai status bisnis tidak boleh dikunci sepihak.
- Gunakan RESTRICT/no-action untuk absensi, laporan, versi, lampiran, dan review. Jangan gunakan CASCADE DELETE untuk data historis ini.
- `applicant_id`, `decided_by_id`, dan `updated_by_id` nullable; SET NULL mempertahankan record jika akun dihapus. Kebijakan normal yang disarankan tetap menonaktifkan akun.
- Konsistensi `daily_reports.status` dengan review/versi terakhir dijaga aplikasi dalam transaksi.

Status workflow untuk absensi dan laporan tetap **Pending Approval**; daftar nilai serta transisinya belum dikunci. Khusus `internships.status`, keputusan tanggalnya sudah **CONFIRMED BY USER**: aplikasi mengisi `upcoming`, `active`, atau `completed` secara eksplisit berdasarkan tanggal menurut `Asia/Makassar`; status ini tidak berasal dari status pendaftaran. Database tetap tidak memilih default status secara otomatis.

Makna status laporan yang diusulkan untuk dibahas:

- `Pending`: usulan makna, laporan/versi telah dikirim dan menunggu review pembimbing.
- `Revision`: usulan makna, pembimbing meminta perbaikan; peserta mengirim revisi sebagai versi baru agar versi sebelumnya dan review tetap tersimpan.
- `Approved`: usulan makna, pembimbing menyetujui versi tersebut.
- `Rejected`: calon status penolakan final; belum menjadi kebutuhan final dan hanya ditambahkan bila pembimbing menyetujui konsekuensinya.

## 12. Aturan Penyimpanan File

- Simpan dokumen pendaftaran PDF/Word (`.doc`, `.docx`) dan foto pada private storage, di luar direktori publik.
- Simpan path relatif server-generated; unduh/tampilkan melalui aplikasi setelah otorisasi atas permohonan/periode/laporan.
- Validasi MIME dari konten, ekstensi, dan ukuran aktual di server; jangan percaya nama file browser.
- Gunakan nama file internal acak. Simpan nama asli sebagai metadata yang di-escape saat ditampilkan.
- Surat Rekomendasi dari institusi pendidikan yang mempunyai PKS dengan Dinas Kesehatan adalah satu-satunya dokumen wajib yang ditetapkan; format PDF, Word `.doc`, dan Word `.docx` diperbolehkan. Tidak ada batas bisnis jumlah dokumen atau ukuran file. Penerimaan berkas opsional selain Surat Rekomendasi belum dijelaskan. Foto JPG/PNG maksimum 2 MB berasal dari KF-06.
- Tetapkan retensi/penghapusan dan backup file sejalan dengan backup database.

## 13. Keamanan dan Privasi Data

### Keamanan database

- Gunakan akun DB aplikasi dengan hak minimum, bukan user DBA.
- Buat backup terjadwal, terenkripsi, terpisah dari server utama; uji pemulihan. Jadwal/retensi menunggu kebijakan instansi.
- Batasi akses database dan jangan commit kredensial.
- Lindungi historis dengan RESTRICT, nonaktifkan akun alih-alih menghapus, dan dokumentasikan prosedur koreksi.

### Keamanan aplikasi dan data

- Hash password menggunakan fasilitas Laravel; jangan simpan password teks biasa atau enkripsi reversibel.
- Terapkan otorisasi role dan pemeriksaan kepemilikan/penugasan. Akun role `admin` yang ditugaskan sebagai Pembimbing Utama hanya melihat mahasiswa dalam penugasannya; mahasiswa hanya datanya sendiri.
- Private file storage, validasi konten/ukuran, nama internal acak, dan pemeriksaan hak akses pada setiap unduh.
- Rate limit login dan pemeriksaan kode status.
- Minimalkan field pribadi; tetapkan tujuan, hak akses, retensi, dan penghapusan dokumen, foto, serta lokasi.
- Batasi akses koordinat GPS dan simpan hanya selama diperlukan sesuai kebijakan yang disetujui.
- Catat aktor/waktu keputusan admin dan review. Versioning mencegah isi lama ditimpa.

Rujukan resmi: [Laravel Hashing](https://laravel.com/docs/13.x/hashing), [Laravel Filesystem](https://laravel.com/docs/13.x/filesystem), [Laravel file validation](https://laravel.com/docs/13.x/validation#validating-files).

## 14. Strategi Timestamp dan Timezone

KF-05 meminta waktu absensi direkam berdasarkan WITA, bukan jam dari perangkat pengguna.

MariaDB `DATETIME` menyimpan komponen tanggal dan waktu tanpa offset/nama timezone intrinsik. Nilai seperti `2026-11-13 09:00:00` tidak memberi tahu database apakah itu UTC atau WITA. Rekomendasi penyimpanan adalah konvensi UTC yang diterapkan eksplisit oleh aplikasi:

1. Pertahankan timezone bisnis/aplikasi `Asia/Makassar`. Ambil waktu absensi dari server, bukan browser, sebagai instant UTC satu kali (misalnya Carbon `now('UTC')`).
2. Sebelum menulis kolom event `DATETIME`, serialisasikan instant UTC sebagai nilai UTC-naive. Jangan mengirim nilai WITA ke kolom yang disepakati menyimpan UTC.
3. Saat membaca event `DATETIME`, perlakukan nilai mentah sebagai UTC. Gunakan satu custom cast/mapper yang menghidrasikan nilai sebagai UTC; konversi ke `Asia/Makassar` hanya pada batas presentasi/PDF.
4. Jangan sekaligus mengubah timezone di custom cast, accessor, controller, dan Blade. Konversi UTC→WITA dilakukan tepat sekali; jangan mengonversi ulang objek Carbon yang sudah WITA.
5. Bentuk `attendance_date` dari instant event yang sama setelah konversi satu kali ke `Asia/Makassar`, lalu ambil tanggal lokal. Jangan memakai tanggal UTC secara langsung atau tanggal dari jam browser. Ini menangani absensi dekat tengah malam WITA.
6. Atur timezone sesi koneksi database ke UTC untuk kolom `TIMESTAMP`. Pertahankan `app.timezone=Asia/Makassar`, tetapi pastikan timestamp Eloquent `created_at`/`updated_at` diserialisasikan sebagai UTC melalui kebijakan clock/base model yang konsisten. Untuk kolom event `DATETIME` yang tidak membawa timezone, gunakan custom cast UTC; jangan mengandalkan cast `datetime` default tanpa memverifikasi cara nilai timezone-less dihidrasikan. Verifikasi simpan/baca agar timestamp tidak tercampur.
7. Semua waktu laporan/keputusan yang mewakili instant memakai aturan UTC yang sama; `report_date` adalah tanggal bisnis WITA.

Poin-poin ini adalah aturan implementasi yang direkomendasikan, bukan perubahan kebutuhan: pengguna tetap melihat dan menerima rekap dalam WITA. Jika proyek memilih menyimpan DATETIME literal WITA, jangan jalankan konversi UTC pada nilai tersebut; pilih satu konvensi sebelum data ditulis.

## 15. Keputusan Desain yang Belum Final

Keputusan absensi/periode yang telah dikonfirmasi pembimbing dan pengguna dicatat di Decision Register; daftar ini hanya memuat hal yang masih terbuka:

1. Mekanisme calon memeriksa status permohonan tanpa akun atau perubahan hak akses calon.
2. Aturan pendaftaran ganda.
3. Nilai dan transisi final status pendaftaran serta kemungkinan permintaan perbaikan.
4. Kanal penyampaian informasi login dan apakah rekomendasi aktivasi email akan dipertahankan.
5. Apakah calon boleh melampirkan dokumen opsional selain Surat Rekomendasi.
6. Kardinalitas periode untuk satu permohonan; satu akun mahasiswa dapat mempunyai beberapa riwayat internship.
7. Apakah satu mahasiswa dapat memiliki lebih dari satu internship aktif pada waktu bersamaan.
8. Prosedur pergantian pembimbing utama bila terjadi; setiap periode tetap memerlukan satu pembimbing utama.
9. Jam kerja dan jumlah sesi per jenis absensi. Satu sesi kantor per mahasiswa per hari kerja telah dikonfirmasi; definisi hari kerja dan pencegahan sesi ganda lintas internship masih perlu diputuskan/desain.
10. Ambang akurasi GPS. Penanganan dasar telah dikonfirmasi: GPS gagal validasi tidak otomatis sah dan pengecualian/koreksi beralasan diputuskan pembimbing utama; bukti/kriteria persetujuan dan kasus teknis GPS masih pending. Radius kantor tetap 50 m.
11. Apakah koordinat GPS perangkat direkam pada absensi tugas luar di luar radius kantor.
12. Format foto tugas luar, limit operasional ukuran/jumlah unggahan, dan retensi. Tidak ada ketentuan foto bisnis lain yang diasumsikan.
13. Cara mencatat waktu persiapan/draft jika pengajuan dimulai sebelum kegiatan, terpisah dari Check-In saat kegiatan dimulai, Check-Out saat selesai, dan waktu final submit.
14. Status serta penanganan pengajuan tugas luar yang menunggu verifikasi, tanpa menetapkan SLA yang belum diberikan.
15. Apakah pembimbing utama dapat meminta klarifikasi bila bukti tidak memadai dan bentuk catatannya. Alur revisi kompleks bukan proses utama yang dikonfirmasi.
16. Aturan terlambat, izin, sakit, serta koreksi di luar peninjauan Check-Out dan pengecualian GPS yang telah dikonfirmasi.
17. Satu atau beberapa laporan per hari.
18. Nilai dan transisi status laporan/review, termasuk apakah `Rejected` diperlukan.
19. Persetujuan versioning laporan dan kebijakan koreksi metadata versi.
20. Snapshot lokasi/radius atau tabel versi lokasi untuk audit historis.
21. Notifikasi bagi calon tanpa akun, jumlah titik kantor aktif dan pengubahnya, serta backup/retensi.
22. Konvensi penyimpanan timestamp (UTC atau DATETIME WITA); waktu absensi kantor harus bersumber dari server dan ditampilkan dalam WITA.
23. Definisi hari kerja (termasuk akhir pekan/libur), dan apakah hari kerja mengikuti kalender/penempatan tertentu.
24. Sumber informasi yang dapat dipertanggungjawabkan untuk memperbaiki Check-Out yang lupa/salah, bukti yang diperlukan untuk pengecualian GPS, serta cara mahasiswa memberitahu pembimbing utama.
## 16. Risiko dan Rekomendasi

| Risiko | Dampak | Rekomendasi |
|---|---|---|
| Status calon belum punya mekanisme akses yang ditetapkan | Rancangan autentikasi berubah | Putuskan kode vs akun sebelum migration bisnis. |
| Kode status bocor/ditebak | Status/data permohonan diakses pihak lain | Token acak, simpan hash, rate limit, expiry sesuai kebijakan, hasil lookup minimal. |
| Status laporan tidak konsisten | Transisi dan rekap membingungkan | Setujui state machine sebelum CHECK. |
| Revisi menimpa isi sebelumnya | Audit/transparansi hilang | Rekomendasikan `report_versions`; review tertaut versi. Menambah tabel, query, dan kebutuhan transaksi. |
| GPS tidak akurat/dapat dimanipulasi | Validasi kehadiran salah | Simpan akurasi/jarak/hasil; buat prosedur pengecualian; jangan klaim anti-spoofing. |
| File/koordinat terbuka | Kebocoran data | Private storage, otorisasi setiap akses, retensi terbatas. |
| Penghapusan data historis | Kehilangan bukti absensi/review | RESTRICT dan deaktivasi akun. |
| Unique harian tanpa dasar | Sesi/laporan tambahan tertolak | Jangan pasang constraint sampai aturan disetujui. |
| Versi PHP runtime berbeda | Artisan/Laravel 13 berisiko tidak cocok di CLI | Selaraskan CLI dan runtime web sebelum implementasi. |
| Notifikasi polimorfik tidak punya FK user | Referential integrity tidak dijaga FK | Batasi model notifiable di aplikasi atau pilih tabel khusus. |

## 17. Checklist Persetujuan Pembimbing

- [ ] Matriks akses dan ketiadaan login calon telah dikonfirmasi.
- [ ] Mekanisme cek status (kode atau akun) dipilih.
- [x] Field yang tersedia pada prototype wajib: nama lengkap, email, nomor telepon, dan nama instansi/sekolah. Jangan menambahkan field identitas lain tanpa keputusan.
- [x] Surat Rekomendasi dari institusi pendidikan ber-PKS adalah satu-satunya dokumen wajib yang ditetapkan; format PDF, `.doc`, dan `.docx` diperbolehkan; tidak ada batas bisnis jumlah atau ukuran file.
- [ ] Penerimaan dokumen opsional selain Surat Rekomendasi (bila ada) dijelaskan.
- [x] Kolom `institution_name` telah ditambahkan secara nullable melalui migration additive; submission baru diwajibkan mengisinya.
- [ ] Status akun sebelum aktivasi, kanal informasi login, proses penetapan/reset password, token aktivasi (jika diperlukan), dan pencegahan akun ganda diputuskan.
- [ ] Relasi permohonan–periode dan jumlah/pergantian pembimbing disetujui.
- [x] Absensi kantor memakai GPS ke titik kantor dengan radius tetap 50 m; radius tidak diubah tanpa persetujuan pembimbing.
- [x] Absensi tugas luar resmi memakai Check-In/Check-Out terpisah, bukti minimal satu foto sebelum final submission, tanpa syarat surat undangan; pembimbing utama satu-satunya verifier.
- [x] Setiap penempatan memiliki satu pembimbing utama; pengawas bidang opsional tanpa akun; Admin memasukkan periode secara manual; satu akun dapat memiliki beberapa riwayat internship.
- [ ] Aturan sesi absensi, keterlambatan, izin/sakit, koreksi, kegagalan/akurasi GPS, GPS pada tugas luar, status pengajuan menunggu, dan klarifikasi diputuskan.
- [ ] Format foto tugas luar dan batas operasional upload ditetapkan; batas operasional harus dibedakan dari ketentuan bisnis.
- [ ] Internship aktif bersamaan dan prosedur pergantian pembimbing ditetapkan.
- [ ] Kebijakan jumlah laporan harian dan status termasuk `Rejected` diputuskan.
- [ ] `report_versions` disetujui atau ditolak dengan alasan.
- [ ] Private storage, hak akses, retensi dan penghapusan disetujui.
- [ ] Penyimpanan UTC dan tampilan WITA disetujui.
- [ ] Laravel Database Notifications atau tabel khusus dipilih.
- [ ] Pengaturan satu lokasi kantor, pengubah, backup, dan pemulihan ditetapkan.
- [ ] Runtime PHP diselaraskan.

### Keputusan operasional **CONFIRMED BY USER**

Ketentuan berikut berstatus **CONFIRMED BY USER** dan tidak menunggu persetujuan pembimbing. Schema dan implementasinya masih memerlukan pekerjaan:

- Satu sesi absensi kantor per mahasiswa per hari kerja, terdiri dari satu Check-In dan satu Check-Out yang sah; konfirmasi wajib sebelum Check-Out; waktu berasal dari server; mahasiswa tidak dapat mengubah/menghapus catatan.
- Pembimbing utama dapat membatalkan Check-Out keliru/membuka kembali sesi, memperbaiki Check-Out lupa berdasarkan informasi yang dapat dipertanggungjawabkan, atau mengoreksi waktu Check-Out yang salah. Catatan asli, nilai sebelum/sesudah, tindakan, alasan, identitas pembimbing, dan waktu server dipertahankan.
- GPS gagal validasi tidak otomatis sah. Mahasiswa dapat meminta pengecualian/koreksi dengan alasan dan bukti bila diperlukan; akun Admin/Pembimbing Utama memeriksa dan menyetujui. Ini terpisah dari koreksi Check-Out biasa.

### Keputusan peran **CONFIRMED BY USER**

- Admin Dinas Kesehatan dan Pembimbing Magang Utama adalah orang yang sama dan memakai satu akun role `admin`; pengelola sistem membuat akun berdasarkan data Dinas Kesehatan.
- Akun role `admin` mengelola administrasi dan, bila ditugaskan pada internship, menjalankan fungsi Pembimbing Utama. Jangan menganggap semua akun Admin otomatis membimbing semua mahasiswa.
- Mahasiswa memakai role `student`. Pengawas bidang tidak memerlukan akun dan cukup dicatat namanya secara opsional.
- Role `supervisor` masih ada di config dan route placeholder. Ini **LEGACY DESIGN TO REVIEW**, bukan keputusan untuk menghapus role pada tahap ini.

### Decision Register

| Kategori | Isi |
|---|---|
| **CONFIRMED BY SUPERVISOR** | Keputusan pembimbing sebagaimana dirangkum di atas. |
| **CONFIRMED BY USER** | Admin Dinas Kesehatan dan Pembimbing Utama orang/satu akun role `admin`; mahasiswa role `student`; pengawas bidang tanpa akun. Satu sesi kantor per mahasiswa per hari kerja dengan Check-In/Out sah; konfirmasi sebelum Check-Out; waktu server; mahasiswa tidak mengubah/menghapus; pembimbing utama (akun Admin yang ditugaskan) mengoreksi dengan audit nilai asli/baru, tindakan, alasan, identitas, dan waktu. GPS gagal validasi tidak otomatis sah; pengecualian/koreksi harus disetujui akun Admin/Pembimbing Utama. |
| **CONFIRMED BY SUPERVISOR** | Semua field identitas yang tersedia pada prototype wajib: nama lengkap, email, nomor telepon, nama instansi/sekolah; tidak ada field identitas tambahan yang boleh diasumsikan. Surat Rekomendasi dari institusi pendidikan ber-PKS adalah satu-satunya dokumen wajib; tidak ada dokumen wajib tambahan; format yang diperbolehkan PDF (`.pdf`), Word (`.doc`), dan Word (`.docx`). Tidak ada batas bisnis jumlah dokumen atau ukuran file. Admin memeriksa kesesuaian penerbit dan tidak diasumsikan ada pemeriksaan otomatis daftar institusi PKS. GPS radius 50 m, pencatatan waktu WITA, foto JPG/PNG maks 2 MB, validasi/catatan laporan, ekspor PDF, notifikasi internal, tanpa WhatsApp otomatis, tanpa integrasi Smart Campus. |
| **TEMPORARY TECHNICAL RECOMMENDATION** | Relasi `internships.primary_supervisor_id` (nama final TBD) ke `users.id` akun role `admin` yang ditugaskan per internship; validasi role dan assignment pada aplikasi. Jangan mengasumsikan semua Admin menangani semua mahasiswa. Aktivasi email/token tetap rekomendasi teknis sementara. |
| **Temporary Assumption** | Nilai status dan detail schema absensi tugas luar belum dirancang; aturan teknis operasional yang belum disepakati tidak boleh dianggap keputusan bisnis. |
| **BUSINESS DECISION PENDING** | Cakupan assignment jika terdapat lebih dari satu akun Admin (mahasiswa yang ditangani per akun); keputusan bisnis pending sebelumnya tetap berlaku: status pendaftaran/review, periode aktif bersamaan, definisi hari kerja, jam/sesi, bukti GPS, komunikasi koreksi, format upload, waktu submission, klarifikasi, retensi, dan lainnya. Radius kantor 50 m dan penyatuan akun Admin/Pembimbing bukan pending. |

---

**Status dokumen:** rancangan database beserta catatan implementasi per 19 November 2026; keputusan yang dikonfirmasi pembimbing dan pengguna menjadi requirement, sedangkan bagian berlabel pending tetap memerlukan keputusan. Pembaruan dokumentasi absensi ini tidak mengubah migration atau database.

## IMPLEMENTATION READINESS AND NEXT STEPS

| Status | Kesiapan/kebutuhan |
|---|---|
| **CONFIRMED BY SUPERVISOR** | Empat field prototype (nama lengkap, email, nomor telepon, nama instansi/sekolah) wajib; tidak ada field identitas lain yang ditetapkan. Surat Rekomendasi ber-PKS adalah satu-satunya dokumen wajib; PDF/`.pdf`, Word/`.doc`, dan Word/`.docx` diperbolehkan. Tidak ada batas bisnis jumlah dokumen atau ukuran file. Akun role `student` dibuat otomatis setelah diterima, bukan saat ditolak; akun tidak otomatis membuat `internship`. Absensi kantor memakai GPS ke titik kantor dengan radius tetap 50 m. Absensi tugas luar resmi tidak membutuhkan titik GPS sementara, memakai Check-In saat mulai dan Check-Out saat selesai secara terpisah, dan final submission wajib memuat minimal satu foto kegiatan; undangan tidak wajib. Pembimbing utama satu-satunya verifier, pengawas bidang bukan verifier, dan verifikasi tidak perlu seketika. Admin menginput periode manual; satu akun dapat mempunyai beberapa riwayat internship. |
| **CONFIRMED BY USER** | Admin Dinas Kesehatan dan Pembimbing Utama orang/satu akun role `admin`; mahasiswa role `student`; pengawas bidang tanpa akun. Satu sesi kantor per mahasiswa per hari kerja dengan Check-In/Out sah; konfirmasi sebelum Check-Out; waktu server; mahasiswa tidak mengubah/menghapus; pembimbing utama (akun Admin yang ditugaskan) mengoreksi dengan audit nilai asli/baru, tindakan, alasan, identitas, dan waktu. GPS gagal validasi tidak otomatis sah; pengecualian/koreksi harus disetujui akun Admin/Pembimbing Utama. |
| **TEMPORARY TECHNICAL RECOMMENDATION** | Upload privat, validasi ekstensi dan MIME/konten, nama file internal, pembatasan laju serta limit operasional yang dapat dikonfigurasi. Limit ukuran/kuota tersebut adalah proteksi server, bukan batas bisnis pembimbing. Untuk koreksi, gunakan log append-only terpisah dan constraint sesi kantor yang scoped sesuai jenis/mahasiswa/hari setelah definisi hari kerja dan internship aktif diputuskan. Aktivasi email menggunakan token sekali pakai/kedaluwarsa dan password mandiri hanya rekomendasi sementara. |
| **BUSINESS DECISION PENDING** | Aturan pendaftaran ganda; penerimaan dokumen opsional; status pendaftaran final dan transisinya; akses/status calon; mekanisme penyampaian informasi login dan ketentuan aktivasi/password; hubungan satu atau beberapa periode ke permohonan; internship aktif bersamaan; definisi hari kerja; jam kerja/jumlah sesi per jenis; ambang akurasi dan kasus teknis GPS; kriteria/bukti pengecualian GPS; GPS tugas luar; sumber informasi koreksi Check-Out dan komunikasi ke pembimbing; format foto/limit operasional; waktu draft/final; status dan penanganan pengajuan menunggu; klarifikasi; keterlambatan, izin, sakit, koreksi lain; pergantian pembimbing; serta konvensi penyimpanan waktu dan aturan operasional lainnya. Nilai status periode `upcoming`/`active`/`completed` dan aturan tanggalnya telah dikonfirmasi, bukan pending. Radius kantor tetap 50 m dan tidak pending. |
| **LEGACY DESIGN TO REVIEW** | `roles.internal.supervisor` dan `/dashboard/supervisor` masih ada; route hanya merender placeholder generik ber-middleware role. Tidak ada dashboard supervisor khusus. Jangan menghapus role/route sebelum audit dampak. |
| **IMPLEMENTATION REQUIREMENT** | `attendance_records` belum menjamin satu sesi kantor per mahasiswa/hari kerja (indeks `(internship_id, attendance_date)` non-unik), belum menyimpan audit koreksi atau alur pengecualian GPS. Rancang log append-only, pembatasan sesi kantor, dan otorisasi akun role `admin` sesuai assignment internship. FK assignment internship sudah tersedia. Schema attendance belum mendukung tipe tugas luar, bukti foto, final submission/verifier. Manajemen data periode Admin telah mendukung pembuatan dalam transaksi untuk aplikasi accepted dan student aktif dengan Admin Pembimbing aktif; status otomatis tersimpan dan dihitung saat dibaca dari tanggal. Tidak ada migration baru atau efek samping pembuatan akun/absensi. |

Urutan implementasi:

1. Selesaikan konfigurasi SMTP/non-log dan `APP_URL`; uji email aktivasi melalui mail catcher atau SMTP uji.
2. Finalisasi dengan pembimbing kanal penyampaian login dan ketentuan aktivasi; aktivasi email saat ini adalah rekomendasi teknis sementara yang sudah diimplementasikan.
3. Finalisasi status pendaftaran, aturan duplikasi, penerimaan berkas opsional, dan mekanisme cek status calon.
4. Jalankan pengujian integrasi submission, validasi, unggahan dan akses privat, keputusan, konflik email, aktivasi/resend, serta pemisahan akun dan periode magang.
5. Finalisasi nilai/transisi status pendaftaran dan review, lalu implementasikan keputusan diterima/ditolak dengan pencatatan Admin dan waktu.
6. Provision akun baru role `student` hanya pada penerimaan; penolakan tidak membuat akun dan pembuatan akun tidak membuat `internship`.
7. Setelah mekanisme login disepakati, implementasikan aktivasi. Email dan token aktivasi tetap rekomendasi sementara sampai keputusan pembimbing.
8. Lanjutkan implementasi absensi kantor dan tugas luar setelah desain schema, koreksi, GPS, dan batasan sesi disetujui; periode dapat dibuat manual dengan status turunan berbasis tanggal.
