# Spesifikasi Alur Absensi dan Periode Magang

**Proyek:** Sistem Informasi Pengelolaan Magang dan Absensi Digital Dinas Kesehatan Kota Banjarmasin  
**Tanggal pembaruan:** 25 November 2026  
**Sumber terkait:** `PRD.md`, `DATABASE_DESIGN_SPECIFICATION.md`, `BUSINESS_RULES_DECISION_REGISTER.md`

Dokumen ini memisahkan alur absensi kantor dan tugas luar karena aturan lokasi, bukti, dan kewenangan verifikasinya berbeda. Bagian J mencatat implementasi absensi kantor berbasis GPS; ketentuan tugas luar serta koreksi/pengecualian tetap merupakan kebutuhan tahap lanjutan.

## Status ketentuan

- **CONFIRMED BY SUPERVISOR** — diputuskan pembimbing.
- **CONFIRMED BY USER** — ditetapkan dalam keputusan pengguna terbaru.
- **TEMPORARY TECHNICAL RECOMMENDATION** — pilihan teknis, bukan keputusan bisnis.
- **BUSINESS DECISION PENDING** — belum diputuskan; jangan diasumsikan.
- **IMPLEMENTATION REQUIREMENT** — perlu dirancang/diimplementasikan berdasarkan kebutuhan yang telah dikonfirmasi.

## A. Absensi kantor

| Ketentuan | Status |
|---|---|
| Mahasiswa melakukan Check-In dan Check-Out menggunakan GPS terhadap titik kantor Dinas Kesehatan. | **CONFIRMED BY SUPERVISOR** |
| Radius geofence tetap 50 meter. Radius tidak boleh diubah tanpa persetujuan pembimbing. | **CONFIRMED BY SUPERVISOR** |
| Waktu absensi kantor memakai waktu server dengan acuan WITA, bukan jam perangkat. | **CONFIRMED BY SUPERVISOR** sebagaimana kebutuhan waktu yang sudah dicatat pada PRD. |
| Satu mahasiswa hanya boleh memiliki satu sesi absensi kantor pada setiap hari kerja; satu sesi berisi satu Check-In dan satu Check-Out yang sah. | **CONFIRMED BY USER** |
| Harus ada konfirmasi sebelum Check-Out dicatat. Waktu pencatatan ditentukan server. | **CONFIRMED BY USER** |
| Mahasiswa tidak dapat mengubah atau menghapus catatan Check-In/Check-Out sendiri. | **CONFIRMED BY USER** |
| Untuk absensi kantor, akurasi GPS maksimal 30 meter pada Check-In dan Check-Out; koordinat kantor -3.336911, 114.631849 dan radius maksimal 50 meter. Izin lokasi ditolak, GPS tidak tersedia, waktu pengambilan habis, akurasi melampaui batas, atau lokasi di luar radius tidak membuat absensi valid. | **IMPLEMENTED** sesuai kebutuhan pengguna |

## B. Peninjauan dan koreksi absensi kantor

| Kondisi | Alur yang dikonfirmasi | Status |
|---|---|---|
| Check-Out tertekan keliru saat mahasiswa masih bekerja | Mahasiswa memberitahu pembimbing utama melalui komunikasi yang berlaku. Pembimbing memeriksa catatan, dapat membatalkan Check-Out yang keliru dan membuka kembali sesi. Mahasiswa melakukan Check-Out lagi ketika benar-benar selesai. | **CONFIRMED BY USER** |
| Mahasiswa lupa Check-Out | Pembimbing utama meninjau catatan dan dapat memperbaikinya berdasarkan informasi yang dapat dipertanggungjawabkan. Jangan mengisi waktu aktual otomatis tanpa dasar yang dapat diperiksa. | **CONFIRMED BY USER** |
| Waktu Check-Out salah | Pembimbing utama dapat mengoreksi setelah pemeriksaan. Simpan waktu asli dan waktu hasil koreksi. | **CONFIRMED BY USER** |

