<?php

namespace Tests\Browser;

use App\Models\Faskes;
use App\Models\Permintaan;
use App\Models\Urgensi;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PermintaanItemsTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_faskes_can_open_detail_item_modal_on_permintaan_page(): void
    {
        $wilayah = Wilayah::create([
            'nama_wilayah' => 'Wilayah Bandung Tengah',
            'deskripsi' => 'Zona pusat kota',
        ]);

        $faskes = Faskes::create([
            'nama_faskes' => 'RSUD Kota Bandung',
            'jenis' => 'RSUD',
            'alamat' => 'Jl. Rumah Sakit No. 1',
            'kota' => 'Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $faskesUser = User::factory()->create([
            'role' => 'faskes',
            'is_active' => true,
            'faskes_id' => $faskes->id,
        ]);

        $urgensi = Urgensi::create([
            'nama_level' => 'Kritis',
            'batas_waktu_jam' => 2,
        ]);

        $permintaan = Permintaan::create([
            'faskes_id' => $faskes->id,
            'user_id' => $faskesUser->id,
            'urgensi_id' => $urgensi->id,
            'status' => 'diajukan',
            'catatan' => 'Permintaan item obat IGD',
        ]);

        $this->browse(function (Browser $browser) use ($faskesUser, $permintaan) {
            $openItemsSelector = "button[onclick*=\"openItemsModal({$permintaan->id},\"]";

            $browser->loginAs($faskesUser)
                ->visit('/permintaan')
                ->waitForText('Permintaan Darurat', 15)
                ->waitFor($openItemsSelector, 15)
                ->click($openItemsSelector)
                ->waitFor('#modal-items-permintaan', 15)
                ->assertVisible('#modal-items-permintaan');
        });
    }
}
