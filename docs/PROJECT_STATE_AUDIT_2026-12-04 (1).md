# Audit Kondisi Proyek Saat Ini

**Proyek:** Sistem Informasi Pengelolaan Magang dan Absensi Digital Dinas Kesehatan Kota Banjarmasin  
**Tanggal audit:** 4 Desember 2026  
**Sumber utama:** ZIP `absensi-digital-dinkes.zip` yang diunggah pengguna  
**Jenis pemeriksaan:** inspeksi source code, migration, route, model, controller, Blade view, request validation, dan test; belum merupakan pengujian end-to-end aplikasi yang berjalan.

## 1. Ringkasan

Source code dalam ZIP jauh lebih baru daripada enam dokumen Markdown yang masih berada di folder `docs`. Beberapa fitur yang belum tercatat dalam PRD/audit lama sudah memiliki implementasi awal, yaitu:

- Akun dan dashboard Pengawas Bidang (`role=supervisor`), termasuk aktivasi akun, penugasan ke periode magang, tampilan mahasiswa, pemeriksaan laporan, dan penilaian akhir.
- Absensi tugas luar dengan Check-In, Check-Out, unggah foto, final submission, dan verifikasi Admin/Pembimbing Utama.
- Sanggah absensi mahasiswa dengan lampiran foto serta pemeriksaan oleh Admin/Pembimbing Utama.
- Pengelolaan komponen/bobot penilaian, snapshot bobot pada saat evaluasi dimulai, perhitungan nilai akhir, tampilan nilai pada detail periode Admin dan dashboard Mahasiswa.
- Koreksi Check-Out kantor beserta audit sebelum/sesudah.

**Kesimpulan:** proyek sudah melewati tahap scaffold. Namun, ada beberapa ketidaksesuaian antara dokumentasi, beberapa alur yang tumpang tindih, dan fitur baru yang belum memiliki pengujian khusus. Jangan langsung mengubah database atau menyatakan fitur selesai sebelum temuan dan keputusan pending di bawah ditangani.

## 2. Kondisi teknis yang terlihat dari source code

| Area | Kondisi yang ditemukan |
|---|---|
| Framework | `composer.json` mensyaratkan Laravel `^13.0`, PHP `^8.3`; dokumentasi proyek menyebut Laravel 13.42.0 dan PHP Herd 8.5.12. |
| Frontend | Blade, Bootstrap, JavaScript dan Vite. |
| Zona waktu | `config/app.php` menggunakan `Asia/Makassar` (WITA). |
| Role | `admin`, `student`, `supervisor` pada `config/roles.php`. |
| Geofence kantor | `config/attendance.php`: titik `-3.336911, 114.631849`, radius **200 meter**, akurasi maksimal **30 meter**. |
| Migration | 25 file migration terlihat, termasuk migration domain, audit koreksi, pengajuan tugas luar, sanggah, dan tiga tabel evaluasi. Verifikasi lokal pengguna pada 4 Desember 2026 menunjukkan seluruh 25 migration berstatus `Ran` pada koneksi database aktif. |
| Test | 20 file feature test dan 2 file unit test; ditemukan 134 metode `test_*`. Tidak ada test khusus yang mereferensikan AttendanceAppeal, OffsiteAttendance, atau InternshipEvaluation. Saat suite dijalankan pengguna pada 4 Desember 2026, 127 test lulus dan 7 gagal; rincian kegagalan dicatat pada bagian 7. |

### Fitur yang memiliki implementasi source

