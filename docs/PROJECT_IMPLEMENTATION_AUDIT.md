# Audit Struktur Implementasi Proyek

**Tanggal audit:** 16 November 2026  
**Ruang lingkup:** pemeriksaan read-only terhadap struktur Laravel, konfigurasi nonrahasia, manifest package, dan dokumen PRD/DDS/register keputusan. Tidak ada kode aplikasi, migration, package, konfigurasi, atau database yang diubah.

## 1. Ringkasan Kondisi Proyek

Proyek masih berada pada tahap scaffold Laravel 13.42.0. Komponen dasar Laravel tersedia, tetapi belum tampak implementasi domain pengelolaan magang: belum ada migration bisnis, model domain, controller fitur, autentikasi halaman/aksi, role atau middleware otorisasi, maupun alur pendaftaran, absensi, laporan, review, dan ekspor PDF.

Pada audit awal, perintah `php` dari shell Codex mengarah ke PHP XAMPP 8.2.12 (`C:\xampp\php\php.exe`), sehingga pemeriksaan Artisan gagal pada pemeriksaan platform Composer sebelum Laravel berjalan. Hasil itu menggambarkan PATH shell audit awal, bukan runtime Herd yang digunakan pengembang. Dalam verifikasi lanjutan untuk tahap ini, executable Herd dijalankan secara eksplisit: PHP 8.5.12, Composer 2.8.12, dan `php artisan about` berhasil. `php artisan migrate:status` juga berhasil dan mengonfirmasi ketiga migration bawaan berstatus `Ran` pada batch 1. Ini konsisten dengan hasil terminal pengembang. Tidak ada migration yang dijalankan.

## 2. File dan Komponen yang Sudah Tersedia

### Struktur utama

| Area | Yang ditemukan |
|---|---|
| Aplikasi | `app/Http/Controllers/Controller.php`, `app/Models/User.php`, `app/Providers/AppServiceProvider.php`. |
| Bootstrap dan route | `bootstrap/app.php`, `routes/web.php`, `routes/console.php`. Route web yang dideklarasikan hanya `GET /` ke view `welcome`; health route `/up` dikonfigurasi di bootstrap. |
| Konfigurasi | Konfigurasi Laravel standar tersedia, termasuk `config/app.php`, `config/auth.php`, `config/database.php`, `config/session.php`, `config/cache.php`, dan `config/queue.php`. |
| Database scaffold | Tiga file migration bawaan, satu `UserFactory`, `DatabaseSeeder.php`, dan file `database/database.sqlite`. |
| UI dan aset | `resources/views/welcome.blade.php`, `resources/css/app.css`, `resources/js/app.js`, `resources/js/bootstrap.js`, `vite.config.js`, serta `public/build/manifest.json` dan aset hasil build. |
| Pengujian | `tests/TestCase.php`, satu feature test contoh, satu unit test contoh, dan `phpunit.xml`. |
| Dokumen | PRD, DDS, register keputusan bisnis, serta dua PDF referensi ada di `docs/`. |

### Migration dan statusnya

Migration yang ada hanya membuat tabel bawaan Laravel:

1. `0001_01_01_000000_create_users_table.php`: `users`, `password_reset_tokens`, dan `sessions`.
2. `0001_01_01_000001_create_cache_table.php`: `cache` dan `cache_locks`.
3. `0001_01_01_000002_create_jobs_table.php`: `jobs`, `job_batches`, dan `failed_jobs`.

Pada percobaan awal dengan perintah `php` default, `php artisan migrate:status` gagal pada pemeriksaan platform Composer dan tidak sampai mengakses database. Verifikasi lanjutan dengan executable Herd 8.5.12 mengonfirmasi tiga migration bawaan berstatus `[1] Ran`. Tidak ada migration bisnis untuk 11 tabel yang diusulkan DDS; status `Ran` hanya berlaku untuk migration bawaan tersebut.

### Model, relasi, controller, route, middleware, dan autentikasi

