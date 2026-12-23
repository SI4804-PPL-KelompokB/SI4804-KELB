# Perubahan Notifikasi dan Surat Keterangan PBI-13

## Perubahan yang diterapkan

1. Saat Dinkes menerbitkan rekomendasi distribusi, sistem mengirim pesan Inbox ke seluruh akun aktif yang terhubung dengan fasilitas penyedia (selain akun Admin/Dinkes dan pengirim rekomendasi). Ini mencakup akun ber-role `penyedia` maupun data akun lama ber-role `faskes`.
2. Sidebar Inbox menampilkan badge jumlah pesan belum dibaca dan memperbaruinya setiap 10 detik.
3. Saat jumlah pesan belum dibaca bertambah, muncul toast pemberitahuan global dengan tautan ke Inbox.
4. Halaman Persetujuan Bantuan memuat ulang daftar rekomendasi menunggu setiap 10 detik dan menampilkan pemberitahuan jika ada permintaan baru.
5. Setelah penyedia memilih Setujui atau Tidak Setuju dan menyimpan keputusan, sistem menampilkan tautan **Pratinjau Surat Keterangan**.
6. Riwayat persetujuan menyediakan tautan untuk membuka pratinjau surat kembali.
7. Ditambahkan route `GET /persetujuan/{id}/surat` yang menggunakan otorisasi pada `PersetujuanController`.
8. Feature test rekomendasi diperkuat dengan pemeriksaan bahwa pesan Inbox dibuat untuk akun penyedia.

## Alur pengujian manual

1. Login sebagai Dinkes.
2. Buka menu rekomendasi distribusi dan terbitkan rekomendasi untuk fasilitas penyedia yang memiliki akun aktif.
3. Login sebagai akun penyedia yang terhubung dengan fasilitas tersebut.
4. Pastikan badge Inbox bertambah dan pesan `[Permintaan Bantuan]` muncul di Inbox.
5. Buka menu Persetujuan Bantuan. Rekomendasi baru harus muncul tanpa perlu memuat ulang halaman (polling maksimal sekitar 10 detik).
6. Pilih **Setujui Bantuan** atau **Tolak**, isi catatan jika diperlukan, lalu simpan.
7. Klik **Pratinjau Surat Keterangan**. Pastikan nomor surat dan isi surat sesuai keputusan:
   - `SKB-...` untuk keputusan disetujui/bersedia.
   - `SKT-...` untuk keputusan ditolak/tidak bersedia.
8. Gunakan tombol cetak pada halaman pratinjau jika ingin mencetak surat.
9. Ulangi dengan akun penyedia lain untuk memastikan rekomendasi hanya terlihat dan dapat ditanggapi oleh fasilitas yang ditunjuk.

## Perintah pemeriksaan

```bash
php artisan route:list --name=persetujuan
php artisan test
php artisan dusk tests/Browser/PersetujuanManagementTest.php
php artisan dusk tests/Browser/PengirimanManagementTest.php
```

Catatan: pengujian PHPUnit tidak dapat dijalankan pada lingkungan pemeriksaan ini karena ekstensi PHP `dom`, `mbstring`, dan `xmlwriter` tidak tersedia. Jalankan pengujian pada lingkungan lokal yang memiliki ekstensi PHP tersebut aktif.
