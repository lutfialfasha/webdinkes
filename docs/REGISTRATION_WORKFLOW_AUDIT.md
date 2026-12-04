# Audit Alur Pendaftaran Magang dan Verifikasi Admin

**Proyek:** Sistem Informasi Pengelolaan Magang dan Absensi Digital Dinas Kesehatan Kota Banjarmasin  
**Tanggal audit:** 18 November 2026 (pembaruan implementasi provisioning akun)  
**Status sumber produk:** PRD v0.6 (draft; kebutuhan yang telah dikonfirmasi dibedakan dari keputusan pending)

## Cakupan dan sumber

Audit membandingkan alur kebutuhan dengan route, middleware, controller, Blade view, model, migration, schema database aktif, dan feature test. PDF yang tersedia di repo adalah `docs/referensi/BAB_I_ABSENSI_DIGITAL_DINKES.pdf` dan `docs/referensi/Analisa_Kebutuhan_aplikasi.pdf`; nama file kedua menggunakan underscore, berbeda dari penulisan `Analisa Kebutuhan aplikasi.pdf` pada instruksi dan metadata PRD.

Isi PDF dibaca dari bagian Latar Belakang, Tujuan, Manfaat, Ruang Lingkup, aktor, matriks fitur, KF-01/KF-02, batasan, dan alur sistem. BAB I menyebut calon dari luar membawa surat pengantar dan proposal dalam proses lama, mengusulkan pendaftaran daring serta pemantauan status, dan menyebut pembuatan akun otomatis setelah verifikasi. Analisa Kebutuhan meminta portal pendaftaran dan unggah PDF (KF-01), serta panel Admin untuk memverifikasi, menerima/menolak, dan memicu pembuatan akun (KF-02). Daftar berkas historis di PDF tidak dengan sendirinya menetapkan daftar dokumen wajib untuk formulir digital.

Audit implementasi awal dilakukan pada 17 November 2026. Pembaruan 18 November 2026 meninjau kembali kode, migration, dan feature test setelah submission publik, upload dokumen, keputusan Admin, provisioning akun, serta aktivasi diimplementasikan. Test menggunakan SQLite in-memory; database utama tidak diubah pada tahap ini. Bagian temuan di bawah menyatakan keadaan terkini, sementara catatan tanggal audit awal dipertahankan sebagai riwayat.

Label pada laporan ini:

- **Kebutuhan terkonfirmasi** — tercantum sebagai kebutuhan eksplisit atau informasi terbaru dari pembimbing.
- **Sudah diimplementasikan** — dapat dibuktikan dari aplikasi saat ini.
- **Kekurangan implementasi** — kebutuhan belum tersedia atau baru prototipe.
- **Asumsi sementara** — sudah digunakan oleh implementasi tetapi belum menjadi keputusan bisnis final.
- **Menunggu keputusan** — belum ditetapkan pembimbing; tidak disimpulkan oleh audit ini.

## A. Ringkasan hasil audit

| Area | Temuan |
|---|---|
| Alur calon peserta | Beranda, GET/POST `/pendaftaran`, validasi field, dan penyimpanan submission dengan dokumen privat tersedia. Penerimaan dokumen tambahan bersifat teknis dan keputusan bisnisnya masih pending. |
| Akses calon | Login calon tidak disediakan. Login internal menerima role yang terdaftar pada konfigurasi internal. Mekanisme cek status tanpa akun belum tersedia dan masih menunggu keputusan. |
| Alur Admin | Login, dashboard, daftar, pencarian/filter, detail, unduhan dokumen, serta terima/tolak sudah tersedia untuk data pendaftaran yang telah ada. Route Admin memakai middleware `auth`, `active`, dan `role:admin`. |
| Keputusan Admin | Status, waktu, admin pemutus, dan catatan disimpan dalam transaksi. Keputusan hanya dapat dibuat saat status masih `pending`; pengulangan ditolak. Nilai status saat ini secara eksplisit ditandai asumsi sementara. |
| Setelah diterima | Sistem membuat akun `student` inactive dan mengisi `applicant_id` dalam transaksi yang sama dengan keputusan. Penolakan tidak membuat akun. Email aktivasi adalah rekomendasi teknis sementara yang diimplementasikan; SMTP/non-log harus dikonfigurasi. Tidak ada backfill atau pembuatan `internship` otomatis. |
| Database | Schema aktif memiliki `institution_name` nullable untuk data lama; submission baru mewajibkan field itu. `applicant_email` dan `applicant_phone` tetap nullable di schema tetapi diwajibkan oleh validasi aplikasi. `password_reset_tokens` yang sudah ada digunakan untuk aktivasi. |
| Keamanan | Submission memvalidasi dan menyimpan berkas melalui private storage; unduhan tetap dibatasi ke Admin aktif, scoped ke pendaftaran, memeriksa path, ekstensi/MIME, serta nama file. Provisioning memeriksa email duplikat, memakai locking/transaction, dan resend aktivasi dibatasi role serta rate limit. |

