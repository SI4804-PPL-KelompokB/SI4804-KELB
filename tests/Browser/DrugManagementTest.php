<?php

namespace Tests\Browser;

use App\Models\DrugCategory;
use App\Models\Obat;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DrugManagementTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_admin_can_manage_drugs_in_browser(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $catAnalgesik = DrugCategory::create(['name' => 'Analgesik']);
        $catAntibiotik = DrugCategory::create(['name' => 'Antibiotik']);

        $this->browse(function (Browser $browser) use ($admin, $catAnalgesik, $catAntibiotik) {
            // 1. Admin visits Master Data Obat and creates a new drug via modal
            $browser->loginAs($admin)
                ->visit('/admin/obat')
                ->waitForText('Master Data Obat')
                ->press('+ Tambah Obat')
                ->whenAvailable('#modal-tambah', function (Browser $modal) use ($catAnalgesik) {
                    $modal->type('nama_obat', 'Paracetamol 500mg')
                        ->select('kategori_id', (string) $catAnalgesik->id)
                        ->clear('satuan')
                        ->type('satuan', 'Box')
                        ->type('komposisi', 'Paracetamol 500 mg per tablet')
                        ->press('Simpan');
                })
                ->waitForLocation('/admin/obat')
                ->waitForText('Paracetamol 500mg');

            // 2. Filter by category (Antibiotik should hide Paracetamol, Reset brings it back)
            $browser->select('kategori_id', (string) $catAntibiotik->id)
                ->waitForText('Belum ada data master obat')
                ->clickLink('Reset')
                ->waitForText('Paracetamol 500mg');

            // 3. Edit the created drug via edit modal
            $obat = Obat::where('nama_obat', 'Paracetamol 500mg')->firstOrFail();
            $browser->click("button[data-id=\"{$obat->id}\"]")
                ->whenAvailable('#modal-edit', function (Browser $modal) {
                    $modal->clear('nama_obat')
                        ->type('nama_obat', 'Paracetamol Forte 650mg')
                        ->press('Simpan Perubahan');
                })
                ->waitForLocation('/admin/obat')
                ->waitForText('Paracetamol Forte 650mg');

            // 4. Delete the drug and confirm browser dialog
            $browser->press('Hapus')
                ->acceptDialog()
                ->waitForText('berhasil dihapus')
                ->waitForText('Belum ada data master obat');
        });
    }

    public function test_non_admin_is_redirected_from_obat_page(): void
    {
        $faskesUser = User::factory()->create([
            'role' => 'faskes',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($faskesUser) {
            $browser->loginAs($faskesUser)
                ->visit('/admin/obat')
                ->assertPathIsNot('/admin/obat');
        });
    }
}