- `User` adalah satu-satunya model. Model memakai `HasFactory` dan `Notifiable`, menetapkan fillable/hidden attributes, dan cast password hashed serta `email_verified_at` sebagai datetime. Belum ada relasi domain.
- Satu-satunya controller adalah base `Controller`; belum ada controller fitur.
- `routes/web.php` hanya mendeklarasikan halaman root. Tidak ditemukan route login/logout, pendaftaran, dashboard, CRUD, absensi, laporan, review, atau PDF.
- `bootstrap/app.php` memakai konfigurasi middleware default tanpa registrasi middleware aplikasi tambahan. Folder middleware aplikasi dan policy belum tersedia.
- `config/auth.php` memiliki guard web berbasis session dan provider Eloquent `User`, tetapi belum ada halaman/aksi autentikasi atau pembatasan role aplikasi.

### Frontend: Blade, Bootstrap, JavaScript, dan Vite

Saat audit awal, frontend masih halaman welcome bawaan Laravel dengan Tailwind. Pada penyelarasan tahap pertama, halaman welcome telah menggunakan kelas Bootstrap dan CSS/JavaScript Bootstrap dimuat melalui Vite. Belum ada komponen atau halaman fitur magang.

Versi yang dideklarasikan pada `package.json` dan terpasang di `node_modules`:

| Package | Versi terpasang |
|---|---:|
| `axios` | 1.21.1 |
| `bootstrap` | 5.3.9 |
| `concurrently` | 9.2.5 |
| `laravel-vite-plugin` | 2.1.0 |
| `vite` | 7.3.8 |

Node runtime yang terdeteksi adalah 22.20.0. Aset build tersedia, tetapi audit ini tidak menguji apakah aset tersebut sesuai dengan kondisi source saat ini.

### Package Composer

`composer show --direct` mengonfirmasi package langsung terpasang berikut:

| Package | Versi |
|---|---:|
| `laravel/framework` | 13.42.0 |
| `laravel/boost` | 2.10.4 |
| `laravel/tinker` | 3.1.0 |
| `fakerphp/faker` | 1.24.1 |
| `laravel/pail` | 1.3.0 |
| `laravel/pint` | 1.32.2 |
| `mockery/mockery` | 1.6.15 |
| `nunomaduro/collision` | 8.9.6 |
| `phpunit/phpunit` | 12.5.43 |

`composer.json` mensyaratkan PHP `^8.3`, sedangkan pemeriksaan platform dependency terpasang menolak PHP di bawah 8.4.1. PHP Herd 8.5.12 memenuhi keduanya; PHP XAMPP 8.2.12 yang dipilih shell Codex awal tidak memenuhi pemeriksaan platform. Untuk Artisan dan PHPUnit, gunakan Herd secara eksplisit atau pastikan PATH shell menunjuk ke Herd.

### Konfigurasi database dan timezone

- `.env` menunjuk `DB_CONNECTION=mysql`, host `127.0.0.1`, port `3306`, dan database `absensi_dinkes`; nilai kredensial tidak ditampilkan dalam laporan ini.
- `config/database.php` memiliki koneksi MySQL, MariaDB, SQLite, dan driver lain. Berkas SQLite lokal tersedia, tetapi konfigurasi runtime dari `.env` memilih MySQL.
- `config/app.php` menetapkan timezone `Asia/Makassar` (WITA). `.env` tidak menetapkan `APP_TIMEZONE` pada pemeriksaan ini.
- `.env` memilih database untuk session, cache, dan queue. Tabel infrastrukturnya tercakup dalam migration bawaan yang tersedia.
- `php artisan about` melalui Herd mengonfirmasi koneksi aplikasi `mysql` dan timezone `Asia/Makassar`; versi server database tidak diperiksa. Versi MariaDB 10.4.32 di DDS tetap merupakan kondisi yang dicatat sebelumnya.

### Kondisi awal pengujian aplikasi

Ditemukan dua test contoh: feature test yang meminta `GET /` menghasilkan HTTP 200, dan unit test yang hanya memeriksa `true`. Keduanya belum menguji perilaku produk. `phpunit.xml` mengatur testing memakai SQLite `:memory:`, session/cache array, dan queue sync. Test suite **tidak dijalankan** dalam audit ini, sehingga hasil lulus/gagal belum diketahui. Shell Codex awal memakai PHP yang tidak kompatibel; Herd 8.5.12 tersedia untuk menjalankan pemeriksaan lanjutan.

