<?php

namespace Tests\Browser;

use App\Models\BeritaAcaraPenerimaan;
use App\Models\BeritaAcaraPenerimaanItem;
use App\Models\DrugCategory;
use App\Models\Faskes;
use App\Models\Kendaraan;
use App\Models\Obat;
use App\Models\Penawaran;
use App\Models\PenawaranItem;
use App\Models\Pengiriman;
use App\Models\Permintaan;
use App\Models\PermintaanItem;
use App\Models\Persetujuan;
use App\Models\Rekomendasi;
use App\Models\Urgensi;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-18 (KEL-32): Pengujian Browser Otomatis (Laravel Dusk) untuk Pelaporan Obat Bermasalah & Retur.
 */
class LaporanObatBermasalahTest extends DuskTestCase
{
    use DatabaseTruncation;

    private function seedBeritaAcaraFinal(): array
    {
        $wilayah = Wilayah::create([
            'nama_wilayah' => 'Zona Dusk Retur',
            'deskripsi' => 'Zona uji Dusk PBI-18',
        ]);

        $faskesPeminta = Faskes::create([
            'nama_faskes' => 'Puskesmas Sukamaju',
            'jenis' => 'Puskesmas',
            'alamat' => 'Jl. Sukamaju No. 18',
            'kota' => 'Kota Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $faskesPenyedia = Faskes::create([
            'nama_faskes' => 'Gudang Farmasi Dinkes',
            'jenis' => 'Gudang Farmasi',
            'alamat' => 'Jl. Citarum No. 34',
            'kota' => 'Kota Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $penyedia = User::factory()->create([
            'name' => 'Budi Santoso',
            'role' => 'penyedia',
            'faskes_id' => $faskesPenyedia->id,
            'is_active' => true,
        ]);

        $peminta = User::factory()->create([
            'name' => 'Ayu Nuraini',
            'role' => 'faskes',
            'faskes_id' => $faskesPeminta->id,
            'is_active' => true,
        ]);

        $dinkes = User::factory()->create([
            'name' => 'Dr. Hendra Gunawan',
            'role' => 'dinkes',
            'faskes_id' => null,
            'is_active' => true,
        ]);

        $urgensi = Urgensi::create(['nama_level' => 'Kritis', 'batas_waktu_jam' => 4]);
        $kategori = DrugCategory::create(['name' => 'Injeksi', 'description' => 'Injeksi darurat']);
        $obat = Obat::create([
            'kategori_id' => $kategori->id,
            'nama_obat' => 'Epinefrin 1 mg/mL',
            'satuan' => 'Ampul',
            'komposisi' => 'Epinefrin',
        ]);

        $permintaan = Permintaan::create([
            'faskes_id' => $faskesPeminta->id,
            'urgensi_id' => $urgensi->id,
            'user_id' => $peminta->id,
            'status' => Permintaan::STATUS_DITERIMA,
        ]);

        $permintaanItem = PermintaanItem::create([
            'permintaan_id' => $permintaan->id,
            'nama_obat' => 'Epinefrin 1 mg/mL',
            'satuan' => 'Ampul',
            'qty' => 100,
        ]);

        $penawaran = Penawaran::create([
            'faskes_id' => $faskesPenyedia->id,
            'user_id' => $penyedia->id,
            'judul' => 'Surplus Epinefrin',
            'status' => Penawaran::STATUS_TERSEDIA,
        ]);

        $penawaranItem = PenawaranItem::create([
            'penawaran_id' => $penawaran->id,
            'obat_id' => $obat->id,
            'jumlah' => 150,
            'tgl_kadaluwarsa' => now()->addYear()->toDateString(),
        ]);

        $rekomendasi = Rekomendasi::create([
            'permintaan_id' => $permintaan->id,
            'penyedia_faskes_id' => $faskesPenyedia->id,
            'penawaran_item_id' => $penawaranItem->id,
            'dinkes_user_id' => $dinkes->id,
            'skor_kecocokan' => 95,
            'status' => Rekomendasi::STATUS_DISETUJUI,
        ]);

        $persetujuan = Persetujuan::create([
            'rekomendasi_id' => $rekomendasi->id,
            'user_id' => $penyedia->id,
            'status' => Persetujuan::STATUS_DISETUJUI,
        ]);

        $kurir = Kendaraan::create([
            'faskes_id' => $faskesPenyedia->id,
            'nama_kurir' => 'Ahmad Suryadi',
            'jenis_kendaraan' => 'Ambulans',
            'plat_nomor' => 'D 1234 MED',
            'nomor_telepon' => '081234567890',
            'status' => 'aktif',
        ]);

        $pengiriman = Pengiriman::create([
            'persetujuan_id' => $persetujuan->id,
            'kurir_id' => $kurir->id,
            'user_id' => $penyedia->id,
            'no_surat_jalan' => 'SJ-20261219-0003',
            'tgl_kirim' => now()->subHours(4),
            'estimasi_tiba' => now()->subHours(2),
            'status' => Pengiriman::STATUS_DITERIMA,
        ]);

        $permintaan->update(['pengiriman_id' => $pengiriman->id]);

        $bap = BeritaAcaraPenerimaan::create([
            'pengiriman_id' => $pengiriman->id,
            'user_id' => $peminta->id,
            'no_berita_acara' => 'BAP-20261219-0003',
            'tgl_penerimaan' => now()->subHour(),
            'status' => BeritaAcaraPenerimaan::STATUS_FINAL,
            'finalized_at' => now()->subMinutes(30),
        ]);

        BeritaAcaraPenerimaanItem::create([
            'berita_acara_id' => $bap->id,
            'permintaan_item_id' => $permintaanItem->id,
            'nama_obat' => 'Epinefrin 1 mg/mL',
            'satuan' => 'Ampul',
            'qty_dikirim' => 0,
            'qty_diterima' => 5,
            'kondisi' => BeritaAcaraPenerimaanItem::KONDISI_RUSAK,
            'catatan' => '5 ampul pecah',
        ]);

        return compact('penyedia', 'peminta', 'dinkes', 'pengiriman', 'bap');
    }

