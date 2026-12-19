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
use App\Models\Stok;
use App\Models\Urgensi;
use App\Models\User;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PengirimanManagementTest extends DuskTestCase
{
    use DatabaseTruncation;

    private function seedScenario(): array
    {
        $wilayah = Wilayah::create([
            'nama_wilayah' => 'Zona Bandung Tengah',
            'deskripsi' => 'Cakupan wilayah tengah',
        ]);

        $faskesPeminta = Faskes::create([
            'nama_faskes' => 'Puskesmas Sukamaju',
            'jenis' => 'Puskesmas',
            'alamat' => 'Jl. Sukamaju No. 18',
            'kota' => 'Kota Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $faskesPenyedia = Faskes::create([
            'nama_faskes' => 'RSUD Kota Bandung',
            'jenis' => 'Rumah Sakit',
            'alamat' => 'Jl. Rumah Sakit No. 22',
            'kota' => 'Kota Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $urgensi = Urgensi::create([
            'nama_level' => 'Kritis',
            'batas_waktu_jam' => 2,
        ]);

        $kategori = DrugCategory::create([
            'name' => 'Injeksi',
            'description' => 'Obat injeksi darurat',
        ]);

        $obat = Obat::create([
            'kategori_id' => $kategori->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'satuan' => 'Ampul',
            'komposisi' => 'Epinefrin',
        ]);

        $dinkes = User::factory()->create([
            'role' => 'dinkes',
            'is_active' => true,
        ]);

        $pemintaUser = User::factory()->create([
            'role' => 'faskes',
            'faskes_id' => $faskesPeminta->id,
            'is_active' => true,
        ]);

        $penyediaUser = User::factory()->create([
            'role' => 'penyedia',
            'faskes_id' => $faskesPenyedia->id,
            'is_active' => true,
        ]);

        $kurirAktif = Kendaraan::create([
            'faskes_id' => $faskesPenyedia->id,
            'nama_kurir' => 'Budi Santoso',
            'jenis_kendaraan' => 'Mobil Box',
            'plat_nomor' => 'D 9142 AB',
            'nomor_telepon' => '0812-3456-7890',
            'status' => 'aktif',
        ]);

        $permintaan = Permintaan::create([
            'faskes_id' => $faskesPeminta->id,
            'urgensi_id' => $urgensi->id,
            'user_id' => $pemintaUser->id,
            'status' => Permintaan::STATUS_DISETUJUI,
        ]);

        PermintaanItem::create([
            'permintaan_id' => $permintaan->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'satuan' => 'Ampul',
            'qty' => 25,
        ]);

        $penawaran = Penawaran::create([
            'faskes_id' => $faskesPenyedia->id,
            'user_id' => $penyediaUser->id,
            'judul' => 'Surplus RSUD Kota Bandung',
            'status' => Penawaran::STATUS_TERSEDIA,
        ]);

        $stokPenyedia = Stok::create([
            'faskes_id' => $faskesPenyedia->id,
            'obat_id' => $obat->id,
            'jumlah' => 100,
            'tgl_kadaluwarsa' => Carbon::today()->addMonths(6),
            'no_batch' => 'EPI-DUSK-001',
        ]);

        $penawaranItem = PenawaranItem::create([
            'penawaran_id' => $penawaran->id,
            'obat_id' => $obat->id,
            'stok_id' => $stokPenyedia->id,
            'jumlah' => 100,
            'tgl_kadaluwarsa' => Carbon::today()->addMonths(6),
        ]);

        $rekomendasi = Rekomendasi::create([
            'permintaan_id' => $permintaan->id,
            'penyedia_faskes_id' => $faskesPenyedia->id,
            'penawaran_item_id' => $penawaranItem->id,
            'dinkes_user_id' => $dinkes->id,
            'skor_kecocokan' => 95.0,
            'status' => Rekomendasi::STATUS_DISETUJUI,
        ]);

        $persetujuan = Persetujuan::create([
            'rekomendasi_id' => $rekomendasi->id,
            'user_id' => $penyediaUser->id,
            'status' => Persetujuan::STATUS_DISETUJUI,
            'catatan' => 'Stok tersedia dan siap dikirim',
        ]);

        return compact('dinkes', 'penyediaUser', 'kurirAktif', 'persetujuan', 'permintaan');
    }

    public function test_penyedia_can_issue_edit_view_and_delete_surat_jalan_in_browser(): void
    {
        $ctx = $this->seedScenario();

        $this->browse(function (Browser $browser) use ($ctx) {
            // 1. Terbitkan surat jalan dari persetujuan yang sudah disetujui
            $browser->loginAs($ctx['penyediaUser'])
                ->visit('/pengiriman')
                ->waitForText('Surat Jalan & Pengiriman')
                ->waitUntilMissingText('(Memuat...)')
                ->waitForText('Persetujuan Bantuan Siap Dikirim')
                ->waitForText('Puskesmas Sukamaju')
                ->press('Terbitkan Surat Jalan')
                ->whenAvailable('#modal-create-pengiriman', function (Browser $modal) use ($ctx) {
                    $modal->waitFor("#create-kurir_id option[value=\"{$ctx['kurirAktif']->id}\"]")
                        ->select('#create-kurir_id', (string) $ctx['kurirAktif']->id)
                        ->type('#create-instruksi', 'Jaga suhu 2-8 derajat Celsius')
                        ->press('Terbitkan Surat Jalan');
                })
                ->waitForText('Jaga suhu 2-8 derajat Celsius')
                ->assertSee('Budi Santoso');

            $pengiriman = Pengiriman::where('persetujuan_id', $ctx['persetujuan']->id)->firstOrFail();

            // 2. Edit instruksi surat jalan
            $browser->press('Edit Instruksi')
                ->whenAvailable('#modal-edit-pengiriman', function (Browser $modal) {
                    $modal->clear('#edit-instruksi')
                        ->type('#edit-instruksi', 'Serahkan langsung ke petugas IGD')
                        ->press('Simpan Perubahan');
                })
                ->waitForText('Serahkan langsung ke petugas IGD');

            // 3. Lihat halaman detail surat jalan
            $browser->clickLink('Lihat Surat')
                ->waitForLocation("/pengiriman/{$pengiriman->id}")
                ->waitForText($pengiriman->no_surat_jalan)
                ->assertSee('Budi Santoso');

            // 4. Kembali ke daftar & hapus surat jalan
            $browser->visit('/pengiriman')
                ->waitForText($pengiriman->no_surat_jalan)
                ->press('Hapus')
                ->acceptDialog()
                ->waitForText('Belum ada surat jalan pengiriman yang diterbitkan.');
        });
    }

    public function test_dinkes_cannot_issue_or_mutate_surat_jalan(): void
    {
        $ctx = $this->seedScenario();

        $this->browse(function (Browser $browser) use ($ctx) {
            $browser->loginAs($ctx['dinkes'])
                ->visit('/pengiriman')
                ->waitForText('Surat Jalan & Pengiriman')
                ->assertDontSee('Persetujuan Bantuan Siap Dikirim')
                ->assertDontSee('Edit Instruksi');
        });
    }
}
