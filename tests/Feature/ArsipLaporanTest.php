<?php

namespace Tests\Feature;

use App\Models\ArsipLaporan;
use App\Models\Faskes;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * PBI-19: Tests untuk Manajemen Arsip Laporan Dinkes (F20).
 * Tahap 1: Skema database, model ArsipLaporan, relasi User, dan Seeder.
 * Tahap 2: API Create & Read (/api/arsip), Generator Rekap Bulanan, Otorisasi, & Validasi.
 */
class ArsipLaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $dinkes;
    private User $admin;
    private User $faskesUser;
    private User $penyediaUser;

    protected function setUp(): void
    {
        parent::setUp();

        $faskes = Faskes::create([
            'nama_faskes' => 'Puskesmas Sukamaju',
            'jenis'       => 'Puskesmas',
            'alamat'      => 'Jl. Sukamaju No. 18',
            'kota'        => 'Kota Bandung',
        ]);

        $this->dinkes = User::create([
            'name'      => 'Dr. Hendra Gunawan',
            'email'     => 'dinkes@bandung.go.id',
            'password'  => Hash::make('password123'),
            'role'      => 'dinkes',
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'name'      => 'Admin MedStock',
            'email'     => 'admin@medstock.id',
            'password'  => Hash::make('password123'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $this->faskesUser = User::create([
            'name'      => 'Ayu Nuraini',
            'email'     => 'ayu.nuraini@puskesmas.go.id',
            'password'  => Hash::make('password123'),
            'role'      => 'faskes',
            'faskes_id' => $faskes->id,
            'is_active' => true,
        ]);

        $this->penyediaUser = User::create([
            'name'      => 'Budi Santoso',
            'email'     => 'penyedia@farmasikota.id',
            'password'  => Hash::make('password123'),
            'role'      => 'penyedia',
            'faskes_id' => $faskes->id,
            'is_active' => true,
        ]);
    }

    // ── Tahap 1: Skema, Model & Seeder ───────────────────────────────────

    #[Test]
    public function arsip_laporan_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('arsip_laporan'));
        $this->assertTrue(Schema::hasColumns('arsip_laporan', [
            'id',
            'user_id',
            'judul',
            'periode',
            'path_file',
            'catatan',
            'ringkasan',
            'created_at',
            'updated_at',
        ]));
    }

    #[Test]
    public function arsip_laporan_model_relationships_and_scopes_work(): void
    {
        $arsip1 = ArsipLaporan::create([
            'user_id'   => $this->dinkes->id,
            'judul'     => 'Rekapitulasi November 2026',
            'periode'   => '2026-11',
            'path_file' => 'arsip/rekap-2026-11.csv',
            'catatan'   => 'Catatan distribusi insulin dan infus',
            'ringkasan' => ['total_permintaan' => 10, 'total_pengiriman' => 8],
        ]);

        ArsipLaporan::create([
            'user_id'   => $this->dinkes->id,
            'judul'     => 'Rekapitulasi Oktober 2026',
            'periode'   => '2026-10',
            'path_file' => 'arsip/rekap-2026-10.csv',
        ]);

        $this->assertEquals($this->dinkes->id, $arsip1->user->id);
        $this->assertCount(2, $this->dinkes->arsipLaporan);
        $this->assertEquals(['total_permintaan' => 10, 'total_pengiriman' => 8], $arsip1->ringkasan);
        $this->assertEquals('November 2026', $arsip1->periode_label);

        $this->assertCount(1, ArsipLaporan::periode('2026-11')->get());
        $this->assertCount(1, ArsipLaporan::search('insulin')->get());
    }

    #[Test]
    public function arsip_laporan_seeder_populates_initial_records(): void
    {
        $this->seed(\Database\Seeders\ArsipLaporanSeeder::class);

        $this->assertDatabaseHas('arsip_laporan', [
            'periode' => '2026-10',
            'user_id' => $this->dinkes->id,
        ]);

        $this->assertDatabaseHas('arsip_laporan', [
            'periode' => '2026-11',
            'user_id' => $this->dinkes->id,
        ]);
    }

    // ── Tahap 2: API Create & Read Arsip Laporan ─────────────────────────

    #[Test]
    public function unauthenticated_and_non_dinkes_users_cannot_access_arsip_api(): void
    {
        $this->getJson('/api/arsip')->assertStatus(401);
        $this->postJson('/api/arsip', [])->assertStatus(401);

        foreach ([$this->faskesUser, $this->penyediaUser] as $unauthorized) {
            $this->actingAs($unauthorized)->getJson('/api/arsip')->assertStatus(403);
            $this->actingAs($unauthorized)->postJson('/api/arsip', [
                'judul'   => 'Ilegal',
                'periode' => '2026-12',
            ])->assertStatus(403);
        }
    }

    #[Test]
    public function dinkes_and_admin_can_store_monthly_recap_with_generated_csv_and_log(): void
    {
        Storage::fake('local');

        $response = $this->actingAs($this->dinkes)->postJson('/api/arsip', [
            'judul'   => 'Rekapitulasi Bulanan Desember 2026',
            'periode' => '2026-12',
            'catatan' => 'Evaluasi stok obat darurat akhir tahun.',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.judul', 'Rekapitulasi Bulanan Desember 2026')
            ->assertJsonPath('data.periode', '2026-12')
            ->assertJsonPath('data.user_id', $this->dinkes->id);

        $pathFile = $response->json('data.path_file');
        Storage::disk('local')->assertExists($pathFile);

        $this->assertDatabaseHas('arsip_laporan', [
            'judul'     => 'Rekapitulasi Bulanan Desember 2026',
            'periode'   => '2026-12',
            'path_file' => $pathFile,
        ]);

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id'       => $this->dinkes->id,
            'aktivitas'     => 'SIMPAN_ARSIP_LAPORAN',
            'tabel_terkait' => 'arsip_laporan',
        ]);

        // Admin juga diizinkan menyimpan rekap
        $this->actingAs($this->admin)->postJson('/api/arsip', [
            'judul'   => 'Arsip Audit Admin Desember 2026',
            'periode' => '2026-12',
        ])->assertStatus(201);
    }

    #[Test]
    public function dinkes_can_list_filter_search_and_view_single_arsip(): void
    {
        $a1 = ArsipLaporan::create([
            'user_id'   => $this->dinkes->id,
            'judul'     => 'Laporan Krisis Antivenom',
            'periode'   => '2026-11',
            'path_file' => 'arsip/rekap-2026-11.csv',
        ]);

        ArsipLaporan::create([
            'user_id'   => $this->dinkes->id,
            'judul'     => 'Laporan Rutin Oktober',
            'periode'   => '2026-10',
            'path_file' => 'arsip/rekap-2026-10.csv',
        ]);

        $this->actingAs($this->dinkes)
            ->getJson('/api/arsip')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $this->actingAs($this->dinkes)
            ->getJson('/api/arsip?periode=2026-11&search=Antivenom')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['judul' => 'Laporan Krisis Antivenom']);

        $this->actingAs($this->dinkes)
            ->getJson("/api/arsip/{$a1->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.judul', 'Laporan Krisis Antivenom');

        $this->actingAs($this->dinkes)
            ->getJson('/api/arsip/99999')
            ->assertStatus(404);
    }

    #[Test]
    public function store_arsip_validates_required_and_periode_format(): void
    {
        $this->actingAs($this->dinkes)
            ->postJson('/api/arsip', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['judul', 'periode']);

        $this->actingAs($this->dinkes)
            ->postJson('/api/arsip', [
                'judul'   => 'Format Periode Salah',
                'periode' => '2026-13',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['periode']);
    }

    // ── Tahap 3: API Update Judul & Delete Arsip Laporan ─────────────────

    #[Test]
    public function dinkes_and_admin_can_update_arsip_judul_and_record_log(): void
    {
        $arsip = ArsipLaporan::create([
            'user_id'   => $this->dinkes->id,
            'judul'     => 'Judul Arsip Awal',
            'periode'   => '2026-11',
            'path_file' => 'arsip/rekap-2026-11.csv',
            'catatan'   => 'Catatan awal',
        ]);

        $response = $this->actingAs($this->dinkes)->putJson("/api/arsip/{$arsip->id}", [
            'judul'   => 'Judul Arsip Revisi Final November 2026',
            'catatan' => 'Catatan diperbarui',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.judul', 'Judul Arsip Revisi Final November 2026')
            ->assertJsonPath('data.catatan', 'Catatan diperbarui');

        $this->assertDatabaseHas('arsip_laporan', [
            'id'    => $arsip->id,
            'judul' => 'Judul Arsip Revisi Final November 2026',
        ]);

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id'       => $this->dinkes->id,
            'aktivitas'     => 'UPDATE_ARSIP_LAPORAN',
            'tabel_terkait' => 'arsip_laporan',
            'id_referensi'  => $arsip->id,
        ]);

        $this->actingAs($this->admin)->putJson("/api/arsip/{$arsip->id}", [
            'judul' => 'Judul Audit Admin',
        ])->assertStatus(200);

        $this->actingAs($this->dinkes)
            ->putJson('/api/arsip/99999', ['judul' => 'Tidak Ada'])
            ->assertStatus(404);
    }

    #[Test]
    public function update_arsip_validates_judul_and_blocks_non_dinkes(): void
    {
        $arsip = ArsipLaporan::create([
            'user_id'   => $this->dinkes->id,
            'judul'     => 'Arsip Resmi',
            'periode'   => '2026-11',
            'path_file' => 'arsip/rekap-2026-11.csv',
        ]);

        $this->actingAs($this->dinkes)
            ->putJson("/api/arsip/{$arsip->id}", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['judul']);

        foreach ([$this->faskesUser, $this->penyediaUser] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->putJson("/api/arsip/{$arsip->id}", ['judul' => 'Ubah Ilegal'])
                ->assertStatus(403);

            $this->actingAs($unauthorized)
                ->deleteJson("/api/arsip/{$arsip->id}")
                ->assertStatus(403);
        }
    }

    #[Test]
    public function dinkes_and_admin_can_delete_arsip_and_file_with_log(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('arsip/rekap-hapus.csv', 'data,csv');

        $arsip = ArsipLaporan::create([
            'user_id'   => $this->dinkes->id,
            'judul'     => 'Arsip Lama Akan Dihapus',
            'periode'   => '2026-09',
            'path_file' => 'arsip/rekap-hapus.csv',
        ]);

        $response = $this->actingAs($this->dinkes)->deleteJson("/api/arsip/{$arsip->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseMissing('arsip_laporan', ['id' => $arsip->id]);
        Storage::disk('local')->assertMissing('arsip/rekap-hapus.csv');

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id'       => $this->dinkes->id,
            'aktivitas'     => 'HAPUS_ARSIP_LAPORAN',
            'tabel_terkait' => 'arsip_laporan',
            'id_referensi'  => $arsip->id,
        ]);

        $this->actingAs($this->admin)
            ->deleteJson('/api/arsip/99999')
            ->assertStatus(404);
    }

    // ── Tahap 4: Antarmuka Web Blade (/arsip) & Unduh CSV ────────────────

    #[Test]
    public function web_arsip_pages_crud_and_download_work_properly(): void
    {
        Storage::fake('local');

        // Tamu & non-dinkes ditolak
        $this->get('/arsip')->assertRedirect('/login');
        $this->actingAs($this->faskesUser)->get('/arsip')->assertRedirect('/faskes/dashboard');

        // Dinkes membuka halaman /arsip
        $this->actingAs($this->dinkes)
            ->get('/arsip')
            ->assertStatus(200)
            ->assertSee('Arsip Laporan Bulanan')
            ->assertSee('Simpan Rekap Bulanan');

        // Simpan rekap bulanan via web
        $this->actingAs($this->dinkes)
            ->post('/arsip', [
                'judul'   => 'Laporan Web Desember 2026',
                'periode' => '2026-12',
                'catatan' => 'Catatan web arsip',
            ])
            ->assertRedirect('/arsip')
            ->assertSessionHas('success');

        $arsip = ArsipLaporan::where('judul', 'Laporan Web Desember 2026')->firstOrFail();

        // Unduh berkas CSV
        $this->actingAs($this->dinkes)
            ->get("/arsip/{$arsip->id}/download")
            ->assertStatus(200)
            ->assertHeader('content-disposition');

        // Edit judul via web
        $this->actingAs($this->dinkes)
            ->put("/arsip/{$arsip->id}", [
                'judul'   => 'Laporan Web Desember 2026 (Final)',
                'catatan' => 'Revisi catatan',
            ])
            ->assertRedirect('/arsip')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('arsip_laporan', [
            'id'    => $arsip->id,
            'judul' => 'Laporan Web Desember 2026 (Final)',
        ]);

        // Hapus arsip via web
        $this->actingAs($this->dinkes)
            ->delete("/arsip/{$arsip->id}")
            ->assertRedirect('/arsip')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('arsip_laporan', ['id' => $arsip->id]);
    }
}
