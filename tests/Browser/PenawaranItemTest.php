<?php

namespace Tests\Browser;

use App\Models\Obat;
use App\Models\Penawaran;
use App\Models\PenawaranItem;
use App\Models\Stok;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PenawaranItemTest extends DuskTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed');
    }

    private function loginAsFaskes(Browser $browser): void
    {
        $browser->driver->manage()->deleteAllCookies();
        $browser->visit('/login')
            ->waitForText('Selamat datang kembali')
            ->type('email', 'ayu.nuraini@puskesmas.go.id')
            ->type('password', 'password123')
            ->select('role', 'faskes')
            ->press('Masuk')
            ->waitForLocation('/faskes/dashboard');
    }

    public function test_faskes_can_login_and_navigate_to_detail_item_page(): void
    {
        $user = User::where('email', 'ayu.nuraini@puskesmas.go.id')->firstOrFail();

        $penawaran = Penawaran::create([
            'faskes_id' => $user->faskes_id,
            'user_id' => $user->id,
            'judul' => 'Penawaran Dusk Navigasi ' . time(),
            'status' => Penawaran::STATUS_TERSEDIA,
            'catatan' => 'Pengujian navigasi detail item',
        ]);

        try {
            $this->browse(function (Browser $browser) use ($penawaran) {
                $this->loginAsFaskes($browser);

                $detailLink = "a[href='/penawaran/{$penawaran->id}/items']";

                $browser->visit('/penawaran')
                    ->waitForText('Penawaran Surplus Obat')
                    ->waitUntilMissingText('(Memuat...)')
                    ->waitForText($penawaran->judul)
                    ->waitFor($detailLink)
                    ->click($detailLink)
                    ->waitForLocation("/penawaran/{$penawaran->id}/items")
                    ->waitForText('Detail Item Obat Surplus')
                    ->assertPathIs("/penawaran/{$penawaran->id}/items")
                    ->assertSee($penawaran->judul)
                    ->assertSee('Tambah Item Obat');
            });
        } finally {
            $penawaran->delete();
        }
    }

    public function test_faskes_can_add_valid_penawaran_item(): void
    {
        $user = User::where('email', 'ayu.nuraini@puskesmas.go.id')->firstOrFail();
        $obat = Obat::orderBy('nama_obat')->firstOrFail();
        $expiryDate = Carbon::today()->addMonths(6)->format('Y-m-d');

        $stok = Stok::create([
            'faskes_id' => $user->faskes_id,
            'obat_id' => $obat->id,
            'jumlah' => 200,
            'tgl_kadaluwarsa' => $expiryDate,
            'no_batch' => 'DUSK-PBI10-' . time(),
        ]);

        $penawaran = Penawaran::create([
            'faskes_id' => $user->faskes_id,
            'user_id' => $user->id,
            'judul' => 'Penawaran Dusk Tambah Item ' . time(),
            'status' => Penawaran::STATUS_TERSEDIA,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($penawaran, $obat, $expiryDate) {
                $this->loginAsFaskes($browser);

                $browser->visit("/penawaran/{$penawaran->id}/items")
                    ->waitForText('Detail Item Obat Surplus')
                    ->waitUntilMissingText('(Memuat...)')
                    ->click('button[onclick="openAddModal()"]')
                    ->waitFor('#modal-add-item:not(.hidden)')
                    ->select('#add-obat-id', (string) $obat->id)
                    ->type('#add-jumlah', '50')
                    ->script("document.getElementById('add-tgl-kadaluwarsa').value = '{$expiryDate}';");

                $browser->click('#btn-submit-add')
                    ->waitForText('Item obat surplus berhasil ditambahkan')
                    ->waitFor('#items-table-body')
                    ->assertSeeIn('#items-table-body', $obat->nama_obat)
                    ->assertSeeIn('#items-table-body', '50');
            });
        } finally {
            PenawaranItem::where('penawaran_id', $penawaran->id)->delete();
            $penawaran->delete();
            $stok->delete();
        }
    }

    public function test_validation_error_shown_when_expiry_date_is_in_the_past(): void
    {
        $user = User::where('email', 'ayu.nuraini@puskesmas.go.id')->firstOrFail();
        $obat = Obat::orderBy('nama_obat')->firstOrFail();
        $pastDate = Carbon::yesterday()->format('Y-m-d');

        $penawaran = Penawaran::create([
            'faskes_id' => $user->faskes_id,
            'user_id' => $user->id,
            'judul' => 'Penawaran Dusk Validasi Expired ' . time(),
            'status' => Penawaran::STATUS_TERSEDIA,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($penawaran, $obat, $pastDate) {
                $this->loginAsFaskes($browser);

                $browser->visit("/penawaran/{$penawaran->id}/items")
                    ->waitForText('Detail Item Obat Surplus')
                    ->waitUntilMissingText('(Memuat...)')
                    ->click('button[onclick="openAddModal()"]')
                    ->waitFor('#modal-add-item:not(.hidden)')
                    ->select('#add-obat-id', (string) $obat->id)
                    ->type('#add-jumlah', '15')
                    ->script("document.getElementById('add-tgl-kadaluwarsa').value = '{$pastDate}';");

                $browser->click('#btn-submit-add')
                    ->waitFor('#add-form-error:not(.hidden)')
                    ->assertSeeIn('#add-form-error', 'Tanggal kedaluwarsa tidak boleh di masa lalu');
            });
        } finally {
            $penawaran->delete();
        }
    }

    public function test_faskes_can_edit_and_delete_penawaran_item(): void
    {
        $user = User::where('email', 'ayu.nuraini@puskesmas.go.id')->firstOrFail();
        $obat = Obat::orderBy('nama_obat')->firstOrFail();
        $expiryDate = Carbon::today()->addMonths(8)->format('Y-m-d');

        $stok = Stok::create([
            'faskes_id' => $user->faskes_id,
            'obat_id' => $obat->id,
            'jumlah' => 150,
            'tgl_kadaluwarsa' => $expiryDate,
            'no_batch' => 'DUSK-EDIT-' . time(),
        ]);

        $penawaran = Penawaran::create([
            'faskes_id' => $user->faskes_id,
            'user_id' => $user->id,
            'judul' => 'Penawaran Dusk Edit Hapus ' . time(),
            'status' => Penawaran::STATUS_TERSEDIA,
        ]);

        $item = PenawaranItem::create([
            'penawaran_id' => $penawaran->id,
            'obat_id' => $obat->id,
            'stok_id' => $stok->id,
            'jumlah' => 20,
            'tgl_kadaluwarsa' => $expiryDate,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($penawaran, $item, $obat) {
                $this->loginAsFaskes($browser);

                $editBtn = "button[onclick=\"openEditModal({$item->id})\"]";
                $deleteBtn = "button[onclick=\"openDeleteModal({$item->id})\"]";

                // Edit item
                $browser->visit("/penawaran/{$penawaran->id}/items")
                    ->waitForText('Detail Item Obat Surplus')
                    ->waitUntilMissingText('(Memuat...)')
                    ->waitFor($editBtn)
                    ->click($editBtn)
                    ->waitFor('#modal-edit-item:not(.hidden)')
                    ->clear('#edit-jumlah')
                    ->type('#edit-jumlah', '45')
                    ->click('#btn-submit-edit')
                    ->waitForText('Detail item obat surplus berhasil diperbarui')
                    ->assertSeeIn('#items-table-body', '45');

                // Hapus item
                $browser->waitFor($deleteBtn)
                    ->click($deleteBtn)
                    ->waitFor('#modal-delete-item:not(.hidden)')
                    ->click('#btn-submit-delete')
                    ->waitForText('Detail item obat surplus berhasil dihapus')
                    ->waitUntilMissingText($obat->nama_obat)
                    ->assertSee('Belum ada item obat surplus');
            });
        } finally {
            PenawaranItem::where('penawaran_id', $penawaran->id)->delete();
            $penawaran->delete();
            $stok->delete();
        }
    }
}
