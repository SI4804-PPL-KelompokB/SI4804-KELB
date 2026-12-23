<?php

namespace Tests\Browser;

use App\Models\DrugCategory;
use App\Models\Faskes;
use App\Models\Obat;
use App\Models\Penawaran;
use App\Models\PenawaranItem;
use App\Models\Permintaan;
use App\Models\PermintaanItem;
use App\Models\Stok;
use App\Models\Urgensi;
use App\Models\User;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class RekomendasiDistribusiTest extends DuskTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed');
    }

    private function loginAsDinkes(Browser $browser): void
    {
        $browser->driver->manage()->deleteAllCookies();
        $browser->visit('/login')
            ->waitForText('Selamat datang kembali', 10)
            ->waitFor('input[name="email"]', 10)
            ->script(
                "const emailEl = document.querySelector('input[name=\"email\"]');" .
                "const passEl = document.querySelector('input[name=\"password\"]');" .
                "emailEl.value = 'dinkes@bandung.go.id';" .
                "passEl.value = 'password123';" .
                "document.querySelector('form').submit();"
            );

        $browser->waitForLocation('/dinkes/dashboard', 10);
    }

    private function buatFixtureDasar(string $suffix): array
    {
        $dinkes = User::where('email', 'dinkes@bandung.go.id')->firstOrFail();

        $wilayah = Wilayah::create([
            'nama_wilayah' => "Zona Dusk PBI12 {$suffix}",
            'deskripsi' => 'Wilayah uji Dusk PBI-12',
        ]);

        $faskesPeminta = Faskes::create([
            'nama_faskes' => "RS Peminta Dusk {$suffix}",
            'jenis' => 'Rumah Sakit',
            'alamat' => 'Jl. Peminta No. 1',
            'kota' => 'Kota Bandung',
            'telepon' => '022100001',
            'wilayah_id' => $wilayah->id,
        ]);

        $faskesPenyedia = Faskes::create([
            'nama_faskes' => "Puskesmas Penyedia Dusk {$suffix}",
            'jenis' => 'Puskesmas',
            'alamat' => 'Jl. Penyedia No. 2',
            'kota' => 'Kota Bandung',
            'telepon' => '022100002',
            'wilayah_id' => $wilayah->id,
        ]);

        $urgensi = Urgensi::create([
            'nama_level' => "Kritis Dusk {$suffix}",
            'batas_waktu_jam' => 2,
        ]);

        $kategori = DrugCategory::first() ?? DrugCategory::create([
            'name' => "Kategori Dusk {$suffix}",
            'description' => 'Kategori pengujian Dusk',
        ]);

        $obat = Obat::create([
            'kategori_id' => $kategori->id,
            'nama_obat' => "Obat Dusk PBI12 {$suffix}",
            'satuan' => 'Box',
            'komposisi' => 'Komposisi Uji',
        ]);

        $permintaan = Permintaan::create([
            'faskes_id' => $faskesPeminta->id,
            'urgensi_id' => $urgensi->id,
            'user_id' => $dinkes->id,
            'status' => Permintaan::STATUS_DIAJUKAN,
            'catatan' => "Permintaan Dusk {$suffix}",
        ]);

        $permintaanItem = PermintaanItem::create([
            'permintaan_id' => $permintaan->id,
            'nama_obat' => $obat->nama_obat,
            'satuan' => 'Box',
            'qty' => 20,
        ]);

        $penawaran = Penawaran::create([
            'faskes_id' => $faskesPenyedia->id,
            'user_id' => $dinkes->id,
            'judul' => "Penawaran Dusk {$suffix}",
            'status' => Penawaran::STATUS_TERSEDIA,
        ]);

        return compact(
            'wilayah',
            'faskesPeminta',
            'faskesPenyedia',
            'urgensi',
            'obat',
            'permintaan',
            'permintaanItem',
            'penawaran'
        );
    }

    private function hapusFixture(array $fixture, array $penawaranItems = [], array $stoks = []): void
    {
        foreach ($penawaranItems as $item) {
            $item?->delete();
        }
        $fixture['penawaran']?->delete();
        foreach ($stoks as $stok) {
            $stok?->delete();
        }
        $fixture['permintaanItem']?->delete();
        $fixture['permintaan']?->delete();
        $fixture['obat']?->delete();
        $fixture['urgensi']?->delete();
        $fixture['faskesPenyedia']?->delete();
        $fixture['faskesPeminta']?->delete();
        $fixture['wilayah']?->delete();
    }

    public function test_dinkes_sees_matching_candidate_and_summary_stats(): void
    {
        $suffix = (string) hrtime(true);
        $fixture = $this->buatFixtureDasar($suffix);
        $expiryDate = Carbon::today()->addDays(45)->toDateString();

        $stok = Stok::create([
            'faskes_id' => $fixture['faskesPenyedia']->id,
            'obat_id' => $fixture['obat']->id,
            'jumlah' => 50,
            'tgl_kadaluwarsa' => $expiryDate,
            'no_batch' => "BATCH-MATCH-{$suffix}",
        ]);

        $penawaranItem = PenawaranItem::create([
            'penawaran_id' => $fixture['penawaran']->id,
            'obat_id' => $fixture['obat']->id,
            'stok_id' => $stok->id,
            'jumlah' => 40,
            'tgl_kadaluwarsa' => $expiryDate,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($fixture) {
                $this->loginAsDinkes($browser);

                $browser->visit('/rekomendasi-distribusi')
                    ->waitForText('Rekomendasi Distribusi Obat', 10)
                    ->waitUntilMissingText('(Memuat...)', 10)
                    ->waitForTextIn('#matching-container', $fixture['faskesPenyedia']->nama_faskes, 10)
                    ->assertSeeIn('#matching-container', $fixture['faskesPeminta']->nama_faskes)
                    ->assertSeeIn('#matching-container', $fixture['obat']->nama_obat);

                $totalPermintaan = (int) $browser->text('#stat-total-permintaan');
                $totalKandidat = (int) $browser->text('#stat-total-kandidat');

                $this->assertGreaterThanOrEqual(1, $totalPermintaan);
                $this->assertGreaterThanOrEqual(1, $totalKandidat);
            });
        } finally {
            $this->hapusFixture($fixture, [$penawaranItem], [$stok]);
        }
    }

    public function test_filter_search_and_reset_on_rekomendasi_page(): void
    {
        $suffix = (string) hrtime(true);
        $fixture = $this->buatFixtureDasar($suffix);
        $expiryDate = Carbon::today()->addDays(60)->toDateString();

        $stok = Stok::create([
            'faskes_id' => $fixture['faskesPenyedia']->id,
            'obat_id' => $fixture['obat']->id,
            'jumlah' => 50,
            'tgl_kadaluwarsa' => $expiryDate,
            'no_batch' => "BATCH-FILTER-{$suffix}",
        ]);

        $penawaranItem = PenawaranItem::create([
            'penawaran_id' => $fixture['penawaran']->id,
            'obat_id' => $fixture['obat']->id,
            'stok_id' => $stok->id,
            'jumlah' => 30,
            'tgl_kadaluwarsa' => $expiryDate,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($fixture, $suffix) {
                $this->loginAsDinkes($browser);

                $browser->visit('/rekomendasi-distribusi')
                    ->waitForText('Rekomendasi Distribusi Obat', 10)
                    ->waitUntilMissingText('(Memuat...)', 10)
                    ->script(
                        "document.getElementById('filter-urgensi').value = " . json_encode((string) $fixture['urgensi']->id) . ";" .
                        "document.getElementById('filter-wilayah').value = " . json_encode((string) $fixture['wilayah']->id) . ";" .
                        "document.getElementById('filter-search').value = " . json_encode($fixture['obat']->nama_obat) . ";" .
                        "Array.from(document.querySelectorAll('button')).find(b => b.textContent.trim() === 'Terapkan Filter').click();"
                    );

                $browser->waitForTextIn('#matching-count-badge', '(1 permintaan)', 10)
                    ->assertSeeIn('#matching-container', $fixture['faskesPeminta']->nama_faskes)
                    ->assertSeeIn('#matching-container', $fixture['faskesPenyedia']->nama_faskes);

                // Pencarian yang tidak cocok
                $browser->script(
                    "document.getElementById('filter-search').value = 'TIDAK_ADA_DATA_{$suffix}';" .
                    "Array.from(document.querySelectorAll('button')).find(b => b.textContent.trim() === 'Terapkan Filter').click();"
                );

                $browser->waitForTextIn('#matching-container', 'Tidak ada permintaan darurat aktif yang sesuai dengan filter.', 10);

                // Reset filter
                $browser->script("Array.from(document.querySelectorAll('button')).find(b => b.textContent.trim() === 'Reset').click();");

                $browser->waitUntil(
                    "document.getElementById('filter-urgensi').value === '' && document.getElementById('filter-wilayah').value === '' && document.getElementById('filter-search').value === ''",
                    10
                );
                $browser->waitForTextIn('#matching-container', $fixture['faskesPeminta']->nama_faskes, 10);
            });
        } finally {
            $this->hapusFixture($fixture, [$penawaranItem], [$stok]);
        }
    }

    public function test_refresh_matching_button_works_without_error(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsDinkes($browser);

            $browser->visit('/rekomendasi-distribusi')
                ->waitForText('Rekomendasi Distribusi Obat', 10)
                ->waitUntilMissingText('(Memuat...)', 10)
                ->script("Array.from(document.querySelectorAll('button')).find(b => b.textContent.includes('Perbarui Pencocokan')).click();");

            $browser->waitUntilMissingText('(Memuat...)', 10)
                ->assertDontSee('Terjadi kesalahan jaringan saat memuat pencocokan.')
                ->assertDontSee('Gagal memuat pencocokan.')
                ->assertSee('Hasil Pencocokan Permintaan & Stok Surplus');
        });
    }

    public function test_expired_stock_excluded_and_fefo_orders_nearest_expiry_first(): void
    {
        $suffix = (string) hrtime(true);
        $fixture = $this->buatFixtureDasar($suffix);

        $expiredDate = Carbon::today()->subDays(5)->toDateString();
        $nearDate = Carbon::today()->addDays(15)->toDateString();
        $farDate = Carbon::today()->addDays(250)->toDateString();

        $stokExpired = Stok::create([
            'faskes_id' => $fixture['faskesPenyedia']->id,
            'obat_id' => $fixture['obat']->id,
            'jumlah' => 100,
            'tgl_kadaluwarsa' => $expiredDate,
            'no_batch' => "BATCH-EXP-{$suffix}",
        ]);
        $itemExpired = PenawaranItem::create([
            'penawaran_id' => $fixture['penawaran']->id,
            'obat_id' => $fixture['obat']->id,
            'stok_id' => $stokExpired->id,
            'jumlah' => 100,
            'tgl_kadaluwarsa' => $expiredDate,
        ]);

        $stokFar = Stok::create([
            'faskes_id' => $fixture['faskesPenyedia']->id,
            'obat_id' => $fixture['obat']->id,
            'jumlah' => 40,
            'tgl_kadaluwarsa' => $farDate,
            'no_batch' => "BATCH-FAR-{$suffix}",
        ]);
        $itemFar = PenawaranItem::create([
            'penawaran_id' => $fixture['penawaran']->id,
            'obat_id' => $fixture['obat']->id,
            'stok_id' => $stokFar->id,
            'jumlah' => 40,
            'tgl_kadaluwarsa' => $farDate,
        ]);

        $stokNear = Stok::create([
            'faskes_id' => $fixture['faskesPenyedia']->id,
            'obat_id' => $fixture['obat']->id,
            'jumlah' => 40,
            'tgl_kadaluwarsa' => $nearDate,
            'no_batch' => "BATCH-NEAR-{$suffix}",
        ]);
        $itemNear = PenawaranItem::create([
            'penawaran_id' => $fixture['penawaran']->id,
            'obat_id' => $fixture['obat']->id,
            'stok_id' => $stokNear->id,
            'jumlah' => 40,
            'tgl_kadaluwarsa' => $nearDate,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($fixture, $expiredDate, $nearDate, $farDate) {
                $this->loginAsDinkes($browser);

                $browser->visit('/rekomendasi-distribusi')
                    ->waitForText('Rekomendasi Distribusi Obat', 10)
                    ->waitUntilMissingText('(Memuat...)', 10)
                    ->script(
                        "document.getElementById('filter-search').value = " . json_encode($fixture['obat']->nama_obat) . ";" .
                        "muatSemuaData();"
                    );

                $browser->waitForTextIn('#matching-container', $nearDate, 10)
                    ->assertSeeIn('#matching-container', $farDate)
                    ->assertDontSeeIn('#matching-container', $expiredDate);

                $html = (string) ($browser->script("return document.getElementById('matching-container').innerText;")[0] ?? '');
                $posNear = strpos($html, $nearDate);
                $posFar = strpos($html, $farDate);

                $this->assertNotFalse($posNear);
                $this->assertNotFalse($posFar);
                $this->assertLessThan($posFar, $posNear, 'Kandidat dengan tanggal kedaluwarsa lebih dekat (FEFO) harus tampil lebih dulu.');
            });
        } finally {
            $this->hapusFixture($fixture, [$itemExpired, $itemFar, $itemNear], [$stokExpired, $stokFar, $stokNear]);
        }
    }
}