Setiap koreksi menyimpan referensi attendance record, nilai sebelum/sesudah, jenis tindakan (koreksi waktu, pembatalan Check-Out, atau pembukaan kembali sesi), alasan, identitas pembimbing, dan waktu koreksi dari server. Catatan asli tidak dihapus atau ditimpa tanpa jejak. Mahasiswa dapat menyampaikan informasi atau permintaan, tetapi tidak melakukan mutasi record. Ini adalah tinjauan/koreksi langsung oleh pembimbing utama, bukan alur formulir pembatalan yang diajukan mahasiswa.

## C. Pengecualian GPS bermasalah

Jika GPS tidak memenuhi validasi, sistem tidak langsung mencatat kehadiran sebagai berhasil. Mahasiswa dapat meminta pengecualian atau koreksi dengan alasan dan bukti jika diperlukan. Admin melalui fungsi Pembimbing Utama memeriksa dan memutuskan; kehadiran baru sah setelah disetujui.

Pengecualian GPS adalah alur terpisah dari kesalahan Check-Out biasa. Catatan pengecualian perlu mempertahankan hasil validasi GPS asli dan keputusan Pembimbing Utama (akun role `admin`); kriteria bukti dan kasus teknis masih menunggu keputusan.

## D. Absensi tugas luar

Digunakan ketika mahasiswa mengikuti kegiatan resmi Dinas Kesehatan di luar radius kantor.

| Langkah/aturan | Status |
|---|---|
| Tidak perlu menyiapkan titik GPS sementara sebelum kegiatan. | **CONFIRMED BY SUPERVISOR** |
| Check-In dan Check-Out adalah tindakan terpisah. Mahasiswa Check-In ketika kegiatan dimulai dan Check-Out ketika kegiatan selesai. | **CONFIRMED BY SUPERVISOR** |
| Bukti minimal satu foto harus menunjukkan mahasiswa berada di lokasi kegiatan ketika kegiatan berlangsung. Surat undangan tidak diwajibkan. | **CONFIRMED BY SUPERVISOR** |
| Foto boleh diunggah setelah Check-Out. Pengajuan boleh disiapkan sebelum atau selama kegiatan, tetapi final submission wajib memiliki Check-In, Check-Out, dan minimal satu foto. | **CONFIRMED BY SUPERVISOR** |
| Pembimbing utama satu-satunya pihak yang berwenang memverifikasi; fungsi ini dilakukan oleh akun role `admin` yang sama. Verifikasi tidak wajib seketika saat kegiatan berlangsung. | **CONFIRMED BY SUPERVISOR + CONFIRMED BY USER** |
| Pengawas bidang bukan verifier sistem. Verifikasi Pembimbing Utama dilakukan oleh akun Admin yang sama, bukan akun supervisor terpisah. | **CONFIRMED BY SUPERVISOR + CONFIRMED BY USER** |
| Apakah perangkat tetap mengirim koordinat GPS di lokasi luar; format foto; limit operasional; timestamp draft/final submission; status dan penanganan pengajuan menunggu; hak meminta klarifikasi. | **BUSINESS DECISION PENDING** |

**Alur konseptual yang dikonfirmasi:** kegiatan resmi luar kantor → Check-In saat mulai → kegiatan berlangsung dan pengambilan bukti foto → Check-Out saat selesai → unggah foto bila belum dilampirkan → final submission setelah seluruh bukti tersedia → verifikasi oleh pembimbing utama. “Persiapan pengajuan” bukan status bisnis tersendiri yang sudah ditetapkan.

## E. Pembimbing dan pengawas bidang

