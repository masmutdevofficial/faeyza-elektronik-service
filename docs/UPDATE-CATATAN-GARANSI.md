# Catatan garansi pada invoice

Upload dua file ini dengan struktur folder yang sama, relatif terhadap akar proyek Faeyza:

1. `views/invoice.php`
2. `public/assets/invoice.css`

Backup kedua file lama sebelum menimpanya. Tidak ada perubahan database, `.env`, branding, atau file lain yang diperlukan. Pada instalasi yang memakai salinan aset di document root terpisah, sinkronkan juga `assets/invoice.css` di lokasi publik tersebut. File pengujian dan dokumentasi tidak perlu diunggah ke hosting.

Untuk invoice servis Selesai/Sudah Diambil yang mempunyai tanggal garansi:

- Sampai dan termasuk tanggal akhir: **Masa garansi layanan tersedia sampai DD/MM/YYYY.**
- Mulai hari berikutnya: **Masa garansi sudah kadaluwarsa.**

Tanggal dibandingkan pada server dengan zona Asia/Jakarta. Status dihitung kembali saat invoice dibuka/dimuat ulang; tidak mengubah data atau status servis. Tanggal garansi kosong tidak memunculkan catatan. Tanggal lama pada status nonfinal tetap disembunyikan sesuai aturan sebelumnya. Catatan terlihat oleh admin/pelanggan yang berhak dan ikut tercetak.

Setelah upload, buka invoice dan muat ulang halaman. Template memuat stylesheet versi `v=6` agar browser mengambil perubahan CSS. Uji invoice tanpa garansi, dengan garansi aktif, serta garansi yang lewat. Jangan mengubah tanggal pesanan nyata hanya untuk mencoba tampilan.