1. **Pendaftaran dan aktivasi mahasiswa:** portal pendaftaran, unggah berkas, verifikasi Admin, provisioning akun mahasiswa nonaktif, dan aktivasi melalui token.
2. **Manajemen periode:** Admin membuat/memperbarui periode, mengaitkan mahasiswa, Pembimbing Utama, serta akun Pengawas Bidang; status periode dihitung dari tanggal.
3. **Absensi kantor:** validasi geolokasi, akurasi, jarak, waktu server, Check-In/Check-Out, pembatasan satu sesi per tanggal pada logika aplikasi, dan koreksi Check-Out oleh Admin dengan audit.
4. **Laporan harian:** pembuatan laporan berversi, unggah lampiran privat, pemeriksaan dan permintaan revisi oleh Pengawas Bidang.
5. **Absensi tugas luar:** aktivitas dibuat bersama Check-In, foto dapat diunggah sebelum final submission, Check-Out terpisah, dan verifikasi akhir dibatasi ke Admin/Pembimbing Utama.
6. **Sanggah absensi:** Mahasiswa mengirim tanggal, alasan, minimal satu foto; Admin/Pembimbing Utama dapat menyetujui/menolak.
7. **Penilaian akhir:** Admin mengelola komponen; Pengawas Bidang menilai periode yang selesai; bobot komponen dan nama disalin sebagai snapshot; sistem menghitung `final_score`; Admin dan Mahasiswa memiliki tampilan hasil.

## 3. Temuan penting yang perlu diselesaikan

### P1 — Sanggah yang disetujui belum mengubah status kehadiran

`AttendanceAppealReviewController::decide()` hanya mengubah status pengajuan sanggah, `reviewer_id`, catatan, dan waktu pemeriksaan. Kode secara eksplisit tidak mengubah catatan GPS/waktu absensi asli. Belum ditemukan proses yang membuat/memperbarui catatan kehadiran resmi saat sanggah disetujui.

Di sisi lain, record absensi kantor yang dibuat oleh `StudentAttendanceController` hanya memakai status `checked_in` atau `completed`; belum ditemukan proses pembentukan record `absent`. Karena itu perlu diputuskan apa arti persetujuan sanggah pada rekap resmi: apakah menambahkan status kehadiran hasil koreksi yang terpisah, membuat record kehadiran dengan audit, atau hanya menyetujui pengajuan tanpa mengubah rekap. Jangan mengubah data GPS asli; koreksi resmi sebaiknya tetap dapat diaudit.

### P1 — Dua alur pengajuan koreksi/absensi berjalan berdampingan

Ada dua sistem yang tampak beririsan:

- `attendance_requests`: jenis `correction`, `permission`, dan `sick`; ditinjau oleh Pengawas Bidang (`SupervisorAttendanceRequestController`). Persetujuannya hanya mengubah status permintaan, tidak menerapkan waktu koreksi ke `attendance_records`.
- `attendance_appeals`: sanggah ketika mahasiswa hadir tetapi sistem mencatat tidak hadir; ditinjau oleh Admin/Pembimbing Utama (`AttendanceAppealReviewController`). Persetujuannya juga belum mengubah status kehadiran resmi.

Perlu ditegaskan apakah `correction` pada `attendance_requests` tetap dibutuhkan, apakah digabung dengan `attendance_appeals`, serta siapa yang berwenang memutuskan izin/sakit dan koreksi. Saat ini kewenangan dua alur berbeda.

### P1 — Deskripsi kegiatan tugas luar boleh kosong di form, tetapi kolom database wajib diisi

- Migration `2026_12_02_092118_create_offsite_attendances_table.php` membuat `activity_description` sebagai `text` tanpa `nullable()`.
- `StudentOffsiteAttendanceController::store()` memvalidasi deskripsi sebagai `nullable`.
- Form `resources/views/dashboard/student/offsite-attendance/create.blade.php` tidak memberi atribut `required` pada textarea.

Jika mahasiswa mengosongkan deskripsi, aplikasi dapat mencoba menyimpan `NULL` ke kolom yang tidak menerima `NULL`, sehingga insert berpotensi gagal. Putuskan apakah deskripsi wajib atau opsional. Jika opsional, gunakan migration tambahan untuk membuat kolom nullable apabila migration sudah pernah dijalankan; jangan mengubah migration lama yang sudah diterapkan.

### P2 — Tanggal tugas luar dapat berbeda dari waktu Check-In yang dicatat