| Peran | Ketentuan | Status |
|---|---|---|
| Admin Dinas Kesehatan / Pembimbing Utama | Satu orang memakai satu akun role `admin` untuk fungsi administrasi dan Pembimbing Utama; akun Admin yang ditugaskan pada periode menjadi verifier tugas luar dan pemeriksa laporan. Tidak ada akun role supervisor terpisah yang diperlukan. | **CONFIRMED BY USER** |
| Pengawas bidang | Nama dicatat sebagai informasi opsional jika ada pegawai yang ditunjuk. Tidak semua bidang harus memiliki pengawas. Akun aplikasi tidak diwajibkan dan pengawas tidak memverifikasi pengajuan. | **CONFIRMED BY SUPERVISOR** |
| Perubahan pembimbing | Prosedur pergantian/serah-terima bila terjadi belum diberikan. | **BUSINESS DECISION PENDING** |

**Cakupan penugasan:** relasi periode nantinya menunjuk ke `users.id` milik akun role `admin` yang ditugaskan sebagai Pembimbing Utama. Jangan menganggap setiap akun Admin otomatis berwenang atas seluruh mahasiswa.

**Kondisi kode yang diperiksa:** `config/roles.php` masih mendefinisikan role `supervisor`; middleware `RequireRole` memeriksa role berdasarkan konfigurasi; `routes/web.php` membuat `/dashboard/supervisor` yang hanya merender placeholder generik ber-middleware `role:supervisor`. Tidak ada view/dashboard supervisor khusus; route Admin memakai `role:admin`. Role/route tersebut berstatus **LEGACY DESIGN TO REVIEW** dan tidak dihapus pada tahap ini.

## J. Implementasi absensi kantor berbasis GPS

- Dashboard mahasiswa menampilkan identitas, seluruh periode magang miliknya, unit, rentang tanggal, status yang dihitung menurut `Asia/Makassar`, Pembimbing Utama, Check-In/Check-Out hari ini, dan riwayat absensi.
- Check-In dan Check-Out menggunakan Browser Geolocation dengan `enableHighAccuracy`, pengambilan lokasi baru untuk setiap tindakan, dan tombol untuk mencoba lagi jika gagal. Check-Out meminta konfirmasi sebelum pengiriman.
- Server memvalidasi rentang koordinat dan akurasi lebih dari 0 hingga maksimal 30 meter, lalu menghitung jarak Haversine ke koordinat kantor dari konfigurasi. Jarak di atas 50 meter ditolak. Waktu, tanggal, status, jarak, validasi, dan snapshot koordinat/radius kantor ditentukan server.
- Check-In menyimpan status `checked_in`; Check-Out setelah Check-In yang sah mengubahnya menjadi `completed`. Kegagalan validasi tidak menyimpan absensi.
- Akses mutasi dibatasi pada akun student aktif dan periode aktif milik mahasiswa. Transaksi mengunci baris akun mahasiswa agar pengiriman bersamaan tidak membuat sesi ganda per tanggal lokal, termasuk lintas periode. Tidak ada endpoint edit atau delete mahasiswa dan tidak ada migration baru.
- Browser membatasi Geolocation API pada secure context. `localhost` dapat dipakai untuk pengembangan lokal; deployment harus menggunakan HTTPS.

## K. Pekerjaan lanjutan di luar cakupan implementasi ini

1. Tetapkan definisi hari kerja, perlakuan akhir pekan/hari libur, jam kerja, keterlambatan, izin/sakit, dan jumlah sesi per jenis sebelum menerapkannya.
2. Rancang absensi tugas luar sebagai alur terpisah, termasuk bukti foto dan verifikasi Pembimbing Utama.
3. Rancang koreksi oleh Admin/Pembimbing dengan alasan dan audit perubahan yang append-only. Mahasiswa tetap tidak mengubah atau menghapus absensi.
4. Tetapkan kriteria dan bukti pengecualian GPS sebelum menambahkan workflow pengecualian. Ambang teknis kantor 30 meter dan radius 50 meter sudah diterapkan pada alur dasar.

## F. Periode magang