**Kesimpulan:** alur end-to-end dari submission publik sampai keputusan Admin dan provisioning akun telah tersedia. Aktivasi memakai rekomendasi email sementara, belum menjadi keputusan pembimbing; konfigurasi SMTP/non-log diperlukan untuk mengirim tautan. Status final/duplikasi, cek status calon, dan keputusan bisnis lain yang tercatat di bawah tetap pending.

## B. Alur calon peserta saat ini

| Proses | Status | Bukti implementasi / catatan |
|---|---|---|
| Mengakses beranda | **Sudah tersedia** | `GET /` merender `welcome` (`routes/web.php:13–15`). Beranda memiliki tautan ke kerangka pendaftaran (`resources/views/welcome.blade.php`). |
| Membuka halaman pendaftaran | **Sudah tersedia** | `GET /pendaftaran` adalah route publik; form mengirim POST CSRF-protected ke route `applications.store` dengan rate limit. |
| Mengisi identitas calon | **Sudah tersedia** | Nama lengkap, email, nomor telepon, dan nama institusi/sekolah diwajibkan melalui validasi backend. Tidak ada field identitas tambahan. |
| Mengisi nama instansi/sekolah | **Sudah tersedia** | Field `institution_name` disimpan pada schema; nullable hanya untuk kompatibilitas data lama dan required untuk submission baru. |
| Menyiapkan Surat Rekomendasi dari institusi ber-PKS | **Persyaratan terkonfirmasi; pemeriksaan manual Admin** | Form mewajibkan Surat Rekomendasi dan mendukung PDF, DOC, DOCX. Admin tetap memeriksa kesesuaian penerbit PKS; tidak ada integrasi otomatis. |
| Dokumen tambahan, jumlah, dan ukuran | **Tidak ada dokumen wajib tambahan; batas bisnis jumlah/ukuran tidak ditetapkan** | Penerimaan dokumen opsional selain Surat Rekomendasi belum dijelaskan. Tidak ada batas bisnis jumlah file atau ukuran. Implementasi tetap perlu menerapkan limit teknis operasional yang wajar sebagai proteksi server, bukan mengatribusikannya kepada pembimbing. |
| Mengunggah dokumen | **Sudah tersedia** | Dokumen divalidasi dan disimpan pada private storage. Limit 2 MB/file dan 7 MB total adalah batas operasional aplikasi, bukan ketentuan bisnis. |
| Mengirim pendaftaran | **Sudah tersedia** | POST publik menyimpan pendaftaran dan metadata dokumen setelah validasi; proses penyimpanan memakai transaksi. |
| Mengetahui status pendaftaran | **Menunggu keputusan pembimbing; belum tersedia** | PRD menyebut manfaat pemantauan status, tetapi matriks akses menyatakan calon tidak login; cara cek status belum dipilih (`docs/PRD.md:72, 157, 177, 208`). Tidak ada route status. Kolom token status yang diusulkan di DDS juga tidak ada pada schema MySQL aktif. |
| Login sebelum diterima | **Tidak tersedia dan tidak diasumsikan** | Calon tidak mempunyai akun sebelum diterima. Saat diterima, akun `student` dibuat inactive; login baru dapat dilakukan setelah aktivasi berhasil. Mekanisme email aktivasi masih rekomendasi teknis sementara. |

### Perbedaan sumber kebutuhan calon

