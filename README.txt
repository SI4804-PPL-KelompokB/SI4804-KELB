MEDSTOCK.ID - PERBAIKAN AKSES PENAWARAN SURPLUS UNTUK ROLE PENYEDIA

Tujuan:
Akun Budi Santoso (role penyedia) yang terhubung ke Gudang Farmasi dapat membuat dan mengelola penawaran surplus dari stok internal milik fasilitasnya. Penawaran ini menjadi sumber data yang dibaca oleh proses pencocokan PBI-12.

CARA MEMASANG:
1. Ekstrak isi ZIP ini ke folder utama project SI4804-KELB (folder yang berisi artisan).
2. Pilih Replace/Timpa untuk file yang sama.
3. Buka terminal VS Code di folder project.
4. Jalankan:
   php artisan optimize:clear
   php artisan migrate
5. Jangan jalankan php artisan migrate:fresh.
6. Jalankan web seperti biasa:
   php artisan serve

CARA UJI:
1. Login sebagai Budi Santoso (penyedia).
2. Menu baru "Penawaran Surplus" akan muncul di sidebar.
3. Buat dokumen penawaran surplus.
4. Buka dokumen tersebut dan tambahkan item dari batch stok internal, misalnya Cairan Infus Ringer Lactate 500 mL.
5. Pastikan jumlah penawaran tidak melebihi stok fisik dan tanggal kedaluwarsa sesuai batch.
6. Logout, login sebagai Dr. Hendra Gunawan (Dinkes).
7. Buka Rekomendasi Distribusi dan klik Perbarui Pencocokan.
8. Kandidat dari Gudang Farmasi seharusnya muncul jika nama obat cocok, jumlah mencukupi, batch belum kedaluwarsa, dan stok belum dialokasikan ke rekomendasi aktif.
9. Setelah rekomendasi diterbitkan, lanjutkan pengujian PBI-13 dan PBI-15.

CATATAN TEKNIS:
- Penawaran penyedia dibatasi pada faskes_id yang terhubung ke akun penyedia, sehingga penyedia tidak dapat mengelola penawaran milik fasilitas lain.
- Akun penyedia tanpa faskes_id tetap ditolak.
- File migration 2026_12_12_000001_link_penawaran_item_to_stok.php sudah ada di project sumber. Perintah php artisan migrate akan menerapkannya jika belum pernah dijalankan.
- Pemeriksaan PHP syntax untuk file yang diubah berhasil.
- php artisan route:list --path=penawaran berhasil.
- PHPUnit belum dapat dijalankan di lingkungan pemeriksaan ini karena ekstensi PHP dom, mbstring, dan xmlwriter tidak tersedia. Jalankan test di lingkungan lokal setelah ekstensi tersebut tersedia.
