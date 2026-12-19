# Aktivasi apresiasi reviewer OJS

## Instalasi hosting dengan koneksi OJS

Pertahankan `DB_CONNECTION=ojs_db` jika toolkit sudah memakai pengaturan itu. Daftar reviewer, preview, dan pengiriman langsung tersedia dengan koneksi dan pengaturan SMTP yang sudah ada. Riwayat pengiriman disimpan otomatis di `storage/app/private/reviewer-acknowledgments.jsonl`. Folder tersebut harus dapat ditulis oleh PHP. Tidak diperlukan database Laravel baru atau migrasi untuk mode ini.

Jika sebelumnya sudah menggunakan audit di database Laravel, pertahankan koneksi dan riwayat tersebut. Bagian berikut menjelaskan konfigurasi opsional untuk mode itu.

1. Siapkan database utama Laravel yang terpisah. Untuk Laragon, gunakan `DB_CONNECTION=sqlite` dan buat file kosong `database/database.sqlite` jika belum ada. Hapus contoh `DB_DATABASE` dari `.env` agar Laravel memakai lokasi SQLite bawaan, atau isi dengan path absolut ke file tersebut. Pertahankan koneksi OJS dengan variabel `OJS_DB_*`.
2. Isi pengaturan SMTP di `.env` sesuai `.env.example`. Gunakan akun `info.jurnal@i-tech.ac.id` dan Google App Password 16 karakter. Jika konfigurasi lama mengisi `MAIL_SCHEME`, hapus baris tersebut atau gunakan `MAIL_SCHEME=smtps` untuk port 465. Atur `OJS_JOURNAL_NAME`, `OJS_JOURNAL_URL`, dan `OJS_ACK_REPLY_TO` sesuai jurnal. Pengaturan `OJS_ACK_CC` opsional dan alamatnya dipisahkan koma.
3. Jalankan perintah dari folder toolkit. Untuk database utama selain SQLite, ganti nilai `--database` dengan nama koneksi database Laravel yang terpisah.

   ```sh
   php artisan config:clear
   php artisan migrate --database=sqlite
   ```

4. Masuk dengan Site Admin OJS atau Journal Manager yang diizinkan. Buka **Apresiasi reviewer → Uji SMTP**, isi alamat tujuan secara manual, lalu periksa subjek dan isi pesan. Klik **Kirim email uji**. Periksa Inbox atau Spam, serta hasil SPF, DKIM, dan DMARC di **Show original** bila memakai Gmail.
5. Pilih **Preview & kirim** pada review yang selesai. Jika menambahkan catatan, klik **Perbarui preview** sebelum mengirim. Untuk review yang sudah ditandai diapresiasi, pilih **Kirim ulang** dan centang konfirmasi.

Koneksi `ojs_db` memerlukan `SELECT` pada `review_assignments`, `submissions`, `users`, `user_settings`, `publications`, `publication_settings`, `journal_settings`, `authors`, dan `author_settings`. Untuk sinkronisasi, berikan `UPDATE (date_acknowledged)` pada `review_assignments`. Hak akses login dan reset password yang sudah dipakai toolkit tetap diperlukan. Jalankan migrasi hanya di database Laravel.

Status **Terkirim** berarti SMTP menerima pesan dan perubahan status OJS berhasil disimpan. Jika audit menunjukkan **Pengiriman belum terkonfirmasi** atau **Terkirim · OJS belum terkonfirmasi**, cek log SMTP dan `review_assignments.date_acknowledged` sebelum tindakan lanjutan. Pengiriman kembali dari toolkit diblokir untuk status tersebut. Jika SMTP terbukti menerima pesan, selesaikan sinkronisasi di OJS dan catat waktu sinkronisasi di audit Laravel. Jika bukti menunjukkan pesan belum diterima SMTP, operator database dapat menandai percobaan tertahan sebagai gagal dengan alasan audit sebelum admin melakukan preview baru. Status SMTP tidak menjamin pesan masuk Inbox.