1. BAB I bagian Latar Belakang menyebut proses lama menggunakan surat pengantar dan proposal cetak. Itu adalah deskripsi proses lama, bukan penetapan lengkap field atau dokumen wajib pada portal digital.
2. BAB I bagian Manfaat menginginkan pemantauan status dari mana saja. PRD §4.1 mencatat matriks akses tanpa login bagi calon, sementara mekanisme status masih TBD. Jangan menambahkan login calon atau pelacakan status sebelum pembimbing memilih mekanismenya.
3. Pembuatan akun mahasiswa role `student` setelah penerimaan telah dikonfirmasi dan diimplementasikan. Pada transaksi keputusan, akun inactive dibuat dan ditautkan lewat `applicant_id`; konflik email menjaga status tetap pending. Tidak ada backfill atau pembuatan record/periode `internship` otomatis. Cara penyampaian login belum diputuskan; email aktivasi bertoken sekali pakai/kedaluwarsa adalah rekomendasi teknis sementara yang sudah diterapkan, bukan keputusan pembimbing.
4. Keputusan terbaru menetapkan nama lengkap, email, nomor telepon, dan nama instansi/sekolah pada prototype sebagai field wajib; tidak ada field identitas tambahan yang boleh diasumsikan. Surat Rekomendasi ber-PKS merupakan satu-satunya dokumen wajib yang ditetapkan. PDF, Word `.doc`, dan Word `.docx` diperbolehkan. Tidak ada batas bisnis jumlah dokumen atau ukuran file; penanganan dokumen opsional dan limit teknis tetap perlu diperhatikan.

## C. Alur Admin saat ini

| Proses | Status | Bukti implementasi / catatan |
|---|---|---|
| Admin login | **Sudah tersedia** | Login memakai guard `web`, memverifikasi akun aktif dan role internal, lalu meregenerasi session (`app/Http/Controllers/Auth/LoginController.php:21–50`). |
| Membuka dashboard | **Sudah tersedia** | Dashboard menghitung total, pending, accepted, rejected, dan pendaftaran terbaru (`AdminDashboardController.php:11–29`). Route Admin berada di group `auth` + `active`, dengan tambahan `role:admin` (`routes/web.php:28–38`). |
| Melihat daftar pendaftar | **Sudah tersedia untuk record yang ada** | Controller mengambil `InternApplication`, mengurutkan, dan memaginasi 15 record (`InternApplicationController.php:31–49`). Belum ada jalur publik untuk membuat record baru. |
| Mencari dan memfilter | **Sudah tersedia** | Pencarian nama/email dibatasi 100 karakter; status divalidasi terhadap label konfigurasi (`InternApplicationController.php:22–40`). |
| Membuka detail | **Sudah tersedia** | Detail memuat relasi dokumen, Admin pemutus, dan pemohon (`InternApplicationController.php:52–59`). |
| Melihat/mengunduh dokumen | **Sudah tersedia untuk dokumen yang tercatat** | Detail menampilkan metadata dan tautan unduh (`resources/views/dashboard/admin/applications/show.blade.php:54–88`). Download mengecek bahwa dokumen milik permohonan pada URL, memvalidasi path, keberadaan file, dan MIME PDF, lalu memakai disk `private` (`InternApplicationController.php:62–100`). |
| Menerima atau menolak | **Sudah tersedia** | Form POST dengan CSRF hanya ditampilkan saat status pending (`show.blade.php:108–126`); controller membatasi nilai keputusan pada `decision_codes` (`InternApplicationController.php:103–112`). |
| Menyimpan keputusan, waktu, Admin | **Sudah tersedia** | Controller mengunci record, memeriksa status pending, lalu menulis `status`, `decided_by_id` dari user terautentikasi, `decided_at`, dan catatan dalam transaksi (`InternApplicationController.php:114–136`). |
| Menangani keputusan berulang | **Sudah tersedia** | Status selain pending ditolak tanpa perubahan (`InternApplicationController.php:126–128, 143–147`). Test mencakup pengiriman ulang (`AdminApplicationWorkflowTest.php:351–372`). |

### Proteksi route Admin