## 3. Komponen yang Belum Tersedia

- Migration, model, relasi, factory, dan seeder untuk domain magang.
- Route dan controller untuk pendaftaran, verifikasi admin, aktivasi akun, dashboard, absensi, laporan, review, notifikasi, dan ekspor PDF.
- Form Request/validasi domain, policy, middleware role, halaman autentikasi, dan view fitur.
- Komponen UI responsif untuk empat aktor serta JavaScript geolocation dan interaksi fitur.
- Implementasi private upload untuk dokumen/foto, aturan akses file, serta retensi.
- Implementasi geofence 50 m, waktu absensi server, audit titik/radius, dan aturan pengecualian.
- Alur status pendaftaran/laporan/review, versioning laporan, notifikasi internal, dan generator PDF.
- Pengujian penerimaan, otorisasi, validasi file, aturan bisnis, integritas data, geofence, laporan/review, dan ekspor.
- Konfirmasi aktual status migration dan koneksi/schema database melalui runtime PHP yang kompatibel.

## 4. Perbandingan Kondisi Proyek dengan PRD dan DDS

| Area | Target PRD/DDS | Kondisi yang ditemukan |
|---|---|---|
| Platform | Laravel 13.42.0, target PHP 8.5.12, web responsif | Laravel 13.42.0 dan PHP Herd 8.5.12 terverifikasi melalui Artisan. Shell Codex awal memilih PHP XAMPP 8.2.12; gunakan Herd pada perintah CLI. UI responsif produk belum dibuat. |
| Frontend | Blade, Bootstrap 5, JavaScript | Bootstrap 5.3.9 terpasang dan dimuat melalui Vite; halaman welcome memakai kelas Bootstrap. Halaman fitur produk belum dibuat. |
| Database | MySQL/MariaDB dan 11 tabel bisnis usulan DDS | Konfigurasi `.env` memilih MySQL `absensi_dinkes`; hanya tiga migration infrastruktur Laravel tersedia. Skema bisnis belum dimigrasikan. |
| Aktor dan autentikasi | Calon, admin, mahasiswa, pembimbing; calon tidak login pada matriks, login untuk tiga aktor internal | Konfigurasi guard/provider dasar saja. Belum ada autentikasi fitur atau role; cara calon mengecek status tetap pending. |
| Pendaftaran | Portal publik, PDF, verifikasi, terima/tolak, aktivasi akun | Belum ada route, controller, model, tabel bisnis, atau halaman pendaftaran. Field, dokumen, status, dan kredensial juga masih menunggu keputusan. |
| Absensi | Check-In/Out, geofence 50 m, waktu WITA | Belum ada implementasi. Radius/aturan dasar tercatat, tetapi pengecualian GPS, ambang akurasi, sesi, dan kebijakan terkait lainnya tetap pending. |
| Laporan/review | Laporan harian, foto JPG/PNG maks. 2 MB, review dan revisi | Belum ada implementasi; jumlah laporan, status final, dan versioning belum disetujui. |
| Rekap/notifikasi | Ekspor PDF; notifikasi internal tanpa email/WhatsApp otomatis | Belum ada route, package/fitur, atau implementasi. Penerima notifikasi dan implementasi Laravel Database Notifications vs tabel khusus masih perlu diputuskan. |
| Waktu | Antarmuka WITA; strategi penyimpanan perlu selaras | Konfigurasi aplikasi memakai `Asia/Makassar`; penyimpanan UTC vs WITA masih asumsi/pending. |
| Pengujian | Pengujian alur empat aktor dan kriteria penerimaan PRD | Hanya dua test scaffold; belum ada cakupan perilaku produk dan hasil suite belum diketahui. |

## 5. Potensi Konflik atau Duplikasi

