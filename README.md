# OJS Reset Password Toolkit

Aplikasi internal Admin IT berbasis Laravel 12, Blade dan Alpine.js untuk mengelola akun OJS. Versi 5 menyesuaikan instruksi login dengan pilihan wajib ganti password.

- Login akun Site Admin OJS atau Journal Manager yang diizinkan.
- Daftar author, pencarian akun, reset password dan perubahan status.
- Verifikasi hasil di database dan audit privat di storage/app/private.

## Instalasi dari source

Gunakan PHP 8.2+, Composer, pdo_mysql dan database OJS yang sudah ada. Jalankan `composer install --no-dev` di komputer lokal, salin `.env.example` menjadi `.env`, lalu isi konfigurasi OJS. Untuk produksi gunakan APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true dan APP_URL sesuai subdomain HTTPS. Jangan jalankan migrasi Laravel pada database OJS.

Untuk hosting tanpa terminal, unggah proyek hasil instalasi lokal beserta vendor melalui File Manager. Arsip source GitHub tidak menyertakan vendor. Ikuti [panduan cPanel](PANDUAN-HOSTING.md) untuk pengaturan folder, hak akses dan login. OJS_LOGIN_URL opsional. Jika kosong, template pesan menggunakan petunjuk login tanpa tautan.

Batasi akses ke tim IT. Login toolkit tidak menjalankan plugin MFA OJS. Jangan publikasikan .env, storage privat, backup atau arsip deployment.

## Pengujian

Jalankan `composer install` lalu `php artisan test` dengan pdo_sqlite di lingkungan pengembangan.
