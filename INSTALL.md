# Instalasi OJS Toolkit tanpa terminal

1. Pilih PHP 8.2 atau 8.3 dengan pdo_mysql, mbstring, openssl, fileinfo dan ekstensi standar Laravel. Siapkan subdomain HTTPS khusus, idealnya dibatasi ke jaringan IT. Jangan gunakan folder instalasi OJS.
2. Extract OJS-Hosting.zip ke folder privat misalnya /home/akun/toolkit di luar public_html. Atur document root subdomain hanya ke /home/akun/toolkit/public. Aktifkan rewrite Apache dan tampilkan file tersembunyi di File Manager. Jangan mengekspos folder induk. Pastikan storage dan bootstrap/cache bisa ditulis PHP tanpa permission 777.
3. Edit .env di folder induk. Isi APP_URL dengan alamat HTTPS subdomain tanpa garis miring akhir. Isi OJS_DB_HOST, OJS_DB_PORT, OJS_DB_DATABASE, OJS_DB_USERNAME, OJS_DB_PASSWORD sesuai bagian database config.inc.php OJS. Gunakan tanda kutip tunggal untuk nilai berisi spasi, # atau $. OJS_LOGIN_URL adalah URL HTTPS halaman login jurnal, bukan subdomain toolkit. Jangan mengubah APP_DEBUG=false.
4. Jika memungkinkan gunakan user MySQL khusus dengan SELECT pada users, user_settings, user_groups, user_user_groups dan UPDATE hanya password, must_change_password, disabled pada users. Tidak perlu membuat database, menjalankan migrasi, mengimpor backup atau menginstal Composer.
5. Buka /login di subdomain. Masukkan username dan password Site Admin OJS aktif. Kunci aplikasi otomatis dibuat sekali di storage/app/private/app.key. Login toolkit terpisah dari sesi OJS. Hanya password lokal bcrypt yang ditujukan untuk instalasi ini. Akun SSO, disabled, dan akun yang wajib mengganti password harus menyelesaikan akses melalui OJS. Toolkit tidak menjalankan plugin autentikasi atau MFA OJS, jadi lindungi subdomain dengan MFA hosting/VPN jika digunakan.
6. Opsional untuk pengurus jurnal, isi kedua baris berikut sesuai instalasi. Biarkan kosong untuk Site Admin saja.

    OJS_MANAGERS=nama_pengurus
    OJS_MANAGER_GROUP_IDS=2

ID 2 merupakan grup Journal manager pada contoh backup. Periksa user_groups dan user_group_settings di phpMyAdmin sebelum memilih. Untuk beberapa nilai, pisahkan dengan koma. Pengurus harus punya keanggotaan aktif pada grup terpilih dengan role_id 16. Mereka hanya dapat mengelola akun author/reader yang semua grupnya berada di jurnal yang mereka kelola dan melihat audit sendiri. Site Admin dapat mengelola semua akun dan melihat audit tim.
7. Coba akun uji terlebih dahulu. Verifikasi identitas sebelum reset. Jangan tulis password dalam alasan. Salin pesan sekali, tutup dialog dan bersihkan clipboard. Reset tidak mencabut sesi OJS lama. Hindari akun SSO. Jangan aktifkan perekaman isi request/response.
8. Simpan cadangan privat storage/app/private termasuk audit.jsonl dan app.key. Jangan timpa .env atau storage saat memperbarui. Audit mencatat pending sebelum perubahan dan success dengan ID yang sama setelah commit. Bila pending bertahan, periksa akun sebelum mengulang. Pantau kapasitas disk. Jam audit UTC.
9. Skema ditujukan untuk backup yang diberikan, termasuk auth_id serta date_start dan date_end pada keanggotaan. Jika login gagal, periksa kolom, izin database, status admin, HTTPS dan konfigurasi folder. Hanya folder public yang boleh diakses web.
