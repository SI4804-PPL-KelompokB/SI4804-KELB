<?php

namespace Tests\Browser;

use App\Models\Urgensi;
use Illuminate\Support\Facades\Artisan;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class UrgensiTest extends DuskTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed');
    }

    private function loginWithCredentials(Browser $browser, string $email, string $password, string $expectedPath): void
    {
        $browser->driver->manage()->deleteAllCookies();
        $browser->visit('/login')
            ->waitForText('Selamat datang kembali')
            ->pause(200)
            ->type('email', $email)
            ->type('password', $password)
            ->press('Masuk')
            ->waitForLocation($expectedPath);
    }

    public function test_dinkes_can_login_navigate_and_crud_urgensi(): void
    {
        $namaAwal = 'Dusk Kritis ' . time();
        $namaBaru = 'Dusk Kritis Update ' . time();

        try {
            $this->browse(function (Browser $browser) use ($namaAwal, $namaBaru) {
                $this->loginWithCredentials($browser, 'dinkes@bandung.go.id', 'password123', '/dinkes/dashboard');

                $browser->waitForText('Tingkat Urgensi')
                    ->clickLink('Tingkat Urgensi')
                    ->waitForLocation('/urgensi')
                    ->waitForText('Daftar Tingkat Urgensi Terdaftar')
                    ->waitFor('#btn-open-modal-tambah')
                    ->pause(300)
                    ->press('Tambah Level Urgensi')
                    ->waitFor('#modal-tambah:not(.hidden)')
                    ->type('#tambah-nama_level', $namaAwal)
                    ->clear('#tambah-batas_waktu_jam')
                    ->type('#tambah-batas_waktu_jam', '1')
                    ->press('Simpan Level')
                    ->waitForLocation('/urgensi')
                    ->waitForText("Tingkat urgensi \"{$namaAwal}\" berhasil ditambahkan.")
                    ->assertSeeIn('#tabel-urgensi', $namaAwal)
                    ->assertSeeIn('#tabel-urgensi', '1 Jam');

                $urgensi = Urgensi::where('nama_level', $namaAwal)->firstOrFail();

                // Edit
                $browser->click("#btn-edit-{$urgensi->id}")
                    ->waitFor('#modal-edit:not(.hidden)')
                    ->clear('#edit-nama_level')
                    ->type('#edit-nama_level', $namaBaru)
                    ->clear('#edit-batas_waktu_jam')
                    ->type('#edit-batas_waktu_jam', '3')
                    ->press('Perbarui Level')
                    ->waitForLocation('/urgensi')
                    ->waitForText("Tingkat urgensi \"{$namaBaru}\" berhasil diperbarui.")
                    ->assertSeeIn('#tabel-urgensi', $namaBaru)
                    ->assertSeeIn('#tabel-urgensi', '3 Jam');

                // Delete
                $browser->click("#btn-hapus-{$urgensi->id}")
                    ->waitFor('#modal-hapus:not(.hidden)')
                    ->click('#btn-submit-hapus')
                    ->waitForLocation('/urgensi')
                    ->waitForText("Tingkat urgensi \"{$namaBaru}\" berhasil dihapus.")
                    ->assertDontSeeIn('#tabel-urgensi', $namaBaru);
            });
        } finally {
            Urgensi::whereIn('nama_level', [$namaAwal, $namaBaru])->delete();
        }
    }

    public function test_faskes_sees_read_only_mode_and_no_urgensi_sidebar_menu(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginWithCredentials($browser, 'ayu.nuraini@puskesmas.go.id', 'password123', '/faskes/dashboard');

            $browser->assertMissing('a[href$="/urgensi"]')
                ->visit('/urgensi')
                ->waitForText('Master Tingkat Urgensi')
                ->assertSee('Mode Lihat Saja')
                ->assertMissing('#btn-open-modal-tambah');
        });
    }
}
