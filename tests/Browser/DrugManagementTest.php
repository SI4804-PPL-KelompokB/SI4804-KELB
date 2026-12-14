<?php

namespace Tests\Browser;

use App\Models\Drug;
use App\Models\DrugCategory;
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
            // 1. Admin visits Data Obat and creates a new drug
            $browser->loginAs($admin)
                ->visit('/admin/drugs')
                ->assertSee('Manajemen Data Obat')
                ->clickLink('+ Tambah Obat')
                ->assertPathIs('/admin/drugs/create')
                ->select('#category_id', (string) $catAnalgesik->id)
                ->type('#name', 'Paracetamol 500mg')
                ->type('#composition', 'Paracetamol 500 mg per tablet')
                ->press('Simpan Obat')
                ->assertPathIs('/admin/drugs')
                ->assertSee('Paracetamol 500mg');

            // 2. Filter by category (Antibiotik should hide Paracetamol, Analgesik should show it)
            $browser->select('#category_id', (string) $catAntibiotik->id)
                ->press('Filter')
                ->assertSee('Tidak ada obat yang cocok dengan filter pencarian.')
                ->clickLink('Reset')
                ->assertSee('Paracetamol 500mg');

            // 3. Edit the created drug
            $drug = Drug::where('name', 'Paracetamol 500mg')->firstOrFail();
            $browser->visit("/admin/drugs/{$drug->id}/edit")
                ->assertSee('Ubah Data Obat')
                ->clear('#name')
                ->type('#name', 'Paracetamol Forte 650mg')
                ->press('Simpan Perubahan')
                ->assertPathIs('/admin/drugs')
                ->assertSee('Paracetamol Forte 650mg');

            // 4. Delete the drug and confirm browser dialog
            $browser->press('Hapus')
                ->acceptDialog()
                ->pause(500)
                ->assertDontSee('Paracetamol Forte 650mg');
        });
    }

    public function test_non_admin_is_redirected_from_drugs_page(): void
    {
        $faskesUser = User::factory()->create([
            'role' => 'faskes',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($faskesUser) {
            $browser->loginAs($faskesUser)
                ->visit('/admin/drugs')
                ->assertPathIsNot('/admin/drugs');
        });
    }
}