Route list aktual menampilkan kelima route Admin (dashboard, daftar, detail, keputusan, unduhan) dengan middleware `web`, `auth`, `active`, `role:admin`. Sumbernya `routes/web.php:28–50`, alias middleware `bootstrap/app.php:17–21`, dan pemeriksaan role di `app/Http/Middleware/RequireRole.php:16–29`. `EnsureUserIsActive` mengeluarkan akun nonaktif dan menginvalidasi sesi (`app/Http/Middleware/EnsureUserIsActive.php:17–28`).

Test mencakup guest yang diarahkan ke login, mahasiswa/pembimbing yang ditolak, dan non-admin yang tidak dapat mengunduh dokumen (`AdminApplicationWorkflowTest.php:374–417`).

## D. Perbandingan kebutuhan dan implementasi

| Kebutuhan | Status saat ini | Kekurangan / batas audit |
|---|---|---|
| Portal pendaftaran publik | **Sudah diimplementasikan** | GET dan POST publik tersedia dengan validasi submission dan penyimpanan berkas privat. Mekanisme pemeriksaan status oleh calon belum tersedia dan masih pending. |
| Mengumpulkan identitas | **Sudah diimplementasikan** | Empat field identitas wajib divalidasi; email dan telepon tetap nullable dalam schema lama. Aturan pendaftaran ganda masih pending. |
| Mengumpulkan berkas | **Sudah diimplementasikan** | Surat Rekomendasi wajib; PDF, `.doc`, `.docx` didukung. Dokumen opsional dan batas bisnis jumlah/ukuran tetap sesuai keputusan; kontrol upload operasional terpisah. |
| Admin memverifikasi dan memutuskan | **Sudah diimplementasikan untuk record yang ada** | Fitur panel tersedia, tetapi tidak dapat menerima record dari calon lewat aplikasi. Nilai status accepted/rejected masih asumsi sementara. |
| Akun mahasiswa setelah diterima | **Sudah diimplementasikan** | Penerimaan pending membuat akun `student` inactive dan mengisi `applicant_id` dalam transaksi. Email duplikat menggagalkan penerimaan dan penolakan tidak membuat akun. Data accepted lama tidak di-backfill. Tidak ada `Internship` otomatis. |
| Pemberitahuan keputusan | **Belum tersedia pada alur pendaftaran** | Dokumen kebutuhan menyebut notifikasi internal, tetapi penerima tanpa akun dan cara pemberitahuan calon belum diputuskan (`docs/PRD.md:158, 212`; Decision Register §1 dan §6). |
| Pengecekan status oleh calon | **Menunggu keputusan** | Tidak ada login calon atau route status; kebutuhan BAB I belum dipetakan ke mekanisme yang disetujui. |

## E. Temuan database dan relasi

Schema MySQL aktif mengonfirmasi tabel dan kolom berikut. Keterangan ini berdasarkan struktur schema, bukan isi data.