    public function test_alur_lengkap_pelaporan_ubah_tanggapan_penyedia_dan_dinkes_hingga_retur_selesai(): void
    {
        $ctx = $this->seedBeritaAcaraFinal();

        $this->browse(function (Browser $browser) use ($ctx) {
            // 1. Faskes peminta membuat laporan langsung dari tombol di halaman Berita Acara Final (18a)
            $browser->loginAs($ctx['peminta'])
                ->visit('/pengiriman/' . $ctx['pengiriman']->id . '/berita-acara')
                ->waitForText('BAP-20261219-0003')
                ->waitFor('#btn-lapor-bermasalah:not(.hidden)')
                ->click('#btn-lapor-bermasalah')
                ->waitFor('#modal-buat:not(.hidden)')
                ->type('#input-deskripsi', '5 ampul pecah di dalam kotak pengiriman')
                ->click('#btn-submit-buat')
                ->waitForText('Laporan obat bermasalah berhasil dibuat.')
                ->waitForText('BAP-20261219-0003')
                ->clickLink('Kelola')
                ->waitFor('#panel-utama:not(.hidden)')
                ->waitForTextIn('#badge-status', 'Belum Ditanggapi');

            // 2. Faskes peminta mengubah laporan sebelum ditanggapi (18c)
            $browser->waitFor('#form-edit:not(.hidden)')
                ->clear('#edit-jumlah')
                ->type('#edit-jumlah', '4')
                ->clear('#edit-deskripsi')
                ->type('#edit-deskripsi', 'Revisi: 4 ampul pecah saat pengiriman')
                ->click('#btn-simpan-edit')
                ->waitForText('Laporan obat bermasalah berhasil diperbarui.')
                ->waitForTextIn('#det-jumlah', '4 Ampul');

            $detailPath = parse_url($browser->driver->getCurrentURL(), PHP_URL_PATH);

            // 3. Penyedia menanggapi laporan -> status: Ditanggapi
            $browser->loginAs($ctx['penyedia'])
                ->visit('/laporan-obat-bermasalah')
                ->waitForText('BAP-20261219-0003')
                ->clickLink('Tanggapi')
                ->waitFor('#form-tanggapi:not(.hidden)')
                ->select('#input-status-tindak', 'ditanggapi')
                ->type('#input-tanggapan', 'Laporan diterima, menyiapkan 4 ampul pengganti.')
                ->click('#btn-submit-tanggapi')
                ->waitForText('Tanggapan dan status penanganan berhasil diperbarui.')
                ->waitForTextIn('#badge-status', 'Ditanggapi');

            // 4. Faskes peminta tidak bisa lagi mengubah atau membatalkan laporan setelah ditanggapi
            $browser->loginAs($ctx['peminta'])
                ->visit($detailPath)
                ->waitForText('Laporan diterima, menyiapkan 4 ampul pengganti.')
                ->assertMissing('#form-edit:not(.hidden)');

            // 5. Dinkes melanjutkan ke Proses Retur lalu Retur Selesai
            $browser->loginAs($ctx['dinkes'])
                ->visit($detailPath)
                ->waitFor('#form-tanggapi:not(.hidden)')
                ->select('#input-status-tindak', 'proses_retur')
                ->clear('#input-tanggapan')
                ->type('#input-tanggapan', 'Kurir sedang menjemput obat rusak.')
                ->click('#btn-submit-tanggapi')
                ->waitForText('Tanggapan dan status penanganan berhasil diperbarui.')
                ->waitForTextIn('#badge-status', 'Proses Retur')
                ->select('#input-status-tindak', 'selesai')
                ->clear('#input-tanggapan')
                ->type('#input-tanggapan', '4 ampul pengganti sudah diterima Puskesmas Sukamaju.')
                ->click('#btn-submit-tanggapi')
                ->waitForText('Tanggapan dan status penanganan berhasil diperbarui.')
                ->waitForTextIn('#badge-status', 'Retur Selesai')
                ->assertMissing('#form-tanggapi:not(.hidden)')
                ->assertVisible('#link-bap')
                ->assertVisible('#link-tracking');

            // 6. Verifikasi tombol navigasi balik "Lacak Pengiriman" & filter status di daftar laporan
            $browser->click('#link-tracking')
                ->waitForLocation('/pengiriman/' . $ctx['pengiriman']->id . '/tracking')
                ->waitForText('Surat Jalan SJ-20261219-0003')
                ->visit('/laporan-obat-bermasalah')
                ->waitForText('BAP-20261219-0003')
                ->select('#filter-status', 'selesai')
                ->waitForText('Retur Selesai')
                ->assertSee('BAP-20261219-0003');
        });
    }

    public function test_faskes_peminta_dapat_membatalkan_laporan_sebelum_ditanggapi(): void
    {
        $ctx = $this->seedBeritaAcaraFinal();

        $this->browse(function (Browser $browser) use ($ctx) {
            $browser->loginAs($ctx['peminta'])
                ->visit('/laporan-obat-bermasalah')
                ->waitFor('#btn-buka-modal')
                ->click('#btn-buka-modal')
                ->waitFor('#modal-buat:not(.hidden)')
                ->waitFor('#input-bap option[value="' . $ctx['bap']->id . '"]')
                ->select('#input-bap', (string) $ctx['bap']->id)
                ->select('#input-kategori', 'kadaluarsa')
                ->type('#input-deskripsi', 'Obat sudah mendekati tanggal kadaluarsa')
                ->click('#btn-submit-buat')
                ->waitForText('Laporan obat bermasalah berhasil dibuat.')
                ->waitForText('BAP-20261219-0003')
                ->clickLink('Kelola')
                ->waitFor('#btn-batalkan')
                ->click('#btn-batalkan')
                ->acceptDialog()
                ->waitForText('Laporan obat bermasalah berhasil dibatalkan.')
                ->waitForLocation('/laporan-obat-bermasalah');
        });
    }
}