1. **Pilihan PHP berbeda antar-shell.** Shell Codex awal memilih XAMPP 8.2.12 dan gagal memenuhi platform dependency, sementara Herd 8.5.12 berhasil menjalankan Artisan. `composer.json` mengizinkan `^8.3`, sedangkan vendor meminta minimal 8.4.1. Pastikan perintah berikutnya memakai Herd eksplisit atau PATH Herd.
2. **Bootstrap vs Tailwind (diselesaikan pada tahap penyelarasan).** Audit awal menemukan scaffold Tailwind 4 yang tidak sesuai PRD. Tahap ini mengganti styling ke Bootstrap 5.3.9 dan menghapus dependency/plugin Tailwind; halaman berikutnya perlu mengikuti Bootstrap.
3. **Sumber database berbeda untuk aplikasi dan tes.** `.env` memilih MySQL, sedangkan PHPUnit menggunakan SQLite in-memory. Pemisahan ini lazim, tetapi perlu memastikan migrasi/schema yang sama kompatibel dengan kedua driver sebelum mengandalkan test.
4. **Status migration hanya mengonfirmasi migration bawaan.** Pemeriksaan Herd memastikan tiga migration bawaan berstatus Ran, tetapi tidak membuktikan skema tabel selain riwayat tersebut sinkron dengan seluruh desain atau bahwa migration bisnis tersedia.
5. **Notifikasi berpotensi dibuat dua kali.** DDS menyebut tabel `notifications` mengikuti Laravel Database Notifications, tetapi Decision Register masih membuka pilihan Laravel Database Notifications atau tabel khusus. Pilih satu strategi sebelum membuat tabel agar tidak menggandakan penyimpanan notifikasi.
6. **Database file lokal vs MySQL.** `database/database.sqlite` ada, sementara `.env` memilih MySQL. Pastikan developer tidak keliru menganggap file SQLite sebagai database aktif.
7. **Seeder memuat akun contoh.** `DatabaseSeeder` membuat `test@example.com` melalui factory dengan password contoh `password`. Pastikan seeder ini hanya digunakan pada lingkungan pengembangan/pengujian dan tidak menjadi data akun produksi.
8. **Sampel test belum menjadi baseline perilaku.** Feature test root dan unit test tautologi tidak memvalidasi alur produk, sehingga kelulusan keduanya kelak tidak cukup untuk menyatakan fitur bisnis aman.

## 6. Urutan Implementasi yang Direkomendasikan

Urutan ini mengikuti tahapan PRD dan tidak mengubah keputusan bisnis yang masih pending menjadi final.

1. **Pertahankan fondasi runtime dan verifikasi awal.** Jalankan Artisan/PHPUnit dengan Herd PHP 8.5.12 secara eksplisit atau atur PATH shell agar memilih Herd; shell Codex awal memilih XAMPP 8.2.12. Tiga migration bawaan telah terverifikasi Ran melalui Herd. Pastikan environment tes terpisah dari database aplikasi.
2. **Sinkronkan spesifikasi dan tutup keputusan yang menjadi prasyarat skema.** Bahas register keputusan: akses calon/status, field dan dokumen, status/transisi, kardinalitas periode/pembimbing, sesi/geofence, laporan/review, versioning, notifikasi, retensi, dan lokasi kantor. Bootstrap 5 telah ditetapkan oleh PRD dan dipasang; selaraskan strategi timestamp.
3. **Finalisasi DDS setelah persetujuan.** Cocokkan skema dan relasi dengan keputusan yang disetujui; tandai asumsi yang masih aman untuk tahap berikutnya. Jangan membangun constraint untuk pilihan bisnis yang belum disahkan.
4. **Rancang lapisan data yang disetujui.** Setelah spesifikasi disahkan, buat migration baru untuk tabel bisnis, kemudian model, relasi, factory, dan seeder yang aman untuk environment. Pertahankan migration bawaan yang sudah ada.
5. **Bangun autentikasi dan batas akses.** Implementasikan login/logout, role dan otorisasi server-side, dashboard per aktor, serta alur aktivasi akun sesuai keputusan pembimbing.
6. **Bangun pendaftaran dan verifikasi.** Implementasikan formulir publik, validasi/penyimpanan PDF privat, panel verifikasi, transisi status, keputusan admin, dan aktivasi akun.
7. **Bangun absensi GPS.** Implementasikan waktu server WITA, geofence Check-In/Out, penanganan izin/GPS gagal, pengecualian sesuai kebijakan, dan catatan audit lokasi.
8. **Bangun laporan dan review.** Implementasikan teks/foto, batas file, status/catatan/revisi, versioning hanya bila disetujui, serta pembatasan pembimbing terhadap mahasiswa yang ditugaskan.
9. **Bangun notifikasi dan ekspor.** Gunakan satu pendekatan notifikasi yang dipilih; implementasikan PDF rekap nama/bulan dan keluaran evaluasi sesuai format instansi.
10. **Lengkapi dan jalankan pengujian penerimaan.** Tambahkan cakupan empat aktor, akses, validasi, file privat, aturan absensi, laporan/review, dan PDF; jalankan suite setelah runtime kompatibel dan hasilnya dapat dipercaya.

