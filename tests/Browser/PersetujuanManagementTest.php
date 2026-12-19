<?php

namespace Tests\Browser;

use App\Models\DrugCategory;
use App\Models\Faskes;
use App\Models\Obat;
use App\Models\Penawaran;
use App\Models\PenawaranItem;
use App\Models\Permintaan;
use App\Models\PermintaanItem;
use App\Models\Persetujuan;
use App\Models\Rekomendasi;
use App\Models\Urgensi;
use App\Models\User;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PersetujuanManagementTest extends DuskTestCase
{
    use DatabaseTruncation;

    private function seedScenario(): array
    {
        $wilayah = Wilayah::create([
            'nama_wilayah' => 'Zona Bandung Utara',
            'deskripsi' => 'Cakupan wilayah utara',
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

        $permintaan = Permintaan::create([
            'faskes_id' => $faskesPeminta->id,
            'urgensi_id' => $urgensi->id,
            'user_id' => $pemintaUser->id,
            'status' => Permintaan::STATUS_DIPROSES,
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
            'judul' => 'Surplus Gudang Farmasi',
            'status' => Penawaran::STATUS_TERSEDIA,
        ]);

        $penawaranItem = PenawaranItem::create([
            'penawaran_id' => $penawaran->id,
            'obat_id' => $obat->id,
            'jumlah' => 100,
            'tgl_kadaluwarsa' => Carbon::today()->addMonths(6),
        ]);

        $rekomendasi = Rekomendasi::create([
            'permintaan_id' => $permintaan->id,
            'penyedia_faskes_id' => $faskesPenyedia->id,
            'penawaran_item_id' => $penawaranItem->id,
            'dinkes_user_id' => $dinkes->id,
            'skor_kecocokan' => 92.5,
            'status' => Rekomendasi::STATUS_MENUNGGU,
        ]);

        return compact('dinkes', 'penyediaUser', 'permintaan', 'rekomendasi');
    }

    public function test_penyedia_can_approve_edit_and_cancel_persetujuan_in_browser(): void
    {
        $ctx = $this->seedScenario();

        $this->browse(function (Browser $browser) use ($ctx) {
            // 1. Setujui rekomendasi menunggu via modal
            $browser->loginAs($ctx['penyediaUser'])
                ->visit('/persetujuan')
                ->waitForText('Persetujuan Bantuan Obat')
                ->waitUntilMissingText('(Memuat...)')
                ->waitForText('Puskesmas Sukamaju')
                ->press('Setujui Bantuan')
                ->whenAvailable('#modal-create-persetujuan', function (Browser $modal) {
                    $modal->assertSelected('#create-status', 'disetujui')
                        ->type('#create-catatan', 'Stok siap dikemas hari ini')
                        ->press('Simpan Tanggapan');
                })
                ->waitForText('Stok siap dikemas hari ini')
                ->assertSee('Disetujui')
                ->assertSee('Buat Surat Jalan');

            // 2. Edit catatan persetujuan
            $browser->press('Edit Catatan')
                ->whenAvailable('#modal-edit-persetujuan', function (Browser $modal) {
                    $modal->clear('#edit-catatan')
                        ->type('#edit-catatan', 'Stok siap diambil kurir pukul 10.00 WIB')
                        ->press('Perbarui Catatan');
                })
                ->waitForText('Stok siap diambil kurir pukul 10.00 WIB');

            // 3. Batalkan persetujuan sebelum surat jalan terbit
            $browser->press('Batalkan')
                ->acceptDialog()
                ->waitUntilMissingText('Stok siap diambil kurir pukul 10.00 WIB')
                ->waitForText('Belum ada riwayat tanggapan persetujuan bantuan.');
        });
    }

    public function test_dinkes_sees_read_only_mode_on_persetujuan_page(): void
    {
        $ctx = $this->seedScenario();

        $this->browse(function (Browser $browser) use ($ctx) {
            $browser->loginAs($ctx['dinkes'])
                ->visit('/persetujuan')
                ->waitForText('Persetujuan Bantuan Obat')
                ->waitUntilMissingText('(Memuat...)')
                ->waitForText('Menunggu respon penyedia')
                ->assertDontSee('Setujui Bantuan');
        });
    }
}
