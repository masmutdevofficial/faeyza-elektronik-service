# Pembaruan booking, kontak, dan pendapatan

- Form **Booking servis** otomatis menetapkan lokasi Home Service. Form **Servis baru** biasa menyediakan Bengkel dan Home Service. Pelanggan memilih tanggal dan jam WIB untuk booking, dengan jarak minimal tiga jam antarjadwal. Jika bentrok, form meminta pelanggan mengganti tanggal atau jam dan mempertahankan isian. **Jadwal servis** menampilkan booking mulai hari ini dan dapat difilter berdasarkan tanggal. Admin dapat mengganti jadwal pada Edit servis. Pembatalan membebaskan slot.
- Pelanggan bisa memilih **Batalkan booking** di detail booking miliknya selama servis masih menunggu konfirmasi atau diterima dan sparepart belum dialokasikan. Untuk booking yang sudah ditangani, hubungi bengkel. Admin bisa membatalkan booking aktif dari detail servis atau agenda. Pembatalan mengubah status, mengembalikan alokasi sparepart jika ada, dan menyimpan invoice dalam riwayat.
- Admin bisa memilih **Ubah status** langsung di **Jadwal servis**. Sesudah menyimpan, agenda kembali memakai tanggal yang sedang difilter.
- Admin dapat mengetuk nomor pelanggan untuk telepon atau membuka WhatsApp dari Konsumen, Servis, dan Jadwal servis. Halaman **Kontak bengkel** tersedia di akun pelanggan.
- Pencarian Servis dan Invoice juga membaca jenis barang, merek, dan model. Tambah/Edit sparepart menyediakan keterangan yang dapat dicari.
- **Bagikan via WhatsApp** membuka draf ringkasan invoice. Admin diarahkan ke nomor kontak pesanan dan pelanggan memilih penerima. Di halaman invoice, **Cetak invoice** menyediakan Simpan sebagai PDF untuk membagikan nota lengkap. [Panduan WhatsApp](https://faq.whatsapp.com/5913398998672934)
- **Pendapatan** menampilkan Januari–Desember untuk tahun berjalan secara bawaan. Gunakan filter tanggal untuk memilih periode lain. Setiap baris menjumlah biaya servis Selesai/Sudah Diambil menurut tanggal selesai. Bulan tanpa biaya tercatat tampil sebagai Rp0 dengan 0 servis. Angka menunjukkan nilai servis tercatat, terlepas dari pembayaran.
- **Hapus konsumen** meminta password admin yang sedang masuk dan konfirmasi penghapusan.

## Update hosting yang sudah terpasang

1. Backup database Faeyza dan file aplikasi.
2. Terapkan **migrasi v5 sebelum mengaktifkan kode web baru**. Jalankan `php bin/migrate.php --only-db=NAMA_DATABASE_FAEYZA` dari source versi baru dengan akun migrasi. Ganti nama sesuai `DB_NAME`. Pertahankan konfigurasi runtime yang sekarang. CLI dapat dijalankan ulang dan memeriksa kolom sebelum menambahkannya.
3. Untuk hosting tanpa terminal, pada database Faeyza yang sudah v4 gunakan phpMyAdmin. Jika `service_orders.scheduled_at` belum ada, impor `database/migrations/005_service_booking.sql`. Jika `spare_parts.description` belum ada, impor `database/migrations/005_part_description.sql`. Setelah memastikan kedua kolom tersedia, jalankan `INSERT IGNORE INTO schema_migrations(version) VALUES (5);`. Untuk skema lebih lama, gunakan migrasi CLI berurutan.
4. Upload file aplikasi di bawah dan pertahankan susunan folder yang sama. Jika aset publik memakai salinan di document root terpisah, perbarui juga `assets/app.css` di document root itu.
5. Untuk mengaktifkan kontak tambahan, tambahkan `CONTACT_EMAIL`, `CONTACT_FACEBOOK_URL`, dan `CONTACT_TELEGRAM_URL` ke `.env` hosting yang sudah ada. Facebook menerima URL HTTPS `facebook.com` atau `fb.me`. Telegram menerima URL HTTPS `t.me`. Nomor WhatsApp bengkel memakai nomor di `config/branding.php`. Isikan alamat resmi bengkel. Kontak yang kosong akan tampil sebagai **Belum tersedia**.

```dotenv
CONTACT_EMAIL=
CONTACT_FACEBOOK_URL=
CONTACT_TELEGRAM_URL=
```

Pembaruan menambahkan dua kolom dan satu indeks. Invoice lama memiliki jadwal kosong. Sparepart lama memiliki keterangan kosong. Untuk instalasi kosong, gunakan `database/schema.sql` atau `php bin/setup.php`.

## File aplikasi untuk upload

| Lokasi | File |
| --- | --- |
| `app/` | `Domain.php`, `Migrations.php`, `controller.php`, `helpers.php` |
| `bin/` | `doctor.php`, `migrate.php`, `setup.php` |
| `database/` | `schema.sql`, `migrations/005_service_booking.sql`, `migrations/005_part_description.sql` |
| `public/assets/` | `app.css` |
| `views/` | `bookings.php`, `contact-actions.php`, `contact.php`, `customer.php`, `customers.php`, `dashboard.php`, `header.php`, `invoice.php`, `order-table.php`, `order.php`, `orders.php`, `part-form.php`, `part.php`, `parts.php`, `record-delete.php`, `revenue.php`, `service-form.php` |

`.env.example` menunjukkan nama konfigurasi opsional. Pertahankan `.env` yang sudah berisi konfigurasi hosting.

Berkas pengujian yang diperbarui adalah `tests/booking-contact-revenue.php`, `tests/completion-deletion.mjs`, `tests/permanent-deletion.php`, `tests/permanent-deletion-ui.mjs`, `tests/run.php`, `tests/summary-stock-ui.mjs`, dan `tests/worker.php`. Dokumentasi yang diperbarui adalah `README.md`, `PLAN.md`, `TEST_REPORT.md`, dan panduan ini. Berkas pengujian dan dokumentasi dapat disimpan bersama source lokal.