## 7. Risiko Teknis yang Perlu Diperhatikan

- **Pilihan runtime shell (sedang):** perintah `php` default di shell Codex awal memilih XAMPP 8.2.12 dan gagal, tetapi Herd 8.5.12 berhasil. Perintah implementasi berikutnya harus memilih runtime yang kompatibel.
- **Cakupan schema terverifikasi terbatas (sedang):** riwayat migration memastikan tiga migration bawaan Ran; schema bisnis belum ada dan status tabel aktual di luar migration tersebut tidak disimpulkan dari perintah ini.
- **Keputusan bisnis memengaruhi integritas data (tinggi):** status, kardinalitas, frekuensi harian, sesi absensi, serta assignment pembimbing menentukan kolom, unique constraint, dan relasi.
- **Data sensitif (tinggi):** dokumen identitas, foto, dan koordinat GPS memerlukan validasi server-side, penyimpanan privat, otorisasi tiap akses, serta retensi yang disetujui.
- **Geolocation bukan anti-spoofing (sedang/tinggi):** kualitas sensor dan manipulasi perangkat dapat memengaruhi hasil; perlu aturan akurasi dan prosedur pengecualian yang belum diputuskan.
- **Perbedaan driver tes/produksi (sedang):** SQLite in-memory dan MariaDB/MySQL dapat berbeda pada constraint dan tipe data; verifikasi migrasi dan perilaku penting terhadap driver target.
- **UI fitur belum tersedia (sedang):** Bootstrap telah diselaraskan, tetapi halaman dan komponen untuk alur bisnis belum dibangun.
- **Akun contoh di seeder (sedang):** kredensial contoh tidak boleh masuk ke database non-development.
- **Audit trail dan retensi (sedang):** laporan, review, file, lokasi, backup, serta pergantian pembimbing memerlukan kebijakan umur data dan akses yang belum disetujui.

## Batasan Audit

Audit awal mencoba `migrate:status` dan `route:list` melalui perintah `php` default; keduanya berhenti pada PHP XAMPP 8.2.12 sebelum bootstrap Laravel. Verifikasi lanjutan memakai executable Herd secara eksplisit dan berhasil menjalankan `artisan about` serta `migrate:status` (tiga migration bawaan `[1] Ran`). Test suite dan query yang mengubah database tidak dijalankan. Tool Laravel Boost untuk query/schema tidak tersedia pada sesi ini. Catatan ini membedakan hasil dua konteks shell dan tidak mengklaim pemeriksaan schema bisnis.

### Addendum penyelarasan frontend

Setelah temuan scaffold awal, frontend disejajarkan ke Bootstrap 5.3.9 sesuai PRD: Bootstrap diimpor melalui entry CSS/JavaScript Vite, halaman welcome Blade menggunakan kelas Bootstrap, dan dependency Tailwind beserta plugin Vite-nya dihapus. `npm.cmd run build` berhasil pada tahap penyelarasan ini. Addendum ini memperbarui temuan frontend awal pada bagian 2, 4, 5, 6, dan 7.
