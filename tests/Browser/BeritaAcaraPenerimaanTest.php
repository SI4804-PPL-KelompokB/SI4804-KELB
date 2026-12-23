<?php

namespace Tests\Browser;

use App\Models\DrugCategory;
use App\Models\Faskes;
use App\Models\Kendaraan;
use App\Models\LogPengiriman;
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
 * PBI-17 (KEL-31): Pengujian Browser Otomatis (Laravel Dusk) untuk Berita Acara Penerimaan Obat.
 */
class BeritaAcaraPenerimaanTest extends DuskTestCase
{
    use DatabaseTruncation;

    private function seedPengirimanDiterima(): array
    {
        $wilayah = Wilayah::create([
            'nama_wilayah' => 'Zona Dusk BAP',
            'deskripsi' => 'Zona uji Dusk PBI-17',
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
            'status' => Permintaan::STATUS_DIKIRIM,
        ]);

        PermintaanItem::create([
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
            'no_surat_jalan' => 'SJ-20261219-0002',
            'tgl_kirim' => now()->subHours(3),
            'estimasi_tiba' => now()->subHour(),
            'status' => Pengiriman::STATUS_DITERIMA,
        ]);

        $permintaan->update(['pengiriman_id' => $pengiriman->id]);

        LogPengiriman::create([
            'pengiriman_id' => $pengiriman->id,
            'user_id' => $peminta->id,
            'status' => LogPengiriman::STATUS_DITERIMA,
            'waktu_update' => now()->subMinutes(30),
        ]);

        return compact('penyedia', 'peminta', 'dinkes', 'pengiriman');
    }

    public function test_faskes_peminta_buat_ubah_finalkan_dan_penyedia_dinkes_lihat_riwayat_berita_acara(): void
    {
        $ctx = $this->seedPengirimanDiterima();
        $trackingUrl = '/pengiriman/' . $ctx['pengiriman']->id . '/tracking';
        $manageUrl = '/pengiriman/' . $ctx['pengiriman']->id . '/berita-acara';

        $this->browse(function (Browser $browser) use ($ctx, $trackingUrl, $manageUrl) {
            // 1. Faskes peminta klik tombol Berita Acara dari halaman Tracking -> buat draft (17a) dengan split Baik & Rusak
            $browser->loginAs($ctx['peminta'])
                ->visit($trackingUrl)
                ->waitForText('Surat Jalan SJ-20261219-0002')
                ->waitForTextIn('#bap-info', 'Barang telah diterima. Berita acara penerimaan dapat dibuat.')
                ->click('#btn-bap')
                ->waitForLocation($manageUrl)
                ->waitForText('SJ-20261219-0002')
                ->waitFor('#btn-simpan')
                ->clear('input[data-idx="0"][data-field="qty_diterima"]')
                ->type('input[data-idx="0"][data-field="qty_diterima"]', '95')
                ->click('button[data-aksi="split"][data-idx="0"]')
                ->waitFor('input[data-idx="1"][data-field="qty_diterima"]')
                ->clear('input[data-idx="1"][data-field="qty_diterima"]')
                ->type('input[data-idx="1"][data-field="qty_diterima"]', '5')
                ->type('#input-catatan', '5 ampul pecah saat pengiriman')
                ->click('#btn-simpan')
                ->waitForText('Draft berita acara penerimaan berhasil dibuat.')
                ->waitForTextIn('#header-badge', 'Draft')
                ->assertVisible('#btn-cetak')
                ->assertSeeIn('#sum-baik', '95')
                ->assertSeeIn('#sum-rusak', '5');

            // 2. Faskes peminta mengubah draft (17c)
            $browser->clear('input[data-idx="0"][data-field="qty_diterima"]')
                ->type('input[data-idx="0"][data-field="qty_diterima"]', '98')
                ->clear('input[data-idx="1"][data-field="qty_diterima"]')
                ->type('input[data-idx="1"][data-field="qty_diterima"]', '2')
                ->click('#btn-simpan')
                ->waitForText('Draft berita acara penerimaan berhasil diperbarui.')
                ->waitForTextIn('#sum-baik', '98')
                ->assertSeeIn('#sum-rusak', '2');

            // 3. Faskes peminta memfinalkan Berita Acara -> data terkunci & tombol Laporkan Obat Bermasalah (PBI-18) muncul
            $browser->click('#btn-finalkan')
                ->acceptDialog()
                ->waitForText('Berita acara penerimaan berhasil difinalkan dan data sekarang terkunci.')
                ->waitForTextIn('#header-badge', 'Final')
                ->assertVisible('#btn-lapor-bermasalah')
                ->assertMissing('#panel-aksi:not(.hidden)');

            // 4. Penyedia & Dinkes melihat riwayat (17b) dan membuka detail lewat tombol "Lihat Detail" dalam mode read-only
            foreach ([$ctx['penyedia'], $ctx['dinkes']] as $viewer) {
                $browser->loginAs($viewer)
                    ->visit('/berita-acara')
                    ->waitForText('SJ-20261219-0002')
                    ->assertSee('Final')
                    ->clickLink('Lihat Detail')
                    ->waitForLocation($manageUrl)
                    ->waitForText('SJ-20261219-0002')
                    ->waitForTextIn('#header-badge', 'Final')
                    ->assertMissing('#panel-aksi:not(.hidden)')
                    ->assertMissing('#btn-lapor-bermasalah:not(.hidden)');
            }
        });
    }

    public function test_faskes_peminta_dapat_menghapus_draft_berita_acara(): void
    {
        $ctx = $this->seedPengirimanDiterima();
        $manageUrl = '/pengiriman/' . $ctx['pengiriman']->id . '/berita-acara';

        $this->browse(function (Browser $browser) use ($ctx, $manageUrl) {
            $browser->loginAs($ctx['peminta'])
                ->visit($manageUrl)
                ->waitFor('#btn-simpan')
                ->click('#btn-simpan')
                ->waitForText('Draft berita acara penerimaan berhasil dibuat.')
                ->waitFor('#btn-hapus')
                ->click('#btn-hapus')
                ->acceptDialog()
                ->waitForText('Draft berita acara penerimaan berhasil dihapus.')
                ->waitForLocation('/pengiriman/' . $ctx['pengiriman']->id . '/tracking');
        });
    }
}
