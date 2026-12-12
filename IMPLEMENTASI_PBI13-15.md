# MedStock.id — Audit dan Perbaikan PBI-13, PBI-14, PBI-15

## Ringkasan perubahan

- PBI-13: operasi tulis persetujuan dibatasi kepada role `faskes`/`penyedia`; kepemilikan tetap diverifikasi terhadap `rekomendasi.penyedia_faskes_id`. Dinkes/Admin dapat membaca, tetapi tidak dapat memberikan respons atas nama penyedia. Perubahan/pembatalan persetujuan tetap ditolak setelah surat jalan terbit.
- PBI-14: controller web kini menggunakan `StoreKurirRequest` dan `UpdateKurirRequest` yang sama dengan API sehingga aturan validasi tidak bercabang. Validasi plat unik pada halaman edit mengambil ID dari route model `{kendaraan}` maupun parameter API `{id}`.
- PBI-15: mutasi surat jalan tetap terbatas kepada faskes/penyedia pemilik rekomendasi. Status tidak boleh mundur; status `diterima` tidak dapat dikirim melalui update PBI-15 dan konfirmasi penerimaan hanya dapat dilakukan setelah status `dikirim`/`dalam_perjalanan`.
- PBI-12: keputusan rekomendasi hanya dapat diberikan oleh faskes/penyedia yang ditunjuk. Dinkes tetap menerbitkan/mengelola rekomendasi, tetapi tidak dapat memutuskan kesediaan atas nama penyedia. Rekomendasi tidak dapat dialihkan setelah ada tanggapan; status tidak dapat diubah setelah surat jalan terbit. Status permintaan disinkronkan saat keputusan persetujuan berubah, dengan mempertahankan status `dikirim`/`diterima`.
- Database: ditambahkan unique index `persetujuan.rekomendasi_id` dan `pengiriman.persetujuan_id` untuk mencegah tanggapan ganda dan surat jalan ganda pada satu rekomendasi/persetujuan.
- NF11: pencatatan `log_aktivitas` yang telah ada pada operasi inti dipertahankan.

## Kontrak data/aliran status

1. Dinkes membuat `rekomendasi` dengan status `menunggu_persetujuan`.
2. Faskes/penyedia yang ditunjuk membuat atau memperbarui `persetujuan`; keputusan tersebut menyelaraskan status rekomendasi dan status permintaan.
3. Surat jalan menyimpan `persetujuan_id`, `kurir_id`, `user_id`, nomor unik, instruksi, waktu kirim/estimasi, dan status. `permintaan.pengiriman_id` menunjuk ke surat jalan terkait.
4. Penghapusan surat jalan sebelum diterima melepaskan `permintaan.pengiriman_id` dan mengembalikan permintaan yang berstatus `dikirim` ke `disetujui`.
5. Status terminal `diterima` bukan status yang boleh ditetapkan lewat update PBI-15. Integrasi berita acara penerimaan seharusnya menjadi sumber keputusan penerimaan.

## Pengujian

Test yang telah ada dan tetap menjadi cakupan: `PersetujuanApiTest`, `KurirApiTest`, `KendaraanTest`, `PengirimanApiTest`, dan `RekomendasiDistribusiTest`. Assertion tambahan ditambahkan untuk larangan Dinkes membuat persetujuan atas nama penyedia, larangan mengubah persetujuan setelah surat jalan terbit, pembacaan persetujuan dari alur PBI-12, dan pencegahan status pengiriman mundur/diterima lewat PBI-15.

## Hasil Pengujian

Seluruh pengujian otomatis berhasil dijalankan menggunakan `php artisan test`.

- Total test: 151 passed.
- Total assertions: 739.
- Durasi: 5.27 detik.
- PersetujuanApiTest: 4 test passed.
- PengirimanApiTest: 2 test passed.
- RekomendasiDistribusiTest: 3 test passed.
- KurirApiTest: 3 test passed.
- KendaraanTest: 12 test passed.

Tidak ditemukan test yang gagal.
## Batasan integrasi hilir

Di repositori ini belum ditemukan implementasi/model/migrasi/controller/view untuk PBI-16 (log status pengiriman), PBI-17 (berita acara penerimaan), atau PBI-18 (pelaporan obat bermasalah/retur). Karena itu, perubahan ini menjaga referensi dan status yang diperlukan modul hilir, tetapi belum dapat menguji relasi aktual ke ketiga modul tersebut. Endpoint `/api/pengiriman/{id}/terima` yang sudah ada masih merupakan jalur konfirmasi sederhana; endpoint itu bukan pengganti dokumen berita acara PBI-17.

## Langkah verifikasi setelah dependensi tersedia

1. Jalankan `composer install`, siapkan `.env` dan database, lalu `php artisan migrate`.
2. Jalankan `php artisan test`.
3. Uji sebagai Dinkes: buat rekomendasi; pastikan Dinkes tidak dapat menyetujui/menolak atas nama penyedia.
4. Uji sebagai faskes/penyedia yang ditunjuk: setujui/tolak rekomendasi, lihat riwayat, ubah catatan, batalkan sebelum surat jalan; pastikan faskes peminta lain tidak dapat mengubah respons.
5. Uji PBI-14: tambah kendaraan, edit plat/butiran, coba plat duplikat, hapus kendaraan yang belum dipakai, dan pastikan kendaraan yang sudah dipakai surat jalan tidak dapat dihapus.
6. Uji PBI-15: terbitkan surat jalan dari persetujuan disetujui dengan kendaraan aktif milik penyedia; periksa nomor surat jalan dan `permintaan.pengiriman_id`; edit instruksi; coba status mundur/diterima langsung; hapus sebelum diterima dan periksa sinkronisasi status permintaan.
7. Periksa tabel `log_aktivitas` untuk aksi persetujuan, kendaraan, dan surat jalan.