`StudentOffsiteAttendanceController::store()` menerima `activity_date` apa pun selama berada di dalam periode magang, lalu langsung menyimpan `check_in_at` menggunakan waktu server saat formulir dibuat. Tidak ada validasi bahwa `activity_date` adalah hari ini. Akibatnya, mahasiswa bisa memilih tanggal kegiatan di masa depan atau masa lalu tetapi Check-In tercatat sekarang. Karena aturan bisnis menyatakan Check-In dilakukan saat kegiatan dimulai, perlu diputuskan apakah aktivitas boleh dibuat sebagai draft sebelum hari kegiatan (tanpa Check-In), atau `activity_date` harus sama dengan tanggal Check-In.

### P2 — Pemeriksaan duplikasi `attendance_requests` berada di luar transaksi

`StudentAttendanceRequestController` memeriksa pengajuan tumpang tindih sebelum membuka transaksi penyimpanan, dan tabel `attendance_requests` tidak memiliki unique constraint yang menutup kemungkinan duplikasi tersebut. Dua request serentak dapat sama-sama lolos pemeriksaan sebelum keduanya tersimpan. Perlu memindahkan pemeriksaan ke dalam transaksi dengan penguncian periode atau menambah strategi constraint yang sesuai setelah aturan duplikasi disepakati.

### P2 — Pengujian fitur terbaru belum tersedia

Tidak ditemukan test yang secara langsung menguji:

- pengajuan, lampiran, keputusan, dan efek sanggah absensi;
- alur lengkap absensi tugas luar dari Check-In sampai verifikasi Admin;
- pembuatan draf, snapshot bobot, validasi nilai, pengiriman evaluasi, perhitungan, dan tampilan nilai akhir;
- pemeriksaan/keputusan laporan harian oleh Pengawas Bidang;
- pengajuan izin/sakit/koreksi melalui `attendance_requests`.

Test yang ada mencakup beberapa fondasi seperti akun Pengawas, penugasan periode, pendaftaran, GPS kantor, dan koreksi Check-Out. Fitur baru tetap perlu test feature end-to-end dan uji akses antar-role.

### P2 — Aturan lampiran laporan harian berbeda dari PRD lama

`StoreStudentDailyReportRequest` sekarang mengizinkan PDF, DOC, DOCX, XLS, XLSX, JPG, JPEG, PNG hingga 5 MB per file. PRD lama menyebut foto JPG/PNG dengan maksimal 2 MB. Tentukan apakah ada keputusan baru yang memperluas format/ukuran; jika tidak, selaraskan validasi, form, dan PRD.

### P2 — Fitur PDF rekap dan notifikasi internal belum ditemukan

Tidak ditemukan route/controller/library untuk ekspor rekap absensi PDF. Tidak ditemukan implementasi pengiriman notifikasi internal atau migration tabel notifikasi. `User` memakai trait `Notifiable`, tetapi trait tersebut sendiri tidak membuktikan notifikasi sudah diterapkan.

Jika fitur tersebut tetap termasuk ruang lingkup PRD, keduanya masih menjadi pekerjaan yang belum diimplementasikan.

### P2 — GPS exception belum memiliki alur yang jelas

Alur `attendance_requests` menyediakan `correction`, `permission`, dan `sick`; belum ditemukan jenis/alur khusus untuk pengecualian ketika validasi GPS gagal. Kebutuhan ini harus dipisahkan dari koreksi Check-Out dan sanggah “tidak hadir” agar keputusan tidak tercampur.

### P3 — Struktur route pengaturan komponen penilaian

Route Admin untuk `/dashboard/admin/evaluation-components` saat ini dideklarasikan di dalam cabang loop role `supervisor` pada `routes/web.php`. Saat ini route tersedia karena role `supervisor` ada, tetapi secara struktur route Admin bergantung pada keberadaan role Pengawas Bidang. Sebaiknya kelompokkan bersama route Admin agar tidak bergantung pada role lain.

## 4. Konflik antara dokumen lama dan source code

