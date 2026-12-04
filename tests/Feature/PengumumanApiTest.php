<?php

namespace Tests\Feature;

use App\Models\Faskes;
use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * PBI-20: Feature tests untuk Pengelolaan Papan Pengumuman Info Darurat (F21).
 * Menguji seluruh endpoint API (/api/pengumuman) serta antarmuka Web (/pengumuman).
 */
class PengumumanApiTest extends TestCase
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

        $this->faskes = User::create([
            'name'      => 'Ayu Nuraini',
            'email'     => 'ayu.nuraini@puskesmas.go.id',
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

    // ── 1. Autentikasi Dasar ─────────────────────────────────────────────

    #[Test]
    public function unauthenticated_user_cannot_access_pengumuman_api_or_web(): void
    {
        $this->getJson('/api/pengumuman')->assertStatus(401);
        $this->postJson('/api/pengumuman', [
            'judul' => 'Tes',
            'isi'   => 'Isi tes',
        ])->assertStatus(401);

        $this->get('/pengumuman')->assertRedirect('/login');
    }

    // ── 2. READ (Daftar, Filter, Pencarian & Detail) ─────────────────────

    #[Test]
    public function all_authenticated_roles_can_list_and_filter_pengumuman(): void
    {
        Pengumuman::create([
            'user_id'       => $this->dinkes->id,
            'judul'         => 'Krisis Stok Antivenom Bandung',
            'isi'           => 'Stok ABU polivalen menipis di wilayah timur.',
            'kategori_info' => 'krisis_stok',
            'is_pinned'     => true,
        ]);

        Pengumuman::create([
            'user_id'       => $this->dinkes->id,
            'judul'         => 'Jadwal Distribusi Rutin',
            'isi'           => 'Pengiriman berjalan setiap pukul 09.00 WIB.',
            'kategori_info' => 'distribusi',
            'is_pinned'     => false,
        ]);

        foreach ([$this->admin, $this->dinkes, $this->faskes, $this->penyedia] as $actor) {
            $this->actingAs($actor)
                ->getJson('/api/pengumuman')
                ->assertStatus(200)
                ->assertJsonPath('status', 'success')
                ->assertJsonCount(2, 'data');
        }

        // Uji filter kategori & pencarian
        $this->actingAs($this->faskes)
            ->getJson('/api/pengumuman?kategori=krisis_stok&search=Antivenom')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['judul' => 'Krisis Stok Antivenom Bandung']);
    }

    #[Test]
    public function authenticated_user_can_view_single_pengumuman_and_404_when_missing(): void
    {
        $pengumuman = Pengumuman::create([
            'user_id' => $this->dinkes->id,
            'judul'   => 'Info Darurat Insulin',
            'isi'     => 'Segera laporkan kebutuhan insulin.',
        ]);

        $this->actingAs($this->faskes)
            ->getJson("/api/pengumuman/{$pengumuman->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.judul', 'Info Darurat Insulin');

        $this->actingAs($this->faskes)
            ->getJson('/api/pengumuman/99999')
            ->assertStatus(404);
    }

    // ── 3. CREATE (Buat Pengumuman Info Darurat) ─────────────────────────

    #[Test]
    public function dinkes_and_admin_can_create_pengumuman_and_record_log(): void
    {
        $payload = [
            'judul'         => 'Krisis Stok Cairan Infus RL',
            'isi'           => 'Seluruh faskes dengan stok surplus mohon segera menawarkan bantuan.',
            'kategori_info' => 'krisis_stok',
            'is_pinned'     => true,
        ];

        $response = $this->actingAs($this->dinkes)->postJson('/api/pengumuman', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.judul', 'Krisis Stok Cairan Infus RL')
            ->assertJsonPath('data.user_id', $this->dinkes->id)
            ->assertJsonPath('data.is_pinned', true);

        $this->assertDatabaseHas('pengumuman', [
            'judul'   => 'Krisis Stok Cairan Infus RL',
            'user_id' => $this->dinkes->id,
        ]);

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id'       => $this->dinkes->id,
            'aktivitas'     => 'BUAT_PENGUMUMAN',
            'tabel_terkait' => 'pengumuman',
        ]);

        // Admin juga dapat membuat pengumuman
        $this->actingAs($this->admin)->postJson('/api/pengumuman', [
            'judul' => 'Maintenance Sistem MedStock',
            'isi'   => 'Sistem akan diperbarui malam ini.',
        ])->assertStatus(201);
    }

    #[Test]
    public function faskes_and_penyedia_cannot_create_update_or_delete_pengumuman(): void
    {
        $pengumuman = Pengumuman::create([
            'user_id' => $this->dinkes->id,
            'judul'   => 'Pengumuman Resmi Dinkes',
            'isi'     => 'Isi pengumuman resmi.',
        ]);

        foreach ([$this->faskes, $this->penyedia] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->postJson('/api/pengumuman', [
                    'judul' => 'Pengumuman Ilegal',
                    'isi'   => 'Tidak boleh berhasil.',
                ])->assertStatus(403);

            $this->actingAs($unauthorized)
                ->putJson("/api/pengumuman/{$pengumuman->id}", [
                    'judul' => 'Diubah Ilegal',
                    'isi'   => 'Isi diubah ilegal.',
                ])->assertStatus(403);

            $this->actingAs($unauthorized)
                ->deleteJson("/api/pengumuman/{$pengumuman->id}")
                ->assertStatus(403);
        }
    }

    #[Test]
    public function create_pengumuman_validates_required_and_max_length_fields(): void
    {
        $this->actingAs($this->dinkes)
            ->postJson('/api/pengumuman', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['judul', 'isi']);

        $this->actingAs($this->dinkes)
            ->postJson('/api/pengumuman', [
                'judul'         => str_repeat('A', 201),
                'isi'           => 'Teks valid',
                'kategori_info' => 'kategori_tidak_ada',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['judul', 'kategori_info']);
    }

    // ── 4. UPDATE (Edit Isi Teks Pengumuman) ─────────────────────────────

    #[Test]
    public function dinkes_can_update_pengumuman_text_and_record_log(): void
    {
        $pengumuman = Pengumuman::create([
            'user_id'       => $this->dinkes->id,
            'judul'         => 'Krisis Stok Insulin Awal',
            'isi'           => 'Teks awal sebelum pembaruan.',
            'kategori_info' => 'krisis_stok',
            'is_pinned'     => false,
        ]);

        // Uji pembaruan isi teks saja (sesuai spesifikasi U: Edit isi teks)
        $response = $this->actingAs($this->dinkes)->putJson("/api/pengumuman/{$pengumuman->id}", [
            'isi' => 'Teks diperbarui: stok insulin tambahan sudah tersedia di Gudang Farmasi.',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.judul', 'Krisis Stok Insulin Awal')
            ->assertJsonPath('data.isi', 'Teks diperbarui: stok insulin tambahan sudah tersedia di Gudang Farmasi.');

        // Uji pembaruan lengkap (judul, isi, kategori, pinned)
        $responseFull = $this->actingAs($this->dinkes)->putJson("/api/pengumuman/{$pengumuman->id}", [
            'judul'         => 'Update: Stok Insulin Sudah Terpenuhi',
            'isi'           => 'Distribusi insulin tahap 1 telah selesai disalurkan.',
            'kategori_info' => 'distribusi',
            'is_pinned'     => true,
        ]);

        $responseFull->assertStatus(200)
            ->assertJsonPath('data.judul', 'Update: Stok Insulin Sudah Terpenuhi')
            ->assertJsonPath('data.is_pinned', true);

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id'       => $this->dinkes->id,
            'aktivitas'     => 'UPDATE_PENGUMUMAN',
            'tabel_terkait' => 'pengumuman',
            'id_referensi'  => $pengumuman->id,
        ]);

        $this->actingAs($this->dinkes)
            ->putJson('/api/pengumuman/99999', ['isi' => 'Tidak ada'])
            ->assertStatus(404);
    }

    // ── 5. DELETE (Hapus Pengumuman) ─────────────────────────────────────

    #[Test]
    public function dinkes_and_admin_can_delete_pengumuman_and_record_log(): void
    {
        $pengumuman = Pengumuman::create([
            'user_id' => $this->dinkes->id,
            'judul'   => 'Pengumuman Kedaluwarsa',
            'isi'     => 'Akan dihapus.',
        ]);

        $response = $this->actingAs($this->dinkes)->deleteJson("/api/pengumuman/{$pengumuman->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseMissing('pengumuman', ['id' => $pengumuman->id]);

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id'       => $this->dinkes->id,
            'aktivitas'     => 'HAPUS_PENGUMUMAN',
            'tabel_terkait' => 'pengumuman',
            'id_referensi'  => $pengumuman->id,
        ]);

        $this->actingAs($this->admin)
            ->deleteJson('/api/pengumuman/99999')
            ->assertStatus(404);
    }

    // ── 6. Antarmuka Web Blade (/pengumuman) ─────────────────────────────

    #[Test]
    public function web_pengumuman_page_and_crud_work_properly(): void
    {
        // Faskes melihat halaman papan pengumuman dalam mode baca
        $this->actingAs($this->faskes)
            ->get('/pengumuman')
            ->assertStatus(200)
            ->assertSee('Papan Pengumuman Info Darurat')
            ->assertSee('Mode Baca (Read-Only)');

        // Faskes ditolak jika mencoba POST via web
        $this->actingAs($this->faskes)
            ->post('/pengumuman', [
                'judul' => 'Coba Bypass Web',
                'isi'   => 'Harus ditolak',
            ])->assertRedirect('/faskes/dashboard');

        // Dinkes membuat pengumuman via web
        $this->actingAs($this->dinkes)
            ->post('/pengumuman', [
                'judul'         => 'Pengumuman Web Darurat',
                'isi'           => 'Isi pengumuman web darurat.',
                'kategori_info' => 'darurat',
                'is_pinned'     => '1',
            ])
            ->assertRedirect('/pengumuman')
            ->assertSessionHas('success');

        $created = Pengumuman::where('judul', 'Pengumuman Web Darurat')->firstOrFail();

        $this->actingAs($this->dinkes)
            ->get('/pengumuman')
            ->assertStatus(200)
            ->assertSee('Pengumuman Web Darurat');

        // Dinkes memperbarui isi pengumuman via web
        $this->actingAs($this->dinkes)
            ->put("/pengumuman/{$created->id}", [
                'judul'         => 'Pengumuman Web Diperbarui',
                'isi'           => 'Teks pengumuman telah diperbarui oleh Dinkes.',
                'kategori_info' => 'distribusi',
            ])
            ->assertRedirect('/pengumuman')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pengumuman', [
            'id'            => $created->id,
            'judul'         => 'Pengumuman Web Diperbarui',
            'isi'           => 'Teks pengumuman telah diperbarui oleh Dinkes.',
            'kategori_info' => 'distribusi',
        ]);

        // Dinkes menghapus pengumuman via web
        $this->actingAs($this->dinkes)
            ->delete("/pengumuman/{$created->id}")
            ->assertRedirect('/pengumuman')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('pengumuman', ['id' => $created->id]);
    }
}