| Area | Struktur aktual | Penilaian |
|---|---|---|
| Identitas permohonan | Schema aktif memiliki `applicant_name` NOT NULL, `applicant_email`/`applicant_phone` nullable, `institution_name` nullable untuk data lama, `applicant_id` nullable, dan metadata keputusan. | Validasi submission mewajibkan empat field identitas. `institution_name` ditambahkan lewat migration additive; tidak ada perubahan schema pada tahap provisioning akun. |
| Akun mahasiswa dan aktivasi | Keputusan pembimbing mensyaratkan akun `student` setelah accepted. `applicant_id` nullable telah digunakan untuk menghubungkan akun yang dibuat. | Provisioning dan relasi diimplementasikan tanpa mengubah skema pada tahap ini. Token memakai `password_reset_tokens` yang sudah ada. Mekanisme email/token adalah rekomendasi teknis sementara yang sudah diterapkan; keputusan resmi kanal login/aktivasi masih pending. Jangan menyamakan akun dengan periode `internships`. |
| Pemohon dan Admin pemutus | `applicant_id` dan `decided_by_id` FK nullable ke `users.id`, dengan `ON DELETE SET NULL`. Model menyediakan `applicant()` dan `decidedBy()`; `User` menyediakan inverse relations (`app/Models/User.php:35–44`). | Relasi sesuai untuk calon tanpa akun dan Admin pemutus. Jika akun Admin dihapus permanen, ID pemutus menjadi NULL sehingga atribusi tidak lagi dapat ditelusuri ke akun tertentu; saat ini tidak ditemukan route hapus user. |
| Dokumen | `application_documents.intern_application_id` NOT NULL FK ke permohonan dengan RESTRICT; tipe, path, nama asli, MIME, ukuran, dan waktu unggah wajib. Index `(intern_application_id, document_type)` tidak unique. | Metadata dapat mendukung format yang diizinkan setelah validasi upload diimplementasikan. Tidak ada batas bisnis jumlah dokumen; jenis opsional selain Surat Rekomendasi belum diputuskan. Limit teknis ukuran/kuota harus ditetapkan secara wajar sebagai kontrol server, bukan aturan pembimbing. Migration: `2026_11_17_090611_create_application_documents_table.php:14–24`; model: `ApplicationDocument.php:18–21`. |
| Status permohonan | Kolom `status` adalah varchar NOT NULL tanpa default; konfigurasi menggunakan `pending`, `accepted`, `rejected`. | State machine belum disetujui. `config/intern-applications.php:3–6` menyebut nilai konfigurasi sebagai asumsi sementara; jangan menganggapnya final. |
| Status calon | DDS pernah mengusulkan `application_code_hash` dan expiry sebagai alternatif; kolom tersebut tidak ada di migration/schema aktif dan belum diputuskan. | Tidak ada data atau mekanisme saat ini untuk lookup status tanpa login. |
| Relasi permohonan–magang | `InternApplication::internships()` adalah has-many; migration dan schema aktif memiliki FK `internships.intern_application_id` tanpa unique. `student_id` wajib. | Secara teknis mengizinkan beberapa periode per permohonan. Jumlah periode masih pending (`docs/DATABASE_DESIGN_SPECIFICATION.md:175, 316`; migration `2026_11_17_091840_create_internships_table.php:14–22`). Tidak ada pembuatan periode saat keputusan diterima. |
| Pembimbing pada periode | DDS §7/ERD mengusulkan `internships.supervisor_id`, tetapi migration dan schema MySQL aktif tidak memilikinya; model `Internship` juga belum punya relasi supervisor. | Perbedaan DDS dengan implementasi/schema yang perlu diselaraskan sebelum membangun penugasan pembimbing. Jumlah dan pergantian pembimbing sendiri masih menunggu keputusan. |

## F. Temuan keamanan

| Risiko | Kontrol yang ditemukan | Sisa risiko / rekomendasi |
|---|---|---|
| Dokumen diakses tanpa autentikasi | Route unduh ada di group Admin ber-middleware `auth`, `active`, `role:admin`; file diambil melalui disk `private` (`config/filesystems.php:41–48`). | Tidak ditemukan route publik untuk membuka/mengunduh dokumen. Pertahankan pola ini saat menambahkan upload. |
| Dokumen permohonan lain diunduh | Route memakai scoped binding; controller juga mencari dokumen di relasi permohonan dan menolak jika tidak cocok (`routes/web.php:47–49`; `InternApplicationController.php:62–73`). | Test lintas permohonan mengharapkan 404 (`AdminApplicationWorkflowTest.php:253–269`). |
| Path storage bocor atau traversal | Path tidak ditampilkan di view. Controller menolak absolute path, backslash, null byte, scheme, segmen kosong, `.` dan `..`; filename download dibatasi ke basename dan karakter kontrol dihapus (`InternApplicationController.php:70–100, 155–175`). | Filename asli memang ditampilkan di halaman Admin (`show.blade.php:73–79`), tetapi Blade melakukan escaping. Pertahankan escaping dan validasi metadata ketika upload diaktifkan. |
| Konten selain PDF diunduh sebagai PDF | MIME metadata dan MIME storage diperiksa sebelum unduh; response memberi `X-Content-Type-Options: nosniff` (`InternApplicationController.php:82–100`). | Validasi unggahan belum ada karena upload belum tersedia. Saat implementasi, validasi konten aktual, ukuran yang telah disetujui, nama/path acak, dan penyimpanan privat harus dilakukan server-side. |
| Pengguna mengubah keputusan atau identitas Admin | Route hanya untuk Admin aktif; actor ID berasal dari sesi server, bukan `decided_by_id` payload. Nilai keputusan dibatasi config dan request tervalidasi (`InternApplicationController.php:103–118`). | Test mengirim nilai `decided_by_id` palsu dan memastikan ID Admin login tetap tersimpan (`AdminApplicationWorkflowTest.php:305–328`). |
| Keputusan dikirim berulang/bersamaan | Transaksi dan `lockForUpdate`; hanya status pending dapat berubah. Pengiriman ulang ditolak (`InternApplicationController.php:120–147`). | Status dan transisi yang digunakan masih asumsi sementara. Finalisasikan aturan bisnis sebelum menjadikan konfigurasi status sebagai kebijakan tetap. |
| Endpoint Admin diakses calon/non-admin | Semua route Admin memakai `auth`, `active`, dan `role:admin`; `RequireRole` menolak role lain. Login hanya mengizinkan role internal (`routes/web.php:28–50`; `RequireRole.php:16–29`; `LoginController.php:38–45`). | Test guest, student, supervisor, dan non-admin mencakup batas akses tersebut. |
| Pendaftaran publik menyimpan payload atau file | **Ya, melalui submission tervalidasi** | POST `applications.store` memvalidasi field/dokumen, memakai CSRF dan rate limit, serta menyimpan metadata dan file ke private storage. Tidak ada route publik untuk mengubah keputusan atau role. |
| Penyajian URL berkas lokal | Disk `private` yang dipakai controller memiliki `serve=false`. Disk `local` berbagi root `storage/app/private` tetapi `serve=true` (`config/filesystems.php:33–48`). | Tidak ditemukan pemakaian `local` atau `temporaryUrl` untuk berkas pendaftaran. Hindari menghasilkan URL publik/bertanda tangan melalui disk `local` untuk dokumen pribadi; gunakan disk `private` dan route otorisasi Admin. |

