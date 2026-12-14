<?php

namespace Tests\Feature;

use App\Models\Faskes;
use App\Models\LogAktivitas;
use App\Models\Penawaran;
use App\Models\Permintaan;
use App\Models\PicFaskes;
use App\Models\Urgensi;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PegawaiApiTest extends TestCase
{
    use RefreshDatabase;

    private Wilayah $wilayah;
    private Faskes $faskesA;
    private Faskes $faskesB;
    private User $admin;
    private User $dinkes;
    private User $faskesUserA;
    private User $penyedia;
    private PicFaskes $picAdmin;
    private PicFaskes $picFaskesA;
    private PicFaskes $picFaskesB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->wilayah = Wilayah::create([
            'nama_wilayah' => 'Bandung Tengah',
            'deskripsi'    => 'Zona tengah',
        ]);

        $this->faskesA = Faskes::create([
            'nama_faskes' => 'Puskesmas Sukamaju',
            'jenis'       => 'Puskesmas',
            'kota'        => 'Kota Bandung',
            'wilayah_id'  => $this->wilayah->id,
        ]);

        $this->faskesB = Faskes::create([
            'nama_faskes' => 'RSUD Kota Bandung',
            'jenis'       => 'Rumah Sakit',
            'kota'        => 'Kota Bandung',
            'wilayah_id'  => $this->wilayah->id,
        ]);

        $this->admin = User::create([
            'name'      => 'Admin MedStock',
            'email'     => 'admin@medstock.id',
            'password'  => Hash::make('password123'),
            'role'      => 'admin',
            'jabatan'   => 'Super Admin',
            'is_active' => true,
        ]);

        $this->picAdmin = PicFaskes::create([
            'user_id'      => $this->admin->id,
            'faskes_id'    => null,
            'nip'          => '198001012010011001',
            'nama_lengkap' => 'Admin MedStock',
            'jabatan'      => 'Super Admin',
            'telepon'      => '081111111101',
            'status_aktif' => true,
        ]);

        $this->dinkes = User::create([
            'name'      => 'Dr. Hendra Gunawan',
            'email'     => 'dinkes@bandung.go.id',
            'password'  => Hash::make('password123'),
            'role'      => 'dinkes',
            'jabatan'   => 'Koordinator Distribusi',
            'is_active' => true,
        ]);

        $this->faskesUserA = User::create([
            'name'      => 'Ayu Nuraini',
            'email'     => 'ayu@puskesmas.go.id',
            'password'  => Hash::make('password123'),
            'role'      => 'faskes',
            'jabatan'   => 'Petugas Farmasi',
            'faskes_id' => $this->faskesA->id,
            'is_active' => true,
        ]);

        $this->picFaskesA = PicFaskes::create([
            'user_id'      => $this->faskesUserA->id,
            'faskes_id'    => $this->faskesA->id,
            'nip'          => '199105142019032004',
            'nama_lengkap' => 'Ayu Nuraini',
            'jabatan'      => 'Petugas Farmasi',
            'telepon'      => '081221445501',
            'status_aktif' => true,
        ]);

        $userB = User::create([
            'name'      => 'dr. Ahmad Fauzi',
            'email'     => 'ahmad@rsudbandung.go.id',
            'password'  => Hash::make('password123'),
            'role'      => 'faskes',
            'jabatan'   => 'Kepala Farmasi',
            'faskes_id' => $this->faskesB->id,
            'is_active' => false,
        ]);

        $this->picFaskesB = PicFaskes::create([
            'user_id'      => $userB->id,
            'faskes_id'    => $this->faskesB->id,
            'nip'          => '198603112014021002',
            'nama_lengkap' => 'dr. Ahmad Fauzi',
            'jabatan'      => 'Kepala Farmasi',
            'telepon'      => '081122334403',
            'status_aktif' => false,
        ]);

        $this->penyedia = User::create([
            'name'      => 'Budi Santoso',
            'email'     => 'penyedia@farmasikota.id',
            'password'  => Hash::make('password123'),
            'role'      => 'penyedia',
            'faskes_id' => $this->faskesB->id,
            'is_active' => true,
        ]);
    }

    #[Test]
    public function guest_cannot_access_pegawai_api(): void
    {
        $this->getJson('/api/pegawai')->assertStatus(401);
        $this->postJson('/api/pegawai', [])->assertStatus(401);
    }

    #[Test]
    public function admin_and_dinkes_can_list_and_filter_pegawai_api(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/pegawai')
            ->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [['id', 'user_id', 'faskes_id', 'nip', 'nama_lengkap', 'jabatan', 'telepon', 'status_aktif', 'user', 'faskes']],
                'meta',
                'links',
            ]);

        $this->actingAs($this->dinkes)
            ->getJson('/api/pegawai?status=nonaktif&faskes_id=' . $this->faskesB->id)
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->picFaskesB->id);

        $this->actingAs($this->admin)
            ->getJson('/api/pegawai?q=Ayu&role=faskes')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_lengkap', 'Ayu Nuraini');
    }

    #[Test]
    public function faskes_role_has_scoped_read_access_and_penyedia_is_forbidden(): void
    {
        // Faskes A hanya melihat PIC dari Faskes A
        $this->actingAs($this->faskesUserA)
            ->getJson('/api/pegawai')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->picFaskesA->id);

        // Faskes A bisa lihat detail PIC Faskes A, tapi 403 untuk Faskes B
        $this->actingAs($this->faskesUserA)
            ->getJson("/api/pegawai/{$this->picFaskesA->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $this->picFaskesA->id);

        $this->actingAs($this->faskesUserA)
            ->getJson("/api/pegawai/{$this->picFaskesB->id}")
            ->assertStatus(403);

        // Penyedia tidak punya akses baca maupun tulis
        $this->actingAs($this->penyedia)->getJson('/api/pegawai')->assertStatus(403);
        $this->actingAs($this->penyedia)->getJson("/api/pegawai/{$this->picFaskesA->id}")->assertStatus(403);
    }

    #[Test]
    public function admin_and_dinkes_can_create_and_update_pegawai_via_api(): void
    {
        $createRes = $this->actingAs($this->dinkes)->postJson('/api/pegawai', [
            'nama_lengkap' => 'Dewi Lestari',
            'email'        => 'dewi@puskesmas.go.id',
            'nip'          => '199501012020122005',
            'jabatan'      => 'Apoteker Pendamping',
            'telepon'      => '081355667788',
            'role'         => 'faskes',
            'faskes_id'    => $this->faskesA->id,
            'password'     => 'password123',
            'status_aktif' => true,
            'catatan'      => 'PIC baru',
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.nama_lengkap', 'Dewi Lestari')
            ->assertJsonPath('data.user.email', 'dewi@puskesmas.go.id')
            ->assertJsonPath('data.faskes.id', $this->faskesA->id);

        $newId = $createRes->json('data.id');
        $this->assertDatabaseHas('users', [
            'email'     => 'dewi@puskesmas.go.id',
            'faskes_id' => $this->faskesA->id,
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas'     => 'TAMBAH_PEGAWAI',
            'tabel_terkait' => 'pic_faskes',
            'id_referensi'  => $newId,
        ]);

        // Update tanpa password baru dan tanpa memicu unique error pada diri sendiri
        $this->actingAs($this->admin)->putJson("/api/pegawai/{$newId}", [
            'nama_lengkap' => 'Dewi Lestari, S.Farm.',
            'email'        => 'dewi@puskesmas.go.id',
            'nip'          => '199501012020122005',
            'jabatan'      => 'Kepala Gudang Obat',
            'telepon'      => '081355667788',
            'role'         => 'penyedia',
            'faskes_id'    => $this->faskesB->id,
            'status_aktif' => true,
        ])->assertStatus(200)
            ->assertJsonPath('data.nama_lengkap', 'Dewi Lestari, S.Farm.')
            ->assertJsonPath('data.user.role', 'penyedia');

        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas'     => 'UPDATE_PEGAWAI',
            'tabel_terkait' => 'pic_faskes',
            'id_referensi'  => $newId,
        ]);
    }

    #[Test]
    public function validation_and_role_escalation_protection_work_on_api(): void
    {
        // Duplikat email, nip, telepon & faskes_id tidak ada
        $this->actingAs($this->admin)->postJson('/api/pegawai', [
            'nama_lengkap' => 'Duplikat',
            'email'        => 'ayu@puskesmas.go.id',
            'nip'          => '199105142019032004',
            'telepon'      => '081221445501',
            'jabatan'      => 'Petugas',
            'role'         => 'faskes',
            'faskes_id'    => 99999,
            'password'     => '123',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'nip', 'telepon', 'faskes_id', 'password']);

        // Faskes wajib dipilih jika role faskes/penyedia
        $this->actingAs($this->admin)->postJson('/api/pegawai', [
            'nama_lengkap' => 'Tanpa Faskes',
            'email'        => 'tanpa.faskes@puskesmas.go.id',
            'jabatan'      => 'Petugas',
            'role'         => 'faskes',
            'password'     => 'password123',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['faskes_id']);

        // Dinkes tidak bisa membuat role admin atau mengubah/menghapus admin
        $this->actingAs($this->dinkes)->postJson('/api/pegawai', [
            'nama_lengkap' => 'Admin Ilegal',
            'email'        => 'ilegal@medstock.id',
            'jabatan'      => 'Admin',
            'role'         => 'admin',
            'password'     => 'password123',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['role']);

        $this->actingAs($this->dinkes)->putJson("/api/pegawai/{$this->picAdmin->id}", [
            'nama_lengkap' => 'Ubah Admin',
            'email'        => 'admin@medstock.id',
            'jabatan'      => 'Admin',
            'role'         => 'dinkes',
        ])->assertStatus(403);

        $this->actingAs($this->dinkes)->deleteJson("/api/pegawai/{$this->picAdmin->id}")->assertStatus(403);

        // Faskes & penyedia ditolak pada mutasi
        $this->actingAs($this->faskesUserA)->postJson('/api/pegawai', [])->assertStatus(403);
        $this->actingAs($this->penyedia)->deleteJson("/api/pegawai/{$this->picFaskesB->id}")->assertStatus(403);
    }

    #[Test]
    public function toggle_status_and_delete_protection_work_as_expected(): void
    {
        // Tidak bisa toggle status diri sendiri
        $this->actingAs($this->admin)
            ->patchJson("/api/pegawai/{$this->picAdmin->id}/toggle-status")
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        // Tidak bisa hapus diri sendiri
        $this->actingAs($this->admin)
            ->deleteJson("/api/pegawai/{$this->picAdmin->id}")
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        // Toggle status PIC lain berhasil sinkron User + PicFaskes
        $this->actingAs($this->admin)
            ->patchJson("/api/pegawai/{$this->picFaskesB->id}/toggle-status")
            ->assertStatus(200)
            ->assertJsonPath('data.status_aktif', true)
            ->assertJsonPath('data.user.is_active', true);

        // Tidak bisa hapus PIC yang terikat permintaan/penawaran aktif
        $urgensi = Urgensi::create(['nama_level' => 'Kritis', 'batas_waktu_jam' => 2]);
        Permintaan::create([
            'faskes_id'  => $this->faskesA->id,
            'urgensi_id' => $urgensi->id,
            'user_id'    => $this->faskesUserA->id,
            'status'     => Permintaan::STATUS_DIAJUKAN,
        ]);

        $this->actingAs($this->admin)
            ->deleteJson("/api/pegawai/{$this->picFaskesA->id}")
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        Penawaran::create([
            'faskes_id' => $this->faskesB->id,
            'user_id'   => $this->picFaskesB->user_id,
            'judul'     => 'Surplus Uji',
            'status'    => Penawaran::STATUS_TERSEDIA,
        ]);

        $this->actingAs($this->admin)
            ->deleteJson("/api/pegawai/{$this->picFaskesB->id}")
            ->assertStatus(422);

        // PIC bebas relasi aktif dapat dihapus (soft delete + deactivate user)
        $cleanPic = PicFaskes::factory()->create(['faskes_id' => $this->faskesA->id]);

        $this->actingAs($this->admin)
            ->deleteJson("/api/pegawai/{$cleanPic->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertSoftDeleted('pic_faskes', ['id' => $cleanPic->id]);
        $this->assertDatabaseHas('users', [
            'id'        => $cleanPic->user_id,
            'is_active' => 0,
        ]);
        $this->assertSame(1, LogAktivitas::where('aktivitas', 'HAPUS_PEGAWAI')->count());

        $this->actingAs($this->admin)->getJson('/api/pegawai/999999')->assertStatus(404);
    }
}
