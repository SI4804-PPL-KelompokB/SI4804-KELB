<?php

namespace Tests\Feature;

use App\Models\DrugCategory;
use App\Models\Faskes;
use App\Models\Kendaraan;
use App\Models\LogAktivitas;
use App\Models\Obat;
use App\Models\Permintaan;
use App\Models\Stok;
use App\Models\Urgensi;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FaskesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $dinkes;
    private User $faskesUser;
    private User $penyedia;
    private Wilayah $wilayahUtara;
    private Wilayah $wilayahSelatan;
    private Faskes $faskesUtama;

    protected function setUp(): void
    {
        parent::setUp();

        $this->wilayahUtara = Wilayah::create([
            'nama_wilayah' => 'Bandung Utara',
            'deskripsi'    => 'Zona utara',
        ]);

        $this->wilayahSelatan = Wilayah::create([
            'nama_wilayah' => 'Bandung Selatan',
            'deskripsi'    => 'Zona selatan',
        ]);

        $this->faskesUtama = Faskes::create([
            'nama_faskes' => 'Puskesmas Cibeunying',
            'jenis'       => 'Puskesmas',
            'alamat'      => 'Jl. Cibeunying No. 10',
            'kota'        => 'Kota Bandung',
            'telepon'     => '022-7201111',
            'wilayah_id'  => $this->wilayahUtara->id,
            'latitude'    => -6.9025,
            'longitude'   => 107.6188,
        ]);

        $this->admin = User::create([
            'name'      => 'Admin MedStock',
            'email'     => 'admin@medstock.id',
            'password'  => Hash::make('password123'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $this->dinkes = User::create([
            'name'      => 'Dr. Hendra Gunawan',
            'email'     => 'dinkes@bandung.go.id',
            'password'  => Hash::make('password123'),
            'role'      => 'dinkes',
            'is_active' => true,
        ]);

        $this->faskesUser = User::create([
            'name'      => 'Ayu Nuraini',
            'email'     => 'ayu@puskesmas.go.id',
            'password'  => Hash::make('password123'),
            'role'      => 'faskes',
            'faskes_id' => $this->faskesUtama->id,
            'is_active' => true,
        ]);

        $this->penyedia = User::create([
            'name'      => 'Budi Santoso',
            'email'     => 'penyedia@farmasikota.id',
            'password'  => Hash::make('password123'),
            'role'      => 'penyedia',
            'faskes_id' => $this->faskesUtama->id,
            'is_active' => true,
        ]);
    }

    #[Test]
    public function web_and_api_index_filter_by_keyword_jenis_and_wilayah(): void
    {
        $rsSelatan = Faskes::create([
            'nama_faskes' => 'RSUD Bandung Kidul',
            'jenis'       => 'Rumah Sakit',
            'kota'        => 'Kota Bandung',
            'wilayah_id'  => $this->wilayahSelatan->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('faskes.index', ['q' => 'Kidul', 'jenis' => 'Rumah Sakit', 'wilayah_id' => $this->wilayahSelatan->id]))
            ->assertStatus(200)
            ->assertSee($rsSelatan->nama_faskes)
            ->assertDontSee($this->faskesUtama->nama_faskes);

        $this->actingAs($this->faskesUser)
            ->getJson('/api/faskes?jenis=Puskesmas&wilayah_id=' . $this->wilayahUtara->id)
            ->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->faskesUtama->id);
    }

    #[Test]
    public function api_crud_faskes_and_activity_logging_work(): void
    {
        $createRes = $this->actingAs($this->admin)->postJson('/api/faskes', [
            'nama_faskes' => 'Klinik Pratama Dago',
            'jenis'       => 'Klinik',
            'alamat'      => 'Jl. Ir. H. Djuanda No. 88',
            'kota'        => 'Kota Bandung',
            'telepon'     => '022-2501234',
            'wilayah_id'  => $this->wilayahUtara->id,
            'latitude'    => -6.8851,
            'longitude'   => 107.6135,
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.nama_faskes', 'Klinik Pratama Dago')
            ->assertJsonPath('data.wilayah.id', $this->wilayahUtara->id);

        $faskesId = $createRes->json('data.id');

        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas'     => 'TAMBAH_FASKES',
            'tabel_terkait' => 'faskes',
            'id_referensi'  => $faskesId,
            'user_id'       => $this->admin->id,
        ]);

        $this->actingAs($this->penyedia)
            ->getJson("/api/faskes/{$faskesId}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $faskesId);

        $this->actingAs($this->dinkes)->putJson("/api/faskes/{$faskesId}", [
            'nama_faskes' => 'Klinik Utama Dago',
            'jenis'       => 'Klinik',
            'wilayah_id'  => $this->wilayahSelatan->id,
            'latitude'    => -6.9175,
            'longitude'   => 107.6191,
        ])->assertStatus(200)
            ->assertJsonPath('data.nama_faskes', 'Klinik Utama Dago');

        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas'     => 'UPDATE_FASKES',
            'tabel_terkait' => 'faskes',
            'id_referensi'  => $faskesId,
            'user_id'       => $this->dinkes->id,
        ]);

        $this->actingAs($this->admin)
            ->deleteJson("/api/faskes/{$faskesId}")
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseMissing('faskes', ['id' => $faskesId]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas'     => 'HAPUS_FASKES',
            'tabel_terkait' => 'faskes',
            'id_referensi'  => $faskesId,
        ]);
    }

    #[Test]
    public function web_crud_faskes_records_activity_logs(): void
    {
        $this->actingAs($this->admin)->post(route('faskes.store'), [
            'nama_faskes' => 'Gudang Farmasi Selatan',
            'jenis'       => 'Gudang Farmasi',
            'wilayah_id'  => $this->wilayahSelatan->id,
            'latitude'    => -6.95,
            'longitude'   => 107.62,
        ])->assertRedirect(route('faskes.index'))->assertSessionHas('success');

        $created = Faskes::where('nama_faskes', 'Gudang Farmasi Selatan')->firstOrFail();

        $this->actingAs($this->admin)->put(route('faskes.update', $created), [
            'nama_faskes' => 'Gudang Farmasi Selatan Baru',
            'jenis'       => 'Gudang Farmasi',
            'wilayah_id'  => $this->wilayahSelatan->id,
        ])->assertRedirect(route('faskes.index'))->assertSessionHas('success');

        $this->actingAs($this->admin)->delete(route('faskes.destroy', $created))
            ->assertRedirect(route('faskes.index'))
            ->assertSessionHas('success');

        $this->assertSame(3, LogAktivitas::where('tabel_terkait', 'faskes')->count());
    }

    #[Test]
    public function api_and_web_validate_wilayah_and_coordinates(): void
    {
        $this->actingAs($this->admin)->postJson('/api/faskes', [
            'nama_faskes' => 'Faskes Invalid',
            'jenis'       => 'Puskesmas',
            'wilayah_id'  => 999999,
            'latitude'    => 95.5,
            'longitude'   => -200.1,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['wilayah_id', 'latitude', 'longitude']);

        $this->actingAs($this->admin)->post(route('faskes.store'), [
            'nama_faskes' => 'Faskes Koordinat Teks',
            'jenis'       => 'Klinik',
            'latitude'    => 'bukan-angka',
            'longitude'   => 'abc',
        ])->assertSessionHasErrors(['latitude', 'longitude']);

        $this->actingAs($this->faskesUser)->postJson('/api/faskes', [
            'nama_faskes' => 'Unauthorized',
            'jenis'       => 'Klinik',
        ])->assertStatus(403);
    }

    #[Test]
    public function destroy_rejects_faskes_referenced_by_users_permintaan_kendaraan_or_stok(): void
    {
        // 1. Masih memiliki users
        $this->actingAs($this->admin)
            ->deleteJson("/api/faskes/{$this->faskesUtama->id}")
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        // 2. Masih memiliki permintaan darurat
        $faskesPermintaan = Faskes::create(['nama_faskes' => 'Faskes Permintaan', 'jenis' => 'Puskesmas']);
        $urgensi = Urgensi::create(['nama_level' => 'Darurat', 'batas_waktu_jam' => 2]);
        Permintaan::create([
            'faskes_id'  => $faskesPermintaan->id,
            'urgensi_id' => $urgensi->id,
            'user_id'    => $this->faskesUser->id,
            'status'     => 'diajukan',
        ]);

        $this->actingAs($this->admin)
            ->deleteJson("/api/faskes/{$faskesPermintaan->id}")
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->actingAs($this->admin)
            ->delete(route('faskes.destroy', $faskesPermintaan))
            ->assertRedirect(route('faskes.index'))
            ->assertSessionHas('error');

        // 3. Masih memiliki kendaraan
        $faskesKendaraan = Faskes::create(['nama_faskes' => 'Faskes Kendaraan', 'jenis' => 'Gudang Farmasi']);
        Kendaraan::create([
            'faskes_id'       => $faskesKendaraan->id,
            'nama_kurir'      => 'Kurir Test',
            'jenis_kendaraan' => 'Ambulans',
            'plat_nomor'      => 'D 8888 MED',
            'status'          => 'aktif',
        ]);

        $this->actingAs($this->admin)
            ->deleteJson("/api/faskes/{$faskesKendaraan->id}")
            ->assertStatus(422);

        $this->actingAs($this->admin)
            ->delete(route('faskes.destroy', $faskesKendaraan))
            ->assertRedirect(route('faskes.index'))
            ->assertSessionHas('error');

        // 4. Masih memiliki stok
        $faskesStok = Faskes::create(['nama_faskes' => 'Faskes Stok', 'jenis' => 'Rumah Sakit']);
        $kat = DrugCategory::create(['name' => 'Antibiotik']);
        $obat = Obat::create([
            'kategori_id' => $kat->id,
            'nama_obat'   => 'Amoksisilin 500mg',
            'satuan'      => 'Kaplet',
        ]);
        Stok::create([
            'faskes_id'       => $faskesStok->id,
            'obat_id'         => $obat->id,
            'jumlah'          => 50,
            'tgl_kadaluwarsa' => now()->addMonths(6)->toDateString(),
            'no_batch'        => 'AMX-2026-01',
        ]);

        $this->actingAs($this->admin)
            ->deleteJson("/api/faskes/{$faskesStok->id}")
            ->assertStatus(422);

        $this->actingAs($this->admin)
            ->delete(route('faskes.destroy', $faskesStok))
            ->assertRedirect(route('faskes.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('faskes', ['id' => $faskesPermintaan->id]);
        $this->assertDatabaseHas('faskes', ['id' => $faskesKendaraan->id]);
        $this->assertDatabaseHas('faskes', ['id' => $faskesStok->id]);
    }
}
