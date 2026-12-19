<?php

namespace Tests\Browser;

use App\Models\Faskes;
use App\Models\Kendaraan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class KendaraanManagementTest extends DuskTestCase
{
    use DatabaseTruncation;

    private function seedPenyedia(): User
    {
        $wilayah = Wilayah::create([
            'nama_wilayah' => 'Zona Bandung Selatan',
            'deskripsi' => 'Cakupan wilayah selatan',
        ]);

        $faskes = Faskes::create([
            'nama_faskes' => 'RSUD Kota Bandung',
            'jenis' => 'Rumah Sakit',
            'alamat' => 'Jl. Rumah Sakit No. 22',
            'kota' => 'Kota Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        return User::factory()->create([
            'role' => 'penyedia',
            'faskes_id' => $faskes->id,
            'is_active' => true,
        ]);
    }

    public function test_penyedia_can_create_edit_and_delete_kendaraan_in_browser(): void
    {
        $penyedia = $this->seedPenyedia();

        $this->browse(function (Browser $browser) use ($penyedia) {
            // 1. Tambah kendaraan/kurir baru
            $browser->loginAs($penyedia)
                ->visit('/penyedia/kendaraan')
                ->waitForText('Data Kendaraan / Kurir Internal')
                ->clickLink('Tambah Kendaraan')
                ->assertPathIs('/penyedia/kendaraan/create')
                ->type('#nama_kurir', 'Budi Santoso')
                ->select('#jenis_kendaraan', 'Mobil Box')
                ->type('#plat_nomor', 'D 9142 AB')
                ->type('#nomor_telepon', '0812-3456-7890')
                ->select('#status', 'aktif')
                ->type('#keterangan', 'Armada rantai dingin')
                ->press('Simpan Data Kendaraan')
                ->waitForLocation('/penyedia/kendaraan')
                ->waitForText('Budi Santoso')
                ->assertSee('D 9142 AB');

            // 2. Edit kendaraan/kurir
            $kendaraan = Kendaraan::where('plat_nomor', 'D 9142 AB')->firstOrFail();
            $browser->visit("/penyedia/kendaraan/{$kendaraan->id}/edit")
                ->waitForText('Perbarui Data Kendaraan')
                ->clear('#nama_kurir')
                ->type('#nama_kurir', 'Budi Santoso Update')
                ->select('#status', 'maintenance')
                ->press('Perbarui Data Kendaraan')
                ->waitForLocation('/penyedia/kendaraan')
                ->waitForText('Budi Santoso Update')
                ->assertSee('Maintenance');

            // 3. Hapus kendaraan/kurir
            $browser->press('Hapus')
                ->acceptDialog()
                ->waitForLocation('/penyedia/kendaraan')
                ->waitForText('Belum ada data kendaraan');
        });
    }

    public function test_dinkes_is_redirected_from_kendaraan_page(): void
    {
        $dinkes = User::factory()->create([
            'role' => 'dinkes',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($dinkes) {
            $browser->loginAs($dinkes)
                ->visit('/penyedia/kendaraan')
                ->assertPathIsNot('/penyedia/kendaraan');
        });
    }
}
