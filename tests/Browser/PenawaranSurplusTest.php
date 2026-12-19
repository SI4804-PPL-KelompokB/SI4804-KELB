<?php

namespace Tests\Browser;

use App\Models\Faskes;
use App\Models\Penawaran;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PenawaranSurplusTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_penyedia_can_create_and_edit_penawaran_surplus_in_browser(): void
    {
        $wilayah = Wilayah::create([
            'nama_wilayah' => 'Wilayah Bandung Tengah',
            'deskripsi' => 'Zona pusat kota',
        ]);

        $faskes = Faskes::create([
            'nama_faskes' => 'Gudang Farmasi Dinkes Kota Bandung',
            'jenis' => 'Gudang Farmasi',
            'alamat' => 'Jl. Kesehatan No. 1',
            'kota' => 'Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $penyedia = User::factory()->create([
            'role' => 'penyedia',
            'is_active' => true,
            'faskes_id' => $faskes->id,
        ]);

        $this->browse(function (Browser $browser) use ($penyedia) {
            $browser->loginAs($penyedia)
                ->visit('/penawaran')
                ->waitForText('Penawaran Surplus', 15)
                ->waitFor('#btn-open-modal-create', 15)
                ->click('#btn-open-modal-create')
                ->waitFor('#create-judul')
                ->type('#create-judul', 'Surplus Antibiotik & Analgesik Q4')
                ->type('#create-catatan', 'Batch terverifikasi penyimpanan dingin')
                ->click('#btn-submit-create')
                ->waitForText('Surplus Antibiotik & Analgesik Q4', 15);

            $penawaran = Penawaran::where('judul', 'Surplus Antibiotik & Analgesik Q4')->firstOrFail();
            $editSelector = "button[onclick*=\"openEditModal({$penawaran->id}\"]";

            $browser->waitFor($editSelector, 15)
                ->click($editSelector)
                ->waitFor('#form-edit-penawaran')
                ->type('#form-edit-penawaran textarea', 'Catatan diperbarui untuk distribusi darurat')
                ->press('Simpan Perubahan')
                ->waitForText('Catatan diperbarui untuk distribusi darurat', 15);
        });
    }
}
