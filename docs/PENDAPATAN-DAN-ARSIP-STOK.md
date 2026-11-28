# Pendapatan dan arsip stok

- **Invoice** menampilkan sparepart yang dipakai beserta jumlahnya. Tagihan pelanggan mengikuti total yang ditetapkan admin. Admin dapat memeriksa harga jual per satuan yang dipakai dalam perhitungan dari **Detail servis**.
- **Pendapatan** memakai total tagihan dikurangi jumlah pemakaian dikali harga jual satuan yang dicatat ketika sparepart ditambahkan ke servis. Tagihan Rp150.000 dengan satu sparepart seharga Rp45.000 menghasilkan pendapatan servis Rp105.000. Servis tanpa harga jual lengkap masuk perhitungan setelah admin melengkapi harga jual. Perubahan harga katalog berlaku pada alokasi baru. Perubahan kuantitas pada alokasi aktif memakai harga satuan yang sudah tersimpan.
- **Sparepart → Arsip stok** menampilkan komponen aktif yang stoknya nol. Gunakan **Isi ulang stok** untuk mencatat stok masuk. Sparepart dengan stok positif kembali ke **Stok aktif**. Histori pergerakan stok tetap tercatat. Menu **Dihapus** tetap memuat sparepart yang sengaja dihapus.

## Hosting

Cadangkan database Faeyza lalu terapkan **migrasi v8 sebelum mengaktifkan kode baru**. Gunakan nama aktual dari `DB_NAME` dan akun migrasi yang berwenang.

```console
php bin/migrate.php --only-db=faeyza_service
php bin/doctor.php
```

Untuk phpMyAdmin pada database yang sudah v7, impor `database/migrations/008_service_part_sale_price.sql` jika `service_order_parts.unit_sale_price` belum ada. Lanjutkan dengan `database/migrations/008_backfill_sale_price.sql` lalu jalankan `INSERT IGNORE INTO schema_migrations(version) VALUES (8);`. Untuk skema lebih lama, gunakan migrasi CLI agar versi yang diperlukan ikut dipasang. Status arsip stok dihitung dari saldo yang sudah ada.

Pemakaian lama memakai harga jual katalog saat migrasi karena harga jual alokasi belum tercatat. Harga jual kosong dapat dilengkapi melalui **Edit sparepart**. Migrasi mempertahankan catatan harga beli v7 dan hanya diterapkan pada database Faeyza.

Jika pengajuan sparepart masih gagal setelah `doctor.php` lulus, gunakan kode insiden dari halaman error untuk mencocokkan kategori kesalahan di `storage/logs/php.log`.
