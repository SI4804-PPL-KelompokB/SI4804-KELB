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
            ->waitForText('Selamat datang kembali', 10)
            ->waitFor('input[name="email"]', 10)
            ->script(
                "const emailEl = document.querySelector('input[name=\"email\"]');" .
                "const passEl = document.querySelector('input[name=\"password\"]');" .
                "emailEl.value = " . json_encode($email) . ";" .
                "passEl.value = " . json_encode($password) . ";" .
                "document.querySelector('form').submit();"
            );

        $browser->waitForLocation($expectedPath, 10);
    }

    public function test_dinkes_can_login_navigate_and_crud_urgensi(): void
    {
        $namaAwal = 'Dusk Kritis ' . time();
        $namaBaru = 'Dusk Kritis Update ' . time();

        try {
            $this->browse(function (Browser $browser) use ($namaAwal, $namaBaru) {
                $this->loginWithCredentials($browser, 'dinkes@bandung.go.id', 'password123', '/dinkes/dashboard');

                $browser->waitForText('Tingkat Urgensi', 10)
                    ->script("document.querySelector('a[href$=\"/urgensi\"]').click();");

                $browser->waitForLocation('/urgensi', 10)
                    ->waitForText('Daftar Tingkat Urgensi Terdaftar', 10)
                    ->waitFor('#btn-open-modal-tambah', 10)
                    ->script("document.getElementById('btn-open-modal-tambah').click();");

                $browser->waitFor('#modal-tambah:not(.hidden)', 10)
                    ->script(
                        "const nama = document.getElementById('tambah-nama_level');" .
                        "const jam = document.getElementById('tambah-batas_waktu_jam');" .
                        "nama.value = " . json_encode($namaAwal) . ";" .
                        "jam.value = '1';" .
                        "nama.dispatchEvent(new Event('input', { bubbles: true }));" .
                        "jam.dispatchEvent(new Event('input', { bubbles: true }));" .
                        "document.getElementById('form-tambah-urgensi').submit();"
                    );

                $browser->waitForLocation('/urgensi', 10)
                    ->waitForText("Tingkat urgensi \"{$namaAwal}\" berhasil ditambahkan.", 10)
                    ->assertSeeIn('#tabel-urgensi', $namaAwal)
                    ->assertSeeIn('#tabel-urgensi', '1 Jam');

                $urgensi = Urgensi::where('nama_level', $namaAwal)->firstOrFail();

                $browser->waitFor("#btn-edit-{$urgensi->id}", 10)
                    ->script("document.getElementById('btn-edit-{$urgensi->id}').click();");

                $browser->waitFor('#modal-edit:not(.hidden)', 10)
                    ->script(
                        "document.getElementById('edit-nama_level').value = " . json_encode($namaBaru) . ";" .
                        "document.getElementById('edit-batas_waktu_jam').value = '3';" .
                        "document.getElementById('form-edit-urgensi').submit();"
                    );

                $browser->waitForLocation('/urgensi', 10)
                    ->waitForText("Tingkat urgensi \"{$namaBaru}\" berhasil diperbarui.", 10)
                    ->assertSeeIn('#tabel-urgensi', $namaBaru)
                    ->assertSeeIn('#tabel-urgensi', '3 Jam');

                $browser->waitFor("#btn-hapus-{$urgensi->id}", 10)
                    ->script("document.getElementById('btn-hapus-{$urgensi->id}').click();");

                $browser->waitFor('#modal-hapus:not(.hidden)', 10)
                    ->script("document.getElementById('form-hapus-urgensi').submit();");

                $browser->waitForLocation('/urgensi', 10)
                    ->waitForText("Tingkat urgensi \"{$namaBaru}\" berhasil dihapus.", 10)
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
                ->waitForText('Master Tingkat Urgensi', 10)
                ->assertSee('Hanya Lihat')
                ->assertMissing('#btn-open-modal-tambah');
        });
    }
}