## G. Keputusan yang masih menunggu pembimbing

| Topik | Status / pertanyaan yang perlu diputuskan |
|---|---|
| Akses dan cek status calon | Calon tidak login menurut matriks PRD, tetapi BAB I menginginkan pemantauan status. Pilih mekanisme tanpa akun atau ubah matriks secara resmi. Jangan mengarang akses calon. |
| Field dan duplikasi | Empat field identitas telah dikonfirmasi wajib; field tambahan tidak boleh diasumsikan. **Pending:** aturan pendaftaran ganda. `institution_name` sudah ada nullable untuk data lama; email/telepon tetap nullable pada schema. |
| Dokumen wajib | Surat Rekomendasi dari instansi/institusi pendidikan ber-PKS adalah satu-satunya dokumen wajib yang ditetapkan. Tidak ada dokumen wajib tambahan. Admin memeriksa kesesuaian institusi penerbit dengan ketentuan PKS; tidak ada integrasi otomatis yang diasumsikan. |
| Format, jumlah, dan batas unggah | Format yang diperbolehkan PDF, Word `.doc`, dan Word `.docx`. Tidak ada batas bisnis jumlah dokumen atau ukuran file. Penerimaan dokumen opsional belum dijelaskan; limit teknis upload/kuota yang wajar tetap diperlukan untuk perlindungan server dan bukan keputusan pembimbing. |
| Pemeriksaan PKS | Admin perlu memeriksa kesesuaian institusi penerbit. Cara pembuktian/rujukan administratif belum dijelaskan; tidak ada integrasi otomatis yang telah disetujui. |
| State machine pendaftaran | `pending`, `accepted`, `rejected` digunakan aplikasi sebagai asumsi. Putuskan nilai, transisi, kemungkinan permintaan perbaikan, dan aturan perubahan/keputusan ulang. |
| Provisioning akun | Pembuatan akun `student` setelah accepted telah dikonfirmasi dan diimplementasikan; relasi memakai `applicant_id`. | Konflik email tidak mengubah user lain dan mempertahankan pending. Tidak ada provisioning untuk rejected/accepted lama serta tidak ada `internship` otomatis. |
| Aktivasi dan informasi login | Cara resmi penyampaian login masih pending. | Tautan aktivasi email Password Broker sudah diimplementasikan sebagai rekomendasi sementara; token kedaluwarsa/satu kali, resend Admin rate-limited dan mengganti token lama. Email memerlukan SMTP/non-log. |
| Relasi pendaftaran–periode dan pembimbing | Tetapkan satu atau banyak periode per permohonan serta jumlah/pergantian pembimbing. Perbedaan `supervisor_id` DDS dengan schema aktif perlu diselesaikan sebelum desain migration berikutnya. |
| Notifikasi calon | Kanal untuk pemohon tanpa akun belum dipilih. PRD melarang asumsi email/WhatsApp otomatis pada purwarupa. |

