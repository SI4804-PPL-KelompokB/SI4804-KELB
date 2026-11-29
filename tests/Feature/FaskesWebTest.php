<?php

namespace Tests\Feature;

use App\Models\Faskes;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * PBI-02: Feature tests untuk Web CRUD Fasilitas Kesehatan.
 *
 * Mencakup:
 *  - assertStatus      : halaman index, store, update, destroy
 *  - assertRedirect    : redirect setelah store/update/destroy
 *  - assertSessionHas  : flash success/error
 *  - assertSessionHasErrors : validasi gagal
 *  - assertViewHas     : data yang dikirim ke view
 */
class FaskesWebTest extends TestCase
{
    use RefreshDatabase;

    // ── Test Users ───────────────────────────────────────────────
    private User $admin;

    private User $dinkes;

    private User $faskesUser;

    private User $penyedia;

    private Faskes $faskesEntity;

    private Wilayah $wilayah;

    protected function setUp(): void
    {
        parent::setUp();

        // Buat wilayah untuk dropdown
        $this->wilayah = Wilayah::create([
            'nama_wilayah' => 'Wilayah Bandung Utara',
            'deskripsi'    => 'Zona faskes bagian utara.',
        ]);

        // Buat faskes entity untuk user faskes & penyedia
        $this->faskesEntity = Faskes::create([
            'nama_faskes' => 'Puskesmas Sukamaju',
            'jenis'       => 'Puskesmas',
            'alamat'      => 'Jl. Sukamaju No. 18',
            'kota'        => 'Kota Bandung',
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
            'faskes_id' => $this->faskesEntity->id,
            'is_active' => true,
        ]);

        $this->penyedia = User::create([
            'name'      => 'Budi Santoso',
            'email'     => 'penyedia@farmasikota.id',
            'password'  => Hash::make('password123'),
            'role'      => 'penyedia',
            'faskes_id' => $this->faskesEntity->id,
            'is_active' => true,
        ]);
    }

    // ══════════════════════════════════════════════════════════════
    // GET /faskes — INDEX
    // ══════════════════════════════════════════════════════════════

    #[Test]
    public function guest_cannot_access_faskes_index(): void
    {
        $response = $this->get(route('faskes.index'));

        $response->assertRedirect(route('login'));
    }

