# Pendapatan dan arsip stok

- **Invoice** menampilkan sparepart yang dipakai beserta jumlahnya. Tagihan pelanggan tetap sesuai total yang ditetapkan admin. Harga beli internal dapat diperiksa dari **Detail servis** oleh admin.
- **Pendapatan** memakai total tagihan dikurangi jumlah pemakaian dikali harga beli satuan yang dicatat ketika sparepart ditambahkan ke servis. Servis tanpa harga beli lengkap ditandai dan masuk perhitungan setelah admin melengkapi harga beli. Pengubahan harga katalog berikutnya berlaku pada alokasi baru. Jika alokasi yang masih aktif ditambah atau dikurangi, perhitungan memakai harga satuan yang tersimpan.
- **Sparepart → Arsip stok** menampilkan komponen aktif yang stoknya nol. Gunakan **Isi ulang stok** untuk mencatat stok masuk. Sparepart dengan stok positif kembali ke **Stok aktif**. Histori pergerakan stok tetap tercatat. Menu **Dihapus** tetap memuat sparepart yang sengaja dihapus.

## Hosting

Cadangkan database Faeyza lalu terapkan **migrasi v7 sebelum mengaktifkan kode baru**. Gunakan nama aktual dari `DB_NAME` dan akun migrasi yang berwenang.

```console
php bin/migrate.php --only-db=faeyza_service
php bin/doctor.php
```

Untuk phpMyAdmin pada database yang sudah v6, impor `database/migrations/007_service_part_purchase_price.sql` jika `service_order_parts.unit_purchase_price` belum ada. Lanjutkan dengan `database/migrations/007_backfill_purchase_price.sql` lalu jalankan `INSERT IGNORE INTO schema_migrations(version) VALUES (7);`. Untuk skema lebih lama, gunakan migrasi CLI berurutan agar kolom dan tabel sebelumnya ikut dipasang. Status arsip stok dihitung dari saldo yang sudah ada.

Pemakaian lama yang sudah punya harga beli di katalog memakai harga saat migrasi, karena transaksi lama belum menyimpan harga beli satuan. Harga kosong dapat dilengkapi melalui **Edit sparepart**. Jangan menjalankan backfill pada database aplikasi lain.

Jika pengajuan sparepart masih gagal setelah `doctor.php` lulus, gunakan kode insiden dari halaman error untuk mencocokkan kategori kesalahan di `storage/logs/php.log`.
