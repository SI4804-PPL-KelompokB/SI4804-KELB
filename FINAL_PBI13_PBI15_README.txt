MEDSTOCK.ID — PAKET PERBAIKAN PBI-13 & PBI-15

Paket ini berasal dari ZIP project terakhir yang diberikan, dengan perbaikan pada:
- app/Http/Controllers/Api/PersetujuanController.php
  Memperbaiki query pencarian riwayat persetujuan yang sebelumnya memanggil orWhereHas dengan argumen relasi yang tidak valid.
- tests/Feature/PersetujuanApiTest.php
  Menambahkan pemeriksaan pencarian persetujuan berdasarkan nama obat.

File proyek lainnya dipertahankan dari ZIP terakhir.

CARA PAKAI AMAN:
1. Backup folder project MedStock.id yang sekarang.
2. Ekstrak paket ini ke folder project yang sama dan izinkan file ditimpa.
3. JANGAN menimpa atau menghapus file .env milik Anda. Paket ini sengaja tidak menyertakan .env agar konfigurasi database lokal tetap aman.
4. Jangan jalankan migrate:fresh.
5. Jalankan aplikasi dengan konfigurasi .env dan database lokal yang sudah dipakai sebelumnya.

PEMERIKSAAN YANG BERHASIL DI LINGKUNGAN PEMBUATAN:
- PHP lint: seluruh 165 file PHP di app/routes/database/tests lolos.
- git diff --check: lolos.
- Laravel route:list untuk persetujuan dan pengiriman: berhasil dimuat.

BATASAN VERIFIKASI:
- PHPUnit belum dapat dijalankan di lingkungan pemeriksaan ini karena ekstensi PHP dom, mbstring, dan xmlwriter tidak tersedia.
- Karena itu, jangan menganggap paket ini telah lulus uji runtime end-to-end pada database lokal Anda. Setelah paket diterapkan, jalankan pengujian di lingkungan PHP/XAMPP Anda.