    #[Test]
    public function admin_can_view_faskes_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('faskes.index'));

        $response->assertStatus(200);
        $response->assertViewIs('faskes.index');
        $response->assertViewHas('faskes');
        $response->assertViewHas('wilayah');
        $response->assertViewHas('canManage', true);
    }

    #[Test]
    public function dinkes_can_view_faskes_index(): void
    {
        $response = $this->actingAs($this->dinkes)->get(route('faskes.index'));

        $response->assertStatus(200);
        $response->assertViewHas('canManage', true);
    }

    #[Test]
    public function faskes_role_can_view_faskes_index_readonly(): void
    {
        $response = $this->actingAs($this->faskesUser)->get(route('faskes.index'));

        $response->assertStatus(200);
        $response->assertViewHas('canManage', false);
    }

    #[Test]
    public function penyedia_role_can_view_faskes_index_readonly(): void
    {
        $response = $this->actingAs($this->penyedia)->get(route('faskes.index'));

        $response->assertStatus(200);
        $response->assertViewHas('canManage', false);
    }

    #[Test]
    public function faskes_index_includes_existing_data(): void
    {
        $faskes2 = Faskes::create([
            'nama_faskes' => 'RS Hasan Sadikin',
            'jenis'       => 'Rumah Sakit',
            'kota'        => 'Kota Bandung',
        ]);

        $response = $this->actingAs($this->admin)->get(route('faskes.index'));

        $response->assertStatus(200);
        $response->assertSee('RS Hasan Sadikin');
        $response->assertSee('Puskesmas Sukamaju');
    }

    // ══════════════════════════════════════════════════════════════
    // POST /faskes — STORE
    // ══════════════════════════════════════════════════════════════

    #[Test]
    public function admin_can_store_faskes(): void
    {
        $data = [
            'nama_faskes' => 'Klinik Sehat Sentosa',
            'jenis'       => 'Klinik',
            'alamat'      => 'Jl. Sehat No. 10',
            'kota'        => 'Kota Bandung',
            'telepon'     => '022-1234567',
            'wilayah_id'  => $this->wilayah->id,
        ];

        $response = $this->actingAs($this->admin)->post(route('faskes.store'), $data);

        $response->assertRedirect(route('faskes.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('faskes', [
            'nama_faskes' => 'Klinik Sehat Sentosa',
            'jenis'       => 'Klinik',
        ]);
    }

    #[Test]
    public function dinkes_can_store_faskes(): void
    {
        $response = $this->actingAs($this->dinkes)->post(route('faskes.store'), [
            'nama_faskes' => 'Puskesmas Dinkes Baru',
            'jenis'       => 'Puskesmas',
            'kota'        => 'Kota Bandung',
        ]);

        $response->assertRedirect(route('faskes.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('faskes', ['nama_faskes' => 'Puskesmas Dinkes Baru']);
    }

    #[Test]
    public function faskes_role_cannot_store_faskes(): void
    {
        $response = $this->actingAs($this->faskesUser)->post(route('faskes.store'), [
            'nama_faskes' => 'Faskes Tidak Sah',
            'jenis'       => 'Klinik',
        ]);

        // Role faskes → redirect ke faskes.dashboard karena blocked by middleware
        $response->assertRedirect(route('faskes.dashboard'));
    }

    #[Test]
    public function store_faskes_fails_with_missing_nama_faskes(): void
    {
        $response = $this->actingAs($this->admin)->post(route('faskes.store'), [
            'jenis' => 'Klinik',
        ]);

        $response->assertSessionHasErrors('nama_faskes');
    }

    #[Test]
    public function store_faskes_fails_with_missing_jenis(): void
    {
        $response = $this->actingAs($this->admin)->post(route('faskes.store'), [
            'nama_faskes' => 'Faskes Tanpa Jenis',
        ]);

        $response->assertSessionHasErrors('jenis');
    }

    #[Test]
    public function store_faskes_fails_with_invalid_jenis(): void
    {
        $response = $this->actingAs($this->admin)->post(route('faskes.store'), [
            'nama_faskes' => 'Faskes Jenis Salah',
            'jenis'       => 'Apotek',
        ]);

        $response->assertSessionHasErrors('jenis');
    }

    #[Test]
    public function store_faskes_fails_with_nonexistent_wilayah(): void
    {
        $response = $this->actingAs($this->admin)->post(route('faskes.store'), [
            'nama_faskes' => 'Faskes Wilayah Palsu',
            'jenis'       => 'Klinik',
            'wilayah_id'  => 99999,
        ]);

        $response->assertSessionHasErrors('wilayah_id');
    }

    #[Test]
    public function store_faskes_without_optional_fields_succeeds(): void
    {
        $response = $this->actingAs($this->admin)->post(route('faskes.store'), [
            'nama_faskes' => 'Faskes Minimal',
            'jenis'       => 'Gudang Farmasi',
        ]);

        $response->assertRedirect(route('faskes.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('faskes', [
            'nama_faskes' => 'Faskes Minimal',
            'jenis'       => 'Gudang Farmasi',
        ]);
    }

    // ══════════════════════════════════════════════════════════════
    // PUT /faskes/{faskes} — UPDATE
    // ══════════════════════════════════════════════════════════════

    #[Test]
    public function admin_can_update_faskes(): void
    {
        $response = $this->actingAs($this->admin)->put(
            route('faskes.update', $this->faskesEntity),
            [
                'nama_faskes' => 'Puskesmas Sukamaju Updated',
                'jenis'       => 'Puskesmas',
                'kota'        => 'Kota Bandung',
                'wilayah_id'  => $this->wilayah->id,
            ]
        );

        $response->assertRedirect(route('faskes.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('faskes', [
            'id'          => $this->faskesEntity->id,
            'nama_faskes' => 'Puskesmas Sukamaju Updated',
            'wilayah_id'  => $this->wilayah->id,
        ]);
    }

    #[Test]
    public function dinkes_can_update_faskes(): void
    {
        $response = $this->actingAs($this->dinkes)->put(
            route('faskes.update', $this->faskesEntity),
            [
                'nama_faskes' => 'Puskesmas Edit Dinkes',
                'jenis'       => 'Puskesmas',
            ]
        );

        $response->assertRedirect(route('faskes.index'));
        $response->assertSessionHas('success');
    }

    #[Test]
    public function faskes_role_cannot_update_faskes(): void
    {
        $response = $this->actingAs($this->faskesUser)->put(
            route('faskes.update', $this->faskesEntity),
            [
                'nama_faskes' => 'Hacked Name',
                'jenis'       => 'Klinik',
            ]
        );

        $response->assertRedirect(route('faskes.dashboard'));
        $this->assertDatabaseMissing('faskes', ['nama_faskes' => 'Hacked Name']);
    }

    #[Test]
    public function update_faskes_fails_with_missing_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->put(
            route('faskes.update', $this->faskesEntity),
            []
        );

        $response->assertSessionHasErrors(['nama_faskes', 'jenis']);
    }

    // ══════════════════════════════════════════════════════════════
    // DELETE /faskes/{faskes} — DESTROY
    // ══════════════════════════════════════════════════════════════

    #[Test]
    public function admin_can_delete_faskes_without_users(): void
    {
        $faskesKosong = Faskes::create([
            'nama_faskes' => 'Faskes Kosong',
            'jenis'       => 'Klinik',
        ]);

        $response = $this->actingAs($this->admin)->delete(
            route('faskes.destroy', $faskesKosong)
        );

        $response->assertRedirect(route('faskes.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('faskes', ['id' => $faskesKosong->id]);
    }

    #[Test]
    public function admin_cannot_delete_faskes_with_users(): void
    {
        // faskesEntity sudah memiliki faskesUser & penyedia terdaftar
        $response = $this->actingAs($this->admin)->delete(
            route('faskes.destroy', $this->faskesEntity)
        );

        $response->assertRedirect(route('faskes.index'));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('faskes', ['id' => $this->faskesEntity->id]);
    }

    #[Test]
    public function faskes_role_cannot_delete_faskes(): void
    {
        $faskesKosong = Faskes::create([
            'nama_faskes' => 'Target Delete',
            'jenis'       => 'Klinik',
        ]);

        $response = $this->actingAs($this->faskesUser)->delete(
            route('faskes.destroy', $faskesKosong)
        );

        $response->assertRedirect(route('faskes.dashboard'));
        $this->assertDatabaseHas('faskes', ['id' => $faskesKosong->id]);
    }

    #[Test]
    public function dinkes_can_delete_faskes_without_users(): void
    {
        $faskesKosong = Faskes::create([
            'nama_faskes' => 'Faskes Kosong Dinkes',
            'jenis'       => 'Gudang Farmasi',
        ]);

        $response = $this->actingAs($this->dinkes)->delete(
            route('faskes.destroy', $faskesKosong)
        );

        $response->assertRedirect(route('faskes.index'));
        $response->assertSessionHas('success');
    }
}
