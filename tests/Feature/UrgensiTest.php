<?php

namespace Tests\Feature;

use App\Models\Faskes;
use App\Models\Permintaan;
use App\Models\Urgensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UrgensiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $dinkes;

    private User $faskes;

    private User $penyedia;

    private Faskes $faskesEntity;

    protected function setUp(): void
    {
        parent::setUp();

        $this->faskesEntity = Faskes::create([
            'nama_faskes' => 'Puskesmas Sukamaju',
            'jenis' => 'Puskesmas',
            'alamat' => 'Jl. Sukamaju No. 18',
            'kota' => 'Kota Bandung',
        ]);

        $this->admin = User::create([
            'name' => 'Admin MedStock',
            'email' => 'admin@medstock.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->dinkes = User::create([
            'name' => 'Petugas Dinkes',
            'email' => 'dinkes@bandung.go.id',
            'password' => Hash::make('password123'),
            'role' => 'dinkes',
            'is_active' => true,
        ]);

        $this->faskes = User::create([
            'name' => 'PIC Faskes',
            'email' => 'faskes@puskesmas.go.id',
            'password' => Hash::make('password123'),
            'role' => 'faskes',
            'faskes_id' => $this->faskesEntity->id,
            'is_active' => true,
        ]);

        $this->penyedia = User::create([
            'name' => 'Petugas Penyedia',
            'email' => 'penyedia@farmasi.id',
            'password' => Hash::make('password123'),
            'role' => 'penyedia',
            'faskes_id' => $this->faskesEntity->id,
            'is_active' => true,
        ]);
    }

    #[Test]
    public function unauthenticated_user_cannot_access_urgensi_api(): void
    {
        $this->getJson('/api/urgensi')->assertStatus(401);
        $this->postJson('/api/urgensi', ['nama_level' => 'Kritis', 'batas_waktu_jam' => 2])->assertStatus(401);
    }

    #[Test]
    public function authenticated_users_can_list_and_search_urgensi(): void
    {
        Urgensi::create(['nama_level' => 'Kritis', 'batas_waktu_jam' => 2]);
        Urgensi::create(['nama_level' => 'Sedang', 'batas_waktu_jam' => 24]);

        $response = $this->actingAs($this->faskes)->getJson('/api/urgensi');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nama_level', 'Kritis');

        $search = $this->actingAs($this->admin)->getJson('/api/urgensi?search=Sedang');
        $search->assertStatus(200)->assertJsonCount(1, 'data');
    }

    #[Test]
    public function admin_and_dinkes_can_create_urgensi_and_record_log(): void
    {
        $resAdmin = $this->actingAs($this->admin)->postJson('/api/urgensi', [
            'nama_level' => 'Kritis',
            'batas_waktu_jam' => 2,
        ]);

        $resAdmin->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.nama_level', 'Kritis')
            ->assertJsonPath('data.batas_waktu_jam', 2);

        $this->assertDatabaseHas('urgensi', ['nama_level' => 'Kritis', 'batas_waktu_jam' => 2]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'TAMBAH_MASTER_URGENSI',
            'tabel_terkait' => 'urgensi',
            'user_id' => $this->admin->id,
        ]);

        $resDinkes = $this->actingAs($this->dinkes)->postJson('/api/urgensi', [
            'nama_level' => 'Sedang',
            'batas_waktu_jam' => 24,
        ]);

        $resDinkes->assertStatus(201);
        $this->assertDatabaseHas('urgensi', ['nama_level' => 'Sedang', 'batas_waktu_jam' => 24]);
    }

    #[Test]
    public function faskes_and_penyedia_cannot_create_update_or_delete_urgensi(): void
    {
        $urgensi = Urgensi::create(['nama_level' => 'Kritis', 'batas_waktu_jam' => 2]);

        foreach ([$this->faskes, $this->penyedia] as $actor) {
            $this->actingAs($actor)->postJson('/api/urgensi', [
                'nama_level' => 'Darurat',
                'batas_waktu_jam' => 6,
            ])->assertStatus(403);

            $this->actingAs($actor)->putJson("/api/urgensi/{$urgensi->id}", [
                'nama_level' => 'Diubah',
                'batas_waktu_jam' => 4,
            ])->assertStatus(403);

            $this->actingAs($actor)->deleteJson("/api/urgensi/{$urgensi->id}")->assertStatus(403);
        }
    }

    #[Test]
    public function create_and_update_urgensi_validate_input_properly(): void
    {
        Urgensi::create(['nama_level' => 'Kritis', 'batas_waktu_jam' => 2]);

        $this->actingAs($this->admin)->postJson('/api/urgensi', [
            'nama_level' => 'Kritis',
            'batas_waktu_jam' => 0,
        ])->assertStatus(422)->assertJsonValidationErrors(['nama_level', 'batas_waktu_jam']);

        $this->actingAs($this->admin)->postJson('/api/urgensi', [
            'nama_level' => str_repeat('A', 51),
            'batas_waktu_jam' => 5,
        ])->assertStatus(422)->assertJsonValidationErrors(['nama_level']);
    }

    #[Test]
    public function admin_and_dinkes_can_view_and_update_urgensi_and_record_log(): void
    {
        $urgensi = Urgensi::create(['nama_level' => 'Kritis', 'batas_waktu_jam' => 2]);

        $this->actingAs($this->admin)->getJson("/api/urgensi/{$urgensi->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.nama_level', 'Kritis');

        $this->actingAs($this->admin)->getJson('/api/urgensi/99999')->assertStatus(404);

        $update = $this->actingAs($this->dinkes)->putJson("/api/urgensi/{$urgensi->id}", [
            'nama_level' => 'Kritis',
            'batas_waktu_jam' => 3,
        ]);

        $update->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.batas_waktu_jam', 3);

        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'UPDATE_MASTER_URGENSI',
            'tabel_terkait' => 'urgensi',
            'id_referensi' => $urgensi->id,
            'user_id' => $this->dinkes->id,
        ]);
    }

    #[Test]
    public function delete_urgensi_blocks_when_referenced_by_permintaan_and_succeeds_when_unused(): void
    {
        $used = Urgensi::create(['nama_level' => 'Kritis', 'batas_waktu_jam' => 2]);
        $unused = Urgensi::create(['nama_level' => 'Rendah', 'batas_waktu_jam' => 72]);

        Permintaan::create([
            'faskes_id' => $this->faskesEntity->id,
            'urgensi_id' => $used->id,
            'user_id' => $this->faskes->id,
            'status' => 'diajukan',
            'catatan' => 'Butuh cepat',
        ]);

        $this->actingAs($this->admin)->deleteJson("/api/urgensi/{$used->id}")
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->assertDatabaseHas('urgensi', ['id' => $used->id]);

        $this->actingAs($this->admin)->deleteJson("/api/urgensi/{$unused->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseMissing('urgensi', ['id' => $unused->id]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'HAPUS_MASTER_URGENSI',
            'tabel_terkait' => 'urgensi',
            'id_referensi' => $unused->id,
        ]);
    }

    #[Test]
    public function web_urgensi_pages_and_crud_work_properly(): void
    {
        $this->actingAs($this->admin)->get('/urgensi')
            ->assertStatus(200)
            ->assertSee('Master Tingkat Urgensi');

        $this->actingAs($this->admin)->post('/urgensi', [
            'nama_level' => 'Darurat',
            'batas_waktu_jam' => 6,
        ])->assertRedirect(route('urgensi.index'));

        $urgensi = Urgensi::where('nama_level', 'Darurat')->firstOrFail();

        $this->actingAs($this->dinkes)->put("/urgensi/{$urgensi->id}", [
            'nama_level' => 'Gawat Darurat',
            'batas_waktu_jam' => 4,
        ])->assertRedirect(route('urgensi.index'));

        $this->assertDatabaseHas('urgensi', ['id' => $urgensi->id, 'nama_level' => 'Gawat Darurat', 'batas_waktu_jam' => 4]);

        $this->actingAs($this->faskes)->post('/urgensi', [
            'nama_level' => 'Tidak Sah',
            'batas_waktu_jam' => 10,
        ])->assertRedirect(route('faskes.dashboard'));

        $this->actingAs($this->admin)->delete("/urgensi/{$urgensi->id}")
            ->assertRedirect(route('urgensi.index'));

        $this->assertDatabaseMissing('urgensi', ['id' => $urgensi->id]);
    }
}
