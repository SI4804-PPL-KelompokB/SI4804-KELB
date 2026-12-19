<?php

namespace Tests\Browser;

use App\Models\Obat;
use App\Models\Stok;
use Illuminate\Support\Facades\Artisan;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class MedStockDuskTest extends DuskTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed');
    }

    /**
     * PBI-06: Faskes login dan membuat stok obat.
     */
    public function test_faskes_can_login_and_create_stok_obat(): void
    {
        $batchCode = 'DUSK-' . time();

        $obat = Obat::first();

        $this->assertNotNull(
            $obat,
            'Master data obat harus tersedia dari StokSeeder.'
        );

        try {
            $this->browse(function (Browser $browser) use ($batchCode, $obat) {

                $browser->driver->manage()->deleteAllCookies();

                $browser->visit('/login')
                    ->waitForText('Selamat datang kembali')
                    ->type('email', 'ayu.nuraini@puskesmas.go.id')
                    ->type('password', 'password123')
                    ->press('Masuk')
                    ->waitForLocation('/faskes/dashboard')
                    ->assertSee('Ayu Nuraini');

                $browser->visit('/stok')
                    ->waitForText('Inventaris Stok Obat')
                    ->click('#btn-open-modal-tambah')
                    ->waitFor('#modalTambah:not(.hidden)')
                    ->select('#tambah_obat_id', (string) $obat->id)
                    ->type('#tambah_no_batch', $batchCode)
                    ->type('#tambah_jumlah', '25')
                    ->script("
                        document.getElementById(
                            'tambah_tgl_kadaluwarsa'
                        ).value = '2027-08-15';
                    ");

                $browser->press('Simpan Stok')
                    ->waitForText('berhasil ditambahkan')
                    ->assertSee($batchCode);
            });

        } finally {
            Stok::where('no_batch', $batchCode)->delete();
        }
    }

    /**
     * PBI-20: Dinkes login, membuka pengumuman, dan logout.
     */
    public function test_dinkes_can_login_visit_pengumuman_and_logout(): void
    {
        $this->browse(function (Browser $browser) {

            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/login')
                ->waitForText('Selamat datang kembali')
                ->type('email', 'dinkes@bandung.go.id')
                ->type('password', 'password123')
                ->press('Masuk')
                ->waitForLocation('/dinkes/dashboard')
                ->assertSee('Dr. Hendra Gunawan')
                ->visit('/pengumuman')
                ->waitForText('Papan Pengumuman Info Darurat')
                ->assertSee('Buat Pengumuman');

            $browser->script("
                document.querySelector(
                    'form[action$=\"/logout\"]'
                ).submit();
            ");

            $browser->waitForLocation('/login')
                ->waitForText('Selamat datang kembali');
        });
    }
}