Daftar ini konsisten dengan PRD §10, DDS §15/§17, dan Business Rules Decision Register nomor 1–9. Rekomendasi teknis tidak dianggap keputusan bisnis.

## H. IMPLEMENTATION READINESS AND NEXT STEPS

| Status | Kesiapan/ketentuan |
|---|---|
| **CONFIRMED BY SUPERVISOR** | Empat field prototype—nama lengkap, email, nomor telepon, nama instansi/sekolah—wajib. Surat Rekomendasi ber-PKS adalah satu-satunya dokumen wajib; tidak ada dokumen wajib tambahan. Format PDF (`.pdf`), Word (`.doc`), dan Word (`.docx`) diperbolehkan. Tidak ada batas bisnis jumlah atau ukuran file. Akun role `student` dibuat hanya setelah permohonan diterima; permohonan ditolak tidak membuat akun; akun tidak otomatis membuat `internship`. |
| **TEMPORARY TECHNICAL RECOMMENDATION** | Terapkan validasi ekstensi/MIME/konten, private storage, nama file internal, rate limiting, serta limit teknis operasional yang wajar dan dapat dikonfigurasi. Limit bukan batas bisnis pembimbing. Email aktivasi dengan token sekali pakai/kedaluwarsa dan password dibuat mahasiswa adalah rekomendasi sementara; jangan mengirim password teks biasa. |
| **BUSINESS DECISION PENDING** | Aturan pendaftaran ganda; penerimaan dokumen opsional; finalisasi status/transisi pendaftaran; mekanisme cek status calon; penyampaian informasi login dan aktivasi; serta keputusan lain pada bagian G. |
| **IMPLEMENTATION REQUIREMENT** | Submission dan upload privat, empat field validasi wajib, dashboard Admin, keputusan, provisioning student inactive, aktivasi Password Broker, dan resend Admin telah diimplementasikan. `institution_name` tersedia nullable untuk data lama; submission baru wajib mengisinya. Email dan telepon tetap nullable dalam schema, tetapi diwajibkan pada request. Tidak ada backfill, akun untuk penolakan, atau internship otomatis. Email memerlukan transport non-log. |

1. **Selesaikan keputusan yang masih terbuka:** aturan pendaftaran ganda, akses/status calon, state machine, penerimaan dokumen opsional, periode, serta kanal login dan aktivasi akun. Identitas, dokumen wajib, format, dan ketiadaan batas bisnis jumlah/ukuran sudah dikonfirmasi. Pembuatan akun mahasiswa setelah penerimaan juga sudah diputuskan.
2. **Konfigurasikan aktivasi:** sediakan SMTP/non-log, `APP_URL`, dan uji email melalui mail catcher sebelum digunakan. Mekanisme email tetap rekomendasi teknis sementara sampai pembimbing memutuskan kanal login.
3. **Finalisasi keputusan bisnis pending:** putuskan aturan duplikasi pendaftaran, akses/cek status calon, status dan transisi, serta penerimaan dokumen opsional.
4. **Bangun pemeriksaan dokumen Admin:** tampilkan dokumen yang terkirim, sediakan unduhan berotorisasi, dan catat hasil pemeriksaan PKS sesuai proses manual yang ditentukan. Jangan mengklaim verifikasi otomatis daftar institusi.
5. **Implementasikan status calon hanya setelah mekanismenya dipilih:** bila tanpa akun, tetapkan token/masa berlaku/rate limit/hasil lookup minimal; bila matriks diubah, revisi hak akses secara resmi sebelum membangun autentikasi calon.
6. **Lanjutkan pengujian integrasi sebelum rilis:** uji submission, dokumen privat, keputusan, konflik email, aktivasi/resend, serta pemisahan akun mahasiswa dan periode magang.
7. **Tambah pengujian end-to-end sebelum rilis:** submission valid/tidak valid, tipe PDF/`.doc`/`.docx`, validasi/limit teknis server, akses berkas lintas permohonan, akun/role yang tidak berwenang, duplikasi, keputusan berulang/bersamaan, serta perilaku setelah penerimaan.

