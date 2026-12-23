# Perubahan Input Penawaran Surplus

## Perilaku baru
- Penyedia memilih obat dan mengisi jumlah surplus.
- Tanggal kedaluwarsa tidak perlu diinput manual.
- Backend memilih batch stok milik fasilitas penyedia yang belum kedaluwarsa dan masih memiliki kuantitas yang belum dialokasikan.
- Pemilihan batch menggunakan FEFO (tanggal kedaluwarsa terdekat terlebih dahulu).
- Tanggal kedaluwarsa pada item penawaran disalin dari batch stok yang dipilih, sehingga tetap sesuai dengan data inventaris.
- Jika tidak ada batch stok yang sesuai atau jumlah surplus yang diminta melebihi sisa stok yang tersedia, sistem menolak penyimpanan.

## File yang diubah
- `app/Http/Requests/StorePenawaranItemRequest.php`
- `app/Http/Requests/UpdatePenawaranItemRequest.php`
- `app/Http/Controllers/Api/PenawaranItemController.php`
- `resources/views/penawaran/items.blade.php`
- `tests/Browser/PenawaranItemTest.php`

## Catatan pengujian
Pemeriksaan sintaks PHP pada file yang diubah berhasil. PHPUnit dan kompilasi Blade belum dapat dijalankan pada lingkungan pemeriksaan ini karena ekstensi PHP `dom`, `mbstring`, dan `xmlwriter` tidak tersedia. Jalankan pengujian di lingkungan lokal yang sudah memiliki ekstensi tersebut.

## Notifikasi permintaan baru ke penyedia
- Setelah faskes menambahkan item obat pertama ke permintaan darurat, sistem mengirim Inbox ke seluruh akun `penyedia` yang aktif dan terhubung ke fasilitas lain.
- Isi pesan berisi nomor permintaan, fasilitas peminta, urgensi, dan daftar obat beserta jumlah/satuan.
- Jika peminta menambahkan item berikutnya, isi pesan yang sama diperbarui sehingga penyedia melihat daftar kebutuhan terbaru tanpa menerima pesan duplikat untuk permintaan yang sama.
- Notifikasi rekomendasi dari Dinkes tetap dipertahankan sebagai notifikasi tahap berikutnya.
