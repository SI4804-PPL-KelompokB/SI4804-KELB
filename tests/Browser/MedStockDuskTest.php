<?php

namespace Tests\Browser;

use App\Models\ArsipLaporan;
use App\Models\Obat;
use App\Models\Stok;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class MedStockDuskTest extends DuskTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Pastikan seeder dasar tersedia pada database Dusk
        Artisan::call('db:seed');
    }

    /**
     * Pengujian end-to-end: Login Faskes -> Input Stok Obat Baru (PBI-06).
     */
    public function test_faskes_can_login_and_create_stok_obat(): void
    {
        $batchCode = 'DUSK-' . time();
        $obat = Obat::first();
        $this->assertNotNull($obat, 'Master data obat harus tersedia dari StokSeeder.');

        try {
            $this->browse(function (Browser $browser) use ($batchCode, $obat) {
                $browser->driver->manage()->deleteAllCookies();
                $browser->visit('/login')
                    ->waitForText('Selamat datang kembali')
                    ->type('email', 'ayu.nuraini@puskesmas.go.id')
                    ->type('password', 'password123')
                    ->select('role', 'faskes')
                    ->press('Masuk')
                    ->waitForLocation('/faskes/dashboard')
                    ->assertSee('Ayu Nuraini')
                    ->visit('/stok')
                    ->waitForText('Inventaris Stok Obat')
                    ->click('#btn-open-modal-tambah')
                    ->waitFor('#modalTambah:not(.hidden)')
                    ->select('#tambah_obat_id', (string) $obat->id)
                    ->type('#tambah_no_batch', $batchCode)
                    ->type('#tambah_jumlah', '25')
                    ->script("document.getElementById('tambah_tgl_kadaluwarsa').value = '2027-08-15';");

                $browser->press('Simpan Stok')
                    ->waitForText('berhasil ditambahkan')
                    ->assertSee($batchCode);
            });
        } finally {
            Stok::where('no_batch', $batchCode)->delete();
        }
    }

    /**
     * Pengujian end-to-end: Login Dinkes -> Buka Papan Pengumuman (PBI-20) -> Logout.
     */
    public function test_dinkes_can_login_visit_pengumuman_and_logout(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->driver->manage()->deleteAllCookies();
            $browser->visit('/login')
                ->waitForText('Selamat datang kembali')
                ->type('email', 'dinkes@bandung.go.id')
                ->type('password', 'password123')
                ->select('role', 'dinkes')
                ->press('Masuk')
                ->waitForLocation('/dinkes/dashboard')
                ->assertSee('Dr. Hendra Gunawan')
                ->visit('/pengumuman')
                ->waitForText('Papan Pengumuman Info Darurat')
                ->assertSee('Buat Pengumuman');

            $browser->script("document.querySelector('form[action$=\"/logout\"]').submit();");

            $browser->waitForLocation('/login')
                ->waitForText('Selamat datang kembali');
        });
    }

    /**
     * Pengujian end-to-end PBI-19: Login Dinkes -> /arsip -> Simpan Rekap, Edit Judul & Hapus.
     */
    public function test_dinkes_can_login_and_manage_monthly_arsip_laporan(): void
    {
        $judulAwal = 'Rekap Dusk ' . time();
        $judulBaru = $judulAwal . ' (Revisi)';

        try {
            $this->browse(function (Browser $browser) use ($judulAwal, $judulBaru) {
                $dinkes = User::where('role', 'dinkes')->firstOrFail();

                $browser->driver->manage()->deleteAllCookies();
                $browser->loginAs($dinkes)
                    ->visit('/arsip')
                    ->waitForText('Arsip Laporan Bulanan')
                    ->waitFor('#btn-open-modal-tambah');

                // 1. Buka modal Simpan Rekap Bulanan, isi form, dan submit
                $browser->script('openModalTambah();');
                $browser->waitFor('#modalTambah:not(.hidden)')
                    ->script([
                        "document.getElementById('tambah_judul').value = " . json_encode($judulAwal) . ";",
                        "document.getElementById('tambah_periode').value = '2026-12';",
                        "document.getElementById('tambah_catatan').value = 'Pengujian E2E Dusk PBI-19';",
                        "document.querySelector('#modalTambah form').requestSubmit();",
                    ]);

                $browser->waitForText('berhasil disimpan', 10)
                    ->assertSee($judulAwal);

                // 2. Verifikasi Edit Judul Arsip
                $browser->script("Array.from(document.querySelectorAll('button')).find(b => b.textContent.trim() === 'Edit Judul').click();");
                $browser->waitFor('#modalEdit:not(.hidden)')
                    ->script([
                        "document.getElementById('edit_judul').value = " . json_encode($judulBaru) . ";",
                        "document.getElementById('formEditArsip').requestSubmit();",
                    ]);

                $browser->waitForText('berhasil diperbarui', 10)
                    ->assertSee($judulBaru);

                // 3. Verifikasi Hapus Arsip
                $browser->script("window.confirm = function() { return true; }; document.querySelector('form[action*=\"/arsip/\"]').requestSubmit();");
                $browser->waitForText('berhasil dihapus', 10)
                    ->visit('/arsip')
                    ->assertDontSee($judulBaru);
            });
        } finally {
            ArsipLaporan::whereIn('judul', [$judulAwal, $judulBaru])->delete();
        }
    }
}