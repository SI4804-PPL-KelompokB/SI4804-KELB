<?php

namespace Tests\Browser;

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
 * PBI-16 (KEL-30): Pengujian Browser Otomatis (Laravel Dusk) untuk Tracking Pengiriman.
 */
class TrackingPengirimanTest extends DuskTestCase
{
    use DatabaseTruncation;

    private function seedPengiriman(): array
    {
        $wilayah = Wilayah::create([
            'nama_wilayah' => 'Zona Dusk Tracking',
            'deskripsi' => 'Zona uji Dusk PBI-16',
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
            'no_surat_jalan' => 'SJ-20261219-0001',
            'tgl_kirim' => now()->subHours(2),
            'estimasi_tiba' => now()->addHour(),
            'status' => Pengiriman::STATUS_DIKIRIM,
        ]);

        $permintaan->update(['pengiriman_id' => $pengiriman->id]);

        return compact('penyedia', 'peminta', 'dinkes', 'pengiriman');
    }

    public function test_penyedia_dan_faskes_dapat_mencatat_alur_tracking_hingga_barang_diterima(): void
    {
        $ctx = $this->seedPengiriman();
        $url = '/pengiriman/' . $ctx['pengiriman']->id . '/tracking';

        $this->browse(function (Browser $browser) use ($ctx, $url) {
            // 1. Penyedia mencatat 3 tahap awal
            $browser->loginAs($ctx['penyedia'])
                ->visit($url)
                ->waitForText('Surat Jalan SJ-20261219-0001')
                ->waitFor('#panel-tambah')
                ->assertSeeIn('#label-berikutnya', 'Permintaan Disetujui')
                ->type('#input-keterangan', 'Disetujui penyedia')
                ->click('#btn-tambah')
                ->waitForTextIn('#label-berikutnya', 'Surat Jalan Diterbitkan')
                ->click('#btn-tambah')
                ->waitForTextIn('#label-berikutnya', 'Kurir Di Perjalanan')
                ->click('#btn-tambah')
                ->waitForTextIn('#banner-berikutnya', 'Tahap berikutnya: Barang Diterima')
                ->assertMissing('#panel-tambah:not(.hidden)');

            // 2. Faskes tujuan mencatat tahap "Barang Diterima" sehingga tombol Berita Acara aktif
            $browser->loginAs($ctx['peminta'])
                ->visit($url)
                ->waitForText('Surat Jalan SJ-20261219-0001')
                ->assertSeeIn('#bap-info', 'Menunggu barang diterima.')
                ->waitFor('#panel-tambah')
                ->assertSeeIn('#label-berikutnya', 'Barang Diterima')
                ->type('#input-keterangan', 'Diterima di instalasi farmasi')
                ->click('#btn-tambah')
                ->waitForText('Seluruh tahap pengiriman telah selesai.')
                ->assertSeeIn('#bap-info', 'Barang telah diterima. Berita acara penerimaan dapat dibuat.');

            // 3. Dinkes hanya melihat timeline (panel tambah tidak tampil)
            $browser->loginAs($ctx['dinkes'])
                ->visit($url)
                ->waitForText('Surat Jalan SJ-20261219-0001')
                ->assertSee('Barang Diterima')
                ->assertMissing('#panel-tambah:not(.hidden)');
        });
    }
}