## Hasil pemeriksaan test

Pada audit implementasi awal 17 November 2026, Laravel test suite dijalankan dengan PHP Herd 8.5.12: **61 test lulus, 0 gagal, 333 assertions** (hasil historis). Pada pembaruan provisioning 18 November 2026, suite terkait menghasilkan **65 test lulus, 0 gagal, 414 assertions**; seluruh suite menghasilkan **88 test lulus, 0 gagal, 569 assertions**. `phpunit.xml` mengatur SQLite in-memory; test Admin dan autentikasi juga membuat koneksi SQLite in-memory sendiri. Pemeriksaan schema MySQL pada audit awal hanya read-only. Implementasi provisioning mengubah kode aplikasi, tetapi tidak membuat migration atau mengubah database.

## Addendum — Keadaan implementasi terkini (18 November 2026)

Addendum ini memperbarui status implementasi pada audit awal dan menjadi rujukan untuk keterangan lama di atas yang menyebut submission masih berupa prototype, kolom institusi belum tersedia, atau provisioning/aktivasi belum diimplementasikan. Catatan tersebut tetap menjadi riwayat keadaan pada audit awal.

| Bagian alur | Status terkini | Implementasi dan batasnya |
|---|---|---|
| Submission calon | **Sudah diimplementasikan** | GET dan POST publik `/pendaftaran`; empat field identitas diwajibkan; Surat Rekomendasi wajib; PDF/DOC/DOCX diterima. Dokumen disimpan pada private storage. Pengiriman dibatasi 2 MB/file dan 7 MB total sebagai kontrol operasional, bukan aturan bisnis. |
| Keputusan Admin | **Sudah diimplementasikan** | Admin aktif dengan role Admin memutuskan hanya record pending. Transaksi dan row lock melindungi perubahan; actor dan waktu keputusan disimpan. Konflik email saat menerima menggagalkan transaksi sehingga status tetap pending. |
| Akun setelah accepted | **Sudah diimplementasikan** | Transisi pending ke accepted membuat satu akun student inactive dan mengisi `applicant_id` di transaksi yang sama. Penolakan tidak membuat akun. Data accepted lama tidak di-backfill. Pembuatan akun tidak membuat internship. |
| Aktivasi | **Sudah diimplementasikan sebagai rekomendasi teknis sementara** | Password Broker memakai tabel `password_reset_tokens`; token sekali pakai/kedaluwarsa diganti saat resend Admin. Mahasiswa menetapkan password sendiri; password tidak dikirim. Akun tetap inactive sampai aktivasi. Mailer `log` ditolak agar token tidak tertulis ke log. SMTP/non-log dan `APP_URL` perlu dikonfigurasi. Mekanisme email belum dikonfirmasi pembimbing. |
| Schema | **Sudah mendukung alur** | `institution_name` tersedia nullable untuk kompatibilitas data lama; submission baru mewajibkannya. `applicant_email`/`applicant_phone` tetap nullable pada schema dan diwajibkan oleh validasi aplikasi. Token memakai tabel Laravel yang sudah tersedia; tidak ada migration provisioning baru. |
| Keputusan bisnis yang tersisa | **Business decision pending** | Kanal resmi informasi login/aktivasi; status pendaftaran final dan transisi; aturan pendaftaran ganda; dokumen opsional; mekanisme cek status calon; pembuatan periode internship (terpisah dari akun); serta ketentuan absensi/laporan yang tercatat di dokumen terkait. |

Unduhan PDF, DOC, dan DOCX tetap berada di balik middleware Admin, menggunakan disk private, memeriksa bahwa dokumen milik pendaftaran yang diminta, serta memvalidasi kecocokan ekstensi/MIME dan nama file. Tidak ada URL berkas publik. Test terkini mencakup submission/upload, unduhan, keputusan, provisioning, konflik email, aktivasi, token satu kali/kedaluwarsa, resend, dan akses role.