Admin menginput periode secara manual setelah informasi dikonfirmasi. Data kebutuhan: tanggal mulai, tanggal selesai, unit/bidang, satu pembimbing utama, dan nama pengawas bidang opsional. Sistem tidak diasumsikan membaca tanggal dari Surat Rekomendasi. Satu akun mahasiswa boleh mempunyai beberapa riwayat internship.

**CONFIRMED BY USER — status periode:** `upcoming` (Belum Dimulai) sebelum tanggal mulai, `active` (Sedang Berlangsung) mulai tanggal mulai hingga tanggal selesai inklusif, dan `completed` (Selesai) setelah tanggal selesai; kalkulasi memakai `Asia/Makassar`. Status periode berbeda dari status pendaftaran. **BUSINESS DECISION PENDING:** apakah lebih dari satu internship boleh aktif pada waktu yang sama. Relasi satu pengajuan pendaftaran ke satu atau beberapa periode juga perlu dibedakan dan ditetapkan.

## G. Kondisi implementasi dan kebutuhan schema

| Area | Kondisi aktual | Kebutuhan berikutnya |
|---|---|---|
| `attendance_records` | Migration menyimpan `internship_id`, tanggal, waktu Check-In/Out nullable, koordinat/akurasi/jarak/validasi lokasi dan snapshot titik/radius kantor per event, `status` string, timestamps, serta indeks non-unik `(internship_id, attendance_date)`. Tidak ada tipe sesi, batas satu sesi per mahasiswa/hari, riwayat koreksi, nilai asli/baru, alasan, aktor/waktu koreksi, pengecualian GPS, lampiran, atau verifier terstruktur. | Rancang tipe sesi dan batas satu sesi kantor per mahasiswa/hari kerja; pertahankan workflow tugas luar terpisah. Tambahkan dukungan audit perubahan append-only dan permintaan/keputusan pengecualian, bukti foto privat serta verifikasi. Jangan menetapkan status sebelum disepakati. |
| `AttendanceRecord` | Hanya mempunyai relasi `internship()` ke satu periode; tidak ada relasi correction, exception, atau verifier. Cast tanggal/waktu dan validasi lokasi tidak menyediakan riwayat koreksi. | Rancang relasi setelah desain tabel audit dan workflow disetujui. |
| `internships` | Migration dasar tetap utuh. Migration additive `2026_11_19_154343_add_placement_details_to_internships_table` menambah `primary_supervisor_id` (FK ke `users.id`, RESTRICT), `unit_name`, dan `field_supervisor_name`; ketiganya nullable untuk kompatibilitas, tanpa mengubah `status`. Model memiliki relasi mahasiswa dan Pembimbing Utama. Database diperiksa setelah migration: 0 record saat pemeriksaan, tidak ada nilai status lama. | Form, daftar, detail, dan POST Admin aktif. Pembuatan memeriksa pendaftaran accepted terkait akun student aktif, memilih Admin aktif sebagai Pembimbing Utama, memvalidasi tanggal, dan menyimpan dalam transaksi. Status diturunkan otomatis dari tanggal; kode snapshot diperbarui saat create/save tanggal dan tampilan status saat ini dihitung setiap request sehingga pergantian hari tidak membutuhkan scheduler. Tidak ada migration baru atau pembuatan akun/absensi sebagai efek samping. |
| `User` ↔ `Internship` | `User::internshipsAsStudent()` dan `User::internshipsAsPrimarySupervisor()` adalah `HasMany`; `Internship::student()` dan `Internship::primarySupervisor()` adalah `BelongsTo`. Tidak ada constraint schema yang membatasi role atau status aktif pada relasi pembimbing. | Pertahankan beberapa riwayat per akun. Endpoint pembuatan wajib memeriksa bahwa mahasiswa student aktif dan Pembimbing Utama admin aktif. Belum ada constraint periode aktif bersamaan atau pembatasan koreksi absensi berbasis assignment. |
| Bukti foto laporan | `report_attachments` terkait ke versi laporan, bukan ke absensi. | Jangan memperlakukan lampiran laporan sebagai bukti tugas luar tanpa desain/keputusan yang sesuai. |

