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

class PermintaanDaruratTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_faskes_can_create_edit_and_delete_permintaan_darurat_in_browser(): void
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

        $urgensiTinggi = Urgensi::create([
            'nama_level' => 'Tinggi',
            'batas_waktu_jam' => 6,
        ]);

        $urgensiDarurat = Urgensi::create([
            'nama_level' => 'Kritis',
            'batas_waktu_jam' => 2,
        ]);

        $this->browse(function (Browser $browser) use ($faskesUser, $urgensiTinggi, $urgensiDarurat) {
            // 1. Create emergency request via modal
            $browser->loginAs($faskesUser)
                ->visit('/permintaan')
                ->waitForText('Permintaan Darurat')
                ->waitUntilMissingText('(Memuat...)')
                ->waitFor('#btn-open-modal-create')
                ->click('#btn-open-modal-create')
                ->waitFor('#create-urgensi_id')
                ->select('#create-urgensi_id', (string) $urgensiTinggi->id)
                ->type('#create-catatan', 'Kebutuhan obat darurat IGD')
                ->press('Kirim Permintaan')
                ->waitForText('Kebutuhan obat darurat IGD')
                ->assertSee('Tinggi');

            // 2. Edit urgency level via modal
            $permintaan = Permintaan::where('catatan', 'Kebutuhan obat darurat IGD')->firstOrFail();
            $editSelector = "button[onclick*=\"openEditModal({$permintaan->id},\"]";
            $browser->waitFor($editSelector)
                ->click($editSelector)
                ->waitFor('#edit-urgensi_id')
                ->select('#edit-urgensi_id', (string) $urgensiDarurat->id)
                ->press('Simpan Perubahan')
                ->waitForText('Kritis');

            // 3. Delete emergency request via modal
            $deleteSelector = "button[onclick*=\"openDeleteModal({$permintaan->id})\"]";
            $browser->waitFor($deleteSelector)
                ->click($deleteSelector)
                ->waitFor('#btn-submit-delete')
                ->click('#btn-submit-delete')
                ->waitUntilMissingText('Kebutuhan obat darurat IGD')
                ->waitForText('Belum ada permintaan darurat');
        });
    }

    public function test_non_faskes_user_sees_read_only_mode_on_permintaan_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/permintaan')
                ->waitForText('Permintaan Darurat')
                ->waitUntilMissingText('(Memuat...)')
                ->assertSee('Mode Lihat Saja')
                ->assertMissing('#btn-open-modal-create');
        });
    }
}