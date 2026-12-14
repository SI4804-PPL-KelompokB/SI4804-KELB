<?php

namespace Tests\Browser;

use App\Models\DrugCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DrugCategoryManagementTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_admin_can_manage_drug_categories_in_browser(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/categories')
                ->waitForText('Kategori Obat')
                ->clickLink('+ Tambah kategori')
                ->assertPathIs('/admin/categories/create')
                ->type('#name', 'Antipiretik')
                ->press('Simpan')
                ->waitForLocation('/admin/categories')
                ->waitForText('Antipiretik');

            $category = DrugCategory::where('name', 'Antipiretik')->firstOrFail();

            $browser->visit("/admin/categories/{$category->id}/edit")
                ->waitForText('Edit Kategori Obat')
                ->clear('#name')
                ->type('#name', 'Antipiretik & Analgesik')
                ->press('Simpan')
                ->waitForLocation('/admin/categories')
                ->waitForText('Antipiretik & Analgesik')
                ->press('Hapus')
                ->acceptDialog()
                ->waitUntilMissingText('Antipiretik & Analgesik');
        });
    }

    public function test_non_admin_is_redirected_from_categories_page(): void
    {
        $faskesUser = User::factory()->create([
            'role' => 'faskes',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($faskesUser) {
            $browser->loginAs($faskesUser)
                ->visit('/admin/categories')
                ->assertPathIsNot('/admin/categories');
        });
    }
}