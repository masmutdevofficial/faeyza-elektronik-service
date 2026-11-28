# Notifikasi email pesanan

Di panel admin, buka **Akun → Notifikasi pesanan** dan simpan alamat **Email penerima**. Sistem memasukkan pesanan baru dari pelanggan, termasuk booking, ke antrean. Pesanan yang dibuat admin tidak memicu email. Kosongkan alamat untuk menjeda pengiriman dan menghentikan penambahan antrean baru. Antrean yang tertunda memakai alamat penerima terbaru ketika pengiriman diaktifkan kembali.

## Perbarui database Faeyza

Terapkan **migrasi v6 sebelum mengaktifkan kode baru**. Gunakan akun migrasi pada database Faeyza dengan izin CREATE, ALTER, REFERENCES, SELECT, dan INSERT sesuai versi saat ini. Sesuaikan target dengan `DB_NAME`.

Untuk versi yang sudah memuat laporan pendapatan bersih, ikuti [migrasi v7](PENDAPATAN-DAN-ARSIP-STOK.md). Perintah CLI di bawah menerapkan versi terbaru yang tersedia pada source.

```console
php bin/migrate.php --only-db=faeyza_service
php bin/doctor.php
```

Di phpMyAdmin tanpa terminal, untuk skema yang sudah v5 jalankan kedua berkas `database/migrations/006_email_notification_settings.sql` dan `database/migrations/006_order_email_notifications.sql` pada database Faeyza, lalu jalankan `INSERT IGNORE INTO schema_migrations(version) VALUES (6);`. Skema baru dan migrasi dapat dijalankan berulang. Migrasi menambah dua tabel dan memakai izin SELECT, INSERT, dan UPDATE runtime yang sudah dipakai aplikasi. Penghapusan pesanan tetap membersihkan antreannya melalui foreign key.

## Konfigurasi SMTP

Pada shared hosting atau XAMPP, simpan nilai berikut di `.env` pada akar proyek. Pada Coolify, tambahkan nilainya sebagai environment variable aplikasi Faeyza untuk container `web`. Simpan password di penyimpanan konfigurasi privat. `SMTP_FROM` harus merupakan alamat pengirim yang diizinkan penyedia mail. `APP_URL` diisi dengan alamat dashboard aplikasi agar tautan email menuju instalasi yang benar.

```dotenv
APP_URL=https://app.example.com
SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_ENCRYPTION=starttls
SMTP_USERNAME=
SMTP_PASSWORD=
SMTP_FROM=
```

Isi username dan password jika relay mewajibkan autentikasi. Untuk TLS langsung, gunakan `SMTP_ENCRYPTION=smtps` dengan port 465 atau sesuai pengaturan penyedia. Pengiriman memerlukan PHP OpenSSL dan sertifikat SMTP yang tepercaya. Kode memakai PHPMailer melalui Composer. [Contoh konfigurasi SMTP PHPMailer](https://github.com/PHPMailer/PHPMailer/blob/master/examples/smtp.phps)

Pada hosting tanpa Composer, jalankan `composer install --no-dev --prefer-dist` di komputer lokal, lalu unggah folder `vendor/` ke akar proyek privat. Image Docker memasang dependensi saat build.

## Jalankan pengiriman

- **Coolify** — di aplikasi Faeyza, tambahkan **Scheduled Tasks** dengan command `php /var/www/html/bin/send-order-emails.php`, container `web`, dan jadwal `* * * * *`. Gunakan **Execute now** untuk memeriksa pengiriman setelah ada pengajuan uji. [Scheduled Tasks untuk aplikasi Coolify](https://coolify.io/docs/applications/operations/scheduled-tasks)
- **Shared hosting** — tambahkan Cron Job dengan command `/path/to/php /path/to/faeyza/bin/send-order-emails.php`. Gunakan PHP CLI 8.2+ dan sesuaikan interval dengan pilihan penyedia. Cron perlu berjalan pada lingkungan yang membaca konfigurasi `.env` proyek.
- **XAMPP** — untuk pengujian manual, jalankan `C:\xampp\php\php.exe bin/send-order-emails.php` dari akar proyek. Untuk pengiriman berulang, gunakan Task Scheduler Windows dengan direktori kerja akar proyek.

Setelah menyimpan penerima, buat satu pesanan dari akun pelanggan. Pastikan invoice muncul, jalankan proses pengiriman, lalu periksa email penerima. Saat relay gagal, pesanan tetap ada dan antrean dicoba kembali mulai lima menit kemudian. Output pekerja menampilkan jumlah email yang berhasil dikirim atau pesan kegagalan umum. Penerimaan akhir bergantung pada penyedia SMTP dan kotak masuk tujuan.

## Uji lokal

Jalankan `php tests/run.php --reset-test` sesuai panduan testing. Setelah itu, pasang paket Python development `aiosmtpd` dan `cryptography`, lalu jalankan `python tests/order-email-smtp.py /path/to/php` untuk menguji STARTTLS, SMTPS dan percobaan ulang. Tes menggunakan database `faeyza_test` dan relay loopback.
