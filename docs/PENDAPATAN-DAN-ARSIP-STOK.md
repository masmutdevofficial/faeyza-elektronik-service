# Pendapatan dan arsip stok

- Di **Edit servis → Pengerjaan & biaya**, pilih **Sudah dibayar** atau **Belum dibayar**. Status tercetak tepat di bawah total pada nota. Nota yang belum dibayar diberi kotak merah muda.
- Pilih apakah nama sparepart dan harga jualnya ditampilkan pada nota. Secara bawaan nota menampilkan nama saja. Jika rincian ditampilkan dengan harga, setiap baris menyertakan jumlah dan harga jual per satuan saat alokasi.
- **Pendapatan** menghitung nota yang sudah dibayar berdasarkan tanggal selesai servis, atau tanggal masuk untuk servis yang belum selesai. Laporan memakai total tagihan dikurangi jumlah pemakaian dikali harga jual satuan yang dicatat ketika sparepart ditambahkan ke servis. Tagihan Rp150.000 dengan satu sparepart seharga Rp45.000 menghasilkan pendapatan servis Rp105.000. Servis tanpa harga jual lengkap masuk perhitungan setelah admin melengkapi harga jual. Perubahan harga katalog berlaku pada alokasi baru. Perubahan kuantitas pada alokasi aktif memakai harga satuan yang sudah tersimpan.
- **Sparepart → Arsip stok** menampilkan komponen aktif yang stoknya nol. Gunakan **Isi ulang stok** untuk mencatat stok masuk. Sparepart dengan stok positif kembali ke **Stok aktif**. Histori pergerakan stok tetap tercatat. Menu **Dihapus** tetap memuat sparepart yang sengaja dihapus.

## Hosting

Cadangkan database Faeyza lalu terapkan **migrasi v9 sebelum mengaktifkan kode baru**. Gunakan nama aktual dari `DB_NAME` dan akun migrasi yang berwenang.

```console
php bin/migrate.php --only-db=faeyza_service
php bin/doctor.php
```

Untuk phpMyAdmin pada database yang sudah v7, impor `database/migrations/008_service_part_sale_price.sql` jika `service_order_parts.unit_sale_price` belum ada. Lanjutkan dengan `database/migrations/008_backfill_sale_price.sql` lalu jalankan `INSERT IGNORE INTO schema_migrations(version) VALUES (8);`. Untuk skema lebih lama, gunakan migrasi CLI agar versi yang diperlukan ikut dipasang. Status arsip stok dihitung dari saldo yang sudah ada.

Untuk phpMyAdmin pada database v8, impor `database/migrations/009_invoice_settings.sql` sekali, lalu `database/migrations/009_nota_numbers.sql`. Setelah keduanya berhasil, jalankan `INSERT IGNORE INTO schema_migrations(version) VALUES (9);`. Migrasi mengganti awalan nomor nota lama dari INV ke NS dengan mempertahankan tanggal dan urutannya. Pencarian menerima nomor lama dan baru.

Karena data lama belum menyimpan pembayaran, semua nota lama dimulai dengan status **Belum dibayar**. Konfirmasikan nota yang sudah lunas di **Edit servis** agar masuk ke laporan periode servis yang sesuai.

Pemakaian lama memakai harga jual katalog saat migrasi karena harga jual alokasi belum tercatat. Harga jual kosong dapat dilengkapi melalui **Edit sparepart**. Migrasi mempertahankan catatan harga beli v7 dan hanya diterapkan pada database Faeyza.

Jika pengajuan sparepart masih gagal setelah `doctor.php` lulus, gunakan kode insiden dari halaman error untuk mencocokkan kategori kesalahan di `storage/logs/php.log`.
