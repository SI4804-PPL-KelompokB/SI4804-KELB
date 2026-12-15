<?php

namespace Tests\Browser;

use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class WilayahManagementTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_admin_can_manage_wilayah_in_browser(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            // 1. Create wilayah via modal
            $browser->loginAs($admin)
                ->visit('/wilayah')
                ->waitForText('Data Wilayah')
                ->click('#btn-open-modal-tambah')
                ->whenAvailable('#modal-tambah', function (Browser $modal) {
                    $modal->type('nama_wilayah', 'Wilayah Bandung Utara')
                        ->type('deskripsi', 'Cakupan layanan faskes bagian utara')
                        ->press('Simpan Wilayah');
                })
                ->waitForLocation('/wilayah')
                ->waitForText('Wilayah Bandung Utara');

            // 2. Edit wilayah via modal
            $wilayah = Wilayah::where('nama_wilayah', 'Wilayah Bandung Utara')->firstOrFail();
            $browser->click("#btn-edit-{$wilayah->id}")
                ->whenAvailable('#modal-edit', function (Browser $modal) {
                    $modal->clear('nama_wilayah')
                        ->type('nama_wilayah', 'Wilayah Bandung Utara Update')
                        ->press('Simpan Perubahan');
                })
                ->waitForLocation('/wilayah')
                ->waitForText('Wilayah Bandung Utara Update');

            // 3. Delete wilayah via confirmation modal
            $browser->click("#btn-hapus-{$wilayah->id}")
                ->whenAvailable('#modal-hapus', function (Browser $modal) {
                    $modal->press('Ya, Hapus');
                })
                ->waitForLocation('/wilayah')
                ->waitForText('berhasil dihapus')
                ->waitForText('Belum ada data wilayah');
        });
    }

    public function test_faskes_user_cannot_manage_wilayah(): void
    {
        $faskes = User::factory()->create([
            'role' => 'faskes',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($faskes) {
            $browser->loginAs($faskes)
                ->visit('/wilayah')
                ->waitForText('Data Wilayah')
                ->waitForText('Hanya Lihat')
                ->assertMissing('#btn-open-modal-tambah');
        });
    }
}