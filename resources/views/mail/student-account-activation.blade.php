<!doctype html>
<html lang="id">
    <body>
        <h1>Aktivasi Akun Mahasiswa Magang</h1>
        <p>Halo {{ $studentName }},</p>
        <p>Akun mahasiswa untuk Sistem Informasi Pengelolaan Magang dan Absensi Digital telah dibuat setelah pendaftaran Anda diterima.</p>
        <p>Akun belum dapat digunakan untuk masuk. Tetapkan password melalui tautan berikut:</p>
        <p><a href="{{ $activationUrl }}">Aktifkan akun dan buat password</a></p>
        <p>Tautan ini hanya dapat digunakan satu kali dan berlaku selama {{ $expiresInMinutes }} menit.</p>
        <p>Jika Anda tidak mengajukan pendaftaran, abaikan email ini. Password tidak dikirim melalui email.</p>
        <p>Dinas Kesehatan Kota Banjarmasin</p>
    </body>
</html>
