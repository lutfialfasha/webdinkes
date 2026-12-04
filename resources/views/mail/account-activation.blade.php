<!doctype html>
<html lang="id">
    <body>
        <h1>Aktivasi Akun {{ $accountLabel }}</h1>
        <p>Halo {{ $accountName }},</p>
        <p>Akun {{ strtolower($accountLabel) }} untuk Sistem Informasi Pengelolaan Magang dan Absensi Digital telah dibuat oleh Admin.</p>
        <p>Akun belum dapat digunakan untuk masuk. Tetapkan password melalui tautan berikut:</p>
        <p><a href="{{ $activationUrl }}">Aktifkan akun dan buat password</a></p>
        <p>Tautan ini hanya dapat digunakan satu kali dan berlaku selama {{ $expiresInMinutes }} menit.</p>
        <p>Jika Anda tidak mengharapkan akun ini, abaikan email ini. Password tidak dikirim melalui email.</p>
        <p>Dinas Kesehatan Kota Banjarmasin</p>
    </body>
</html>