Kebutuhan schema attendance yang belum tersedia tetap berstatus **IMPLEMENTATION REQUIREMENT**: tabel audit koreksi append-only yang merujuk `attendance_records`, nilai sebelum/sesudah, jenis tindakan, alasan, actor Admin Pembimbing, waktu server, serta penyimpanan permintaan/keputusan pengecualian GPS secara terpisah. Pembatasan satu sesi kantor harus scoped pada mahasiswa, hari kerja, dan tipe kantor. Definisi hari kerja serta kemungkinan internship aktif bersamaan perlu diperiksa sebelum memilih constraint; indeks unik generik dapat mengganggu tugas luar atau tidak mencegah sesi ganda lintas internship. Status periode berbasis tanggal telah ditetapkan dan pembuatan periode Admin tersedia tanpa perubahan schema/migration.

## H. Hal yang masih pending

1. Kriteria dan bukti yang cukup untuk pengecualian GPS. Alur dasar pengecualian dan kewenangan pembimbing sudah dikonfirmasi. Apakah GPS perangkat dicatat pada kegiatan tugas luar juga masih pending.
2. Format foto tugas luar, jumlah foto di luar minimum satu, limit operasional ukuran/total, serta retensi. Jangan menyamakan format atau batas foto laporan harian dengan bukti tugas luar.
3. Timestamp draft/persiapan yang dibuat sebelum kegiatan, Check-In, Check-Out, dan final submission; cara memasukkannya ke rekap.
4. Status, antrean, dan penanganan pengajuan yang belum diverifikasi; belum ada SLA yang ditetapkan.
5. Apakah pembimbing boleh meminta klarifikasi jika bukti tidak memadai dan bentuk catatannya. Alur revisi dokumen yang kompleks bukan proses utama yang dikonfirmasi.
6. Definisi hari kerja (termasuk akhir pekan/libur), jam kerja, jumlah sesi per jenis, keterlambatan, izin, sakit, dan koreksi lain di luar Check-Out/GPS yang sudah ditetapkan.
7. Internship aktif bersamaan untuk satu mahasiswa dan cardinality satu pengajuan ke periode.
8. Prosedur pergantian pembimbing utama.
9. Sumber informasi yang dapat dipertanggungjawabkan untuk memperbaiki Check-Out yang lupa/salah dan komunikasi yang digunakan mahasiswa untuk memberitahu pembimbing.

## I. Rekomendasi urutan implementasi

1. Pertahankan radius kantor 50 meter; tetapkan kebijakan teknis GPS gagal/akurasi tanpa mengubah radius bisnis.
2. Finalisasi keputusan pending tentang foto, timestamp draft/final, antrean verifikasi, klarifikasi, aturan absensi, dan internship aktif bersamaan.
3. Rancang migration additive untuk periode, tipe absensi, audit koreksi append-only, pengecualian GPS, bukti/jenis/verifikasi tugas luar; tinjau relasi dan retensi dokumen privat.
4. Implementasikan input periode manual Admin dan penugasan satu pembimbing utama.
5. Implementasikan alur tugas luar dengan Check-In/Check-Out terpisah, unggah bukti setelah Check-Out, syarat final submission, dan akses verifier pembimbing utama saja.
6. Implementasikan alur absensi kantor dan tugas luar dengan kebijakan waktu server/WITA, akses foto privat, serta audit yang sesuai.
7. Uji satu sesi kantor per hari kerja, konfirmasi sebelum Check-Out, larangan mutasi mahasiswa, koreksi dan jejak nilai lama/baru, GPS gagal validasi dan approval; uji pula akses mahasiswa/pembimbing/Admin, alur tugas luar, verifikasi tertunda dan klarifikasi setelah kebijakannya ditetapkan.