| Topik | Dokumen lama | Source code terbaru |
|---|---|---|
| Akun Pengawas Bidang | Tidak memiliki akun | Role `supervisor`, akun, aktivasi, dashboard, dan assignment sudah ada. |
| Penilaian akhir | Belum menjadi implementasi | Tiga migration dan alur evaluasi sudah ada. |
| Sanggah absensi | Belum tercatat | Migration, controller, route, dan view sudah ada. |
| Radius geofence | 50 meter | Config saat ini 200 meter; akurasi maksimal tetap 30 meter. |
| Tugas luar | Masih dinyatakan tahap lanjutan di spesifikasi lama | Alur mahasiswa dan verifikasi Admin telah memiliki source code. |
| Audit implementasi | Audit bertanggal 16 November menyebut scaffold | Audit itu tidak lagi menggambarkan source code saat ini. |

Enam file Markdown di `docs` harus diperlakukan sebagai dokumen historis sampai diperbarui. Khusus radius 200 meter, catat sebagai konfigurasi/keputusan terbaru pengguna dan tandai apakah sudah mendapat persetujuan pembimbing; jangan mengklaim pembimbing menyetujui tanpa bukti.

## 5. Pemeriksaan yang berhasil dan batasan audit

- Seluruh **181 file PHP** pada source yang diekstrak lulus `php -l` tanpa syntax error.
- Source dan migration diperiksa tanpa menjalankan aplikasi atau mengubah database.
- Test suite **belum dijalankan**. Runtime pemeriksaan yang tersedia adalah PHP 8.4.24 dan tidak memiliki PDO database driver (`PDO::getAvailableDrivers()` kosong), sehingga pengujian Laravel/SQLite tidak dapat dijalankan di lingkungan audit ini.
- Status migration database MySQL/MariaDB pengguna belum diverifikasi.
- Folder `storage`, file database SQLite, file `.env`, folder backup SQL, `vendor`, dan `node_modules` tidak diekstrak untuk pemeriksaan. Dengan demikian, data pribadi, file upload privat, kredensial, dan database pengguna tidak dibuka.

## 6. Keputusan yang perlu dibakukan sebelum pekerjaan berikutnya

1. Apa dampak keputusan **sanggah disetujui** terhadap rekap absensi resmi?
2. Apakah `attendance_requests` (correction/permission/sick) tetap digunakan terpisah dari `attendance_appeals`, dan siapa yang memutuskan setiap jenis pengajuan?
3. Apakah deskripsi kegiatan tugas luar wajib atau opsional?
4. Apakah lampiran laporan harian memang harus mendukung PDF/Word/Excel dan 5 MB, atau kembali ke kebutuhan JPG/PNG 2 MB?
5. Apakah radius 200 meter sudah disetujui pembimbing, atau masih konfigurasi terbaru dari pengguna yang menunggu konfirmasi?
6. Apakah satu Pengawas Bidang wajib ditugaskan pada setiap periode magang, atau boleh kosong pada penempatan tertentu?
7. Apa definisi operasional hari tidak hadir, akhir pekan, hari libur, dan keterlambatan? Ini menentukan kapan sistem menyatakan mahasiswa tidak hadir dan bagaimana sanggah bekerja.

## 7. Hasil verifikasi lokal pengguna (4 Desember 2026)

Pengguna menjalankan perintah dari `C:\Projects\absensi-digital-dinkes`:

- `where.exe php` menempatkan Herd Lite sebagai PHP pertama (`C:\Users\lenovo\.config\herd-lite\bin\php.exe`), diikuti PHP XAMPP.
- `php -v` menunjukkan PHP 8.5.12 dari Herd.
- `php artisan migrate:status` menunjukkan seluruh **25 migration** berstatus `[Ran]`, termasuk migration sanggah absensi dan tiga migration evaluasi yang dibuat pada 4 Desember.
- `php artisan test` menghasilkan **127 passed, 7 failed (873 assertions)** dalam 14.83 detik.

### Pengelompokan tujuh kegagalan

1. **Dua kegagalan render detail periode Admin:** kedua test pada `InternshipManagementTest` menerima HTTP 500 karena `ParseError: syntax error, unexpected token "class"` pada compiled Blade untuk `resources/views/dashboard/admin/internships/show.blade.php`. Keduanya tampak berbagi satu akar masalah di proses kompilasi/render view. Periksa compiled view dan ekspresi Blade di sekitar badge status periode; `php artisan view:clear` dapat dicoba lebih dahulu untuk menyingkirkan compiled view lama, lalu jalankan ulang dua test tersebut.
2. **Tiga kegagalan ekspektasi geofence:** test masih mengharapkan radius 50 meter, sedangkan source/config yang diaudit menetapkan 200 meter. Test penolakan lokasi memakai longitude `114.6329`, yang hanya sekitar 117 meter dari titik kantor sehingga masih berada di dalam radius 200 meter. Perbarui fixture/ekspektasi test agar mengikuti radius yang berlaku, dan gunakan koordinat yang benar-benar lebih jauh dari 200 meter untuk skenario penolakan. Jangan mengubah konfigurasi aplikasi kembali ke 50 meter hanya untuk membuat test lama lulus.
3. **Dua kegagalan ekspektasi teks dashboard Mahasiswa:** test masih mencari label lama `Absensi hari ini` dan teks tombol `Ambil lokasi & Check-In`, sedangkan tampilan aktual menggunakan `Absensi Kantor` dan `Ambil Lokasi & Check-In`. Selaraskan assertion dengan label antarmuka terkini. Untuk test beberapa periode aktif, setelah assertion label diperbarui, pastikan assertion berikutnya tetap membuktikan absensi benar-benar diblokir dan pemberitahuan Admin muncul; hasil saat ini belum membuktikan bagian itu karena test berhenti pada assertion teks yang lebih awal.

### Interpretasi hasil

- Status migration terverifikasi pada koneksi yang digunakan oleh Artisan; `migrate:status` bersifat baca dan tidak menjalankan migration.
- Sebagian besar test yang ada lulus. Tujuh kegagalan tersebut tidak semuanya menunjukkan bug aplikasi: beberapa adalah test yang belum diselaraskan dengan perubahan radius dan teks UI, sedangkan dua kegagalan Blade menunjukkan masalah render yang harus diperiksa.
- Belum ada test khusus untuk seluruh alur sanggah, tugas luar, dan evaluasi akhir. Karena itu angka 127 test lulus tidak cukup untuk menyatakan seluruh fitur baru siap.
- Setelah perbaikan test/view, jalankan ulang seluruh `php artisan test` dan simpan hasil terbarunya.

## 8. Rekomendasi urutan kerja

1. Periksa dan perbaiki error kompilasi Blade pada detail periode Admin; jalankan ulang dua test terkait.
2. Selaraskan fixture dan assertion test geofence dengan radius 200 meter yang sekarang dipakai source, tanpa mengubah konfigurasi hanya demi test lama.
3. Selaraskan assertion teks dashboard dengan UI saat ini, lalu pastikan perilaku blokir beberapa periode aktif benar-benar diuji.
4. Putuskan efek sanggah serta rapikan dua alur pengajuan agar tidak tumpang tindih.
5. Perbaiki ketidaksesuaian `activity_description` dengan migration.
6. Tambahkan test khusus untuk absensi tugas luar, sanggah, dan evaluasi akhir.
7. Selaraskan seluruh dokumen PRD, DDS, register keputusan, spesifikasi absensi, dan audit implementasi dengan source code aktual.
8. Setelah keputusan dan test jelas, lanjutkan fitur yang belum ada seperti PDF rekap, notifikasi, dan GPS exception bila masih diwajibkan.

---

**Catatan integritas:** Audit ini tidak mengubah source code asli dan tidak menyatakan fitur lulus uji hanya karena route, controller, migration, atau view ditemukan.
