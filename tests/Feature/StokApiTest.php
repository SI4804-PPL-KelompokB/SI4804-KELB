<?php

namespace Tests\Feature;

use App\Models\DrugCategory;
use App\Models\Faskes;
use App\Models\Obat;
use App\Models\Stok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * PBI-06: Tests lengkap untuk Pengelolaan Inventaris/Stok Obat Internal (F7).
 * Menguji skema database, model Stok, API CRUD (/api/stok), otorisasi peran,
 * validasi input, pencatatan LogAktivitas, dan antarmuka Web (/stok).
 */
class StokApiTest extends TestCase
{
    use RefreshDatabase;

    private Faskes $faskesA;
    private Faskes $faskesB;
    private User $faskesUser;
    private User $penyediaUser;
    private User $dinkesUser;
    private User $adminUser;
    private Obat $obat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->faskesA = Faskes::create([
            'nama_faskes' => 'Puskesmas Sukamaju',
            'jenis'       => 'Puskesmas',
            'alamat'      => 'Jl. Sukamaju No. 18',
            'kota'        => 'Kota Bandung',
        ]);

        $this->faskesB = Faskes::create([
            'nama_faskes' => 'Gudang Farmasi Dinkes Kota Bandung',
            'jenis'       => 'Gudang Farmasi',
            'alamat'      => 'Jl. Citarum No. 34',
            'kota'        => 'Kota Bandung',
        ]);

        $this->faskesUser = User::create([
            'name'      => 'Ayu Nuraini',
            'email'     => 'ayu.nuraini@puskesmas.go.id',
            'password'  => Hash::make('password123'),
            'role'      => 'faskes',
            'faskes_id' => $this->faskesA->id,
            'is_active' => true,
        ]);

        $this->penyediaUser = User::create([
            'name'      => 'Budi Santoso',
            'email'     => 'penyedia@farmasikota.id',
            'password'  => Hash::make('password123'),
            'role'      => 'penyedia',
            'faskes_id' => $this->faskesB->id,
            'is_active' => true,
        ]);

        $this->dinkesUser = User::create([
            'name'      => 'Dr. Hendra Gunawan',
            'email'     => 'dinkes@bandung.go.id',
            'password'  => Hash::make('password123'),
            'role'      => 'dinkes',
            'is_active' => true,
        ]);

        $this->adminUser = User::create([
            'name'      => 'Admin MedStock',
            'email'     => 'admin@medstock.id',
            'password'  => Hash::make('password123'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $kategori = DrugCategory::create(['name' => 'Injeksi']);

        $this->obat = Obat::create([
            'kategori_id' => $kategori->id,
            'nama_obat'   => 'Epinefrin 1 mg/mL',
            'satuan'      => 'Ampul',
            'komposisi'   => 'Epinephrine 1 mg/mL',
        ]);
    }

    // ── 1. Skema, Model & Seeder ─────────────────────────────────────────

    #[Test]
    public function stok_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('stok'));
        $this->assertTrue(Schema::hasColumns('stok', [
            'id',
            'faskes_id',
            'obat_id',
            'jumlah',
            'tgl_kadaluwarsa',
            'no_batch',
            'created_at',
            'updated_at',
        ]));
    }

    #[Test]
    public function stok_model_relationships_domain_methods_and_scopes_work(): void
    {
        $stokAman = Stok::create([
            'faskes_id'       => $this->faskesA->id,
            'obat_id'         => $this->obat->id,
            'jumlah'          => 50,
            'tgl_kadaluwarsa' => now()->addMonths(6)->toDateString(),
            'no_batch'        => 'BATCH-AMAN-01',
        ]);

        $stokExpired = Stok::create([
            'faskes_id'       => $this->faskesA->id,
            'obat_id'         => $this->obat->id,
            'jumlah'          => 10,
            'tgl_kadaluwarsa' => now()->subDays(5)->toDateString(),
            'no_batch'        => 'BATCH-EXP-02',
        ]);

        $this->assertEquals($this->faskesA->id, $stokAman->faskes->id);
        $this->assertEquals($this->obat->id, $stokAman->obat->id);
        $this->assertCount(2, $this->faskesA->stok);
        $this->assertCount(2, $this->obat->stok);

        $this->assertFalse($stokAman->isExpired());
        $this->assertEquals('aman', $stokAman->status_kadaluwarsa);
        $this->assertTrue($stokExpired->isExpired());
        $this->assertEquals('kadaluwarsa', $stokExpired->status_kadaluwarsa);

        $this->assertTrue($stokAman->reduce(15));
        $this->assertEquals(35, $stokAman->fresh()->jumlah);
        $this->assertFalse($stokAman->reduce(100));

        $this->assertTrue($stokAman->increase(5));
        $this->assertEquals(40, $stokAman->fresh()->jumlah);

        $this->assertCount(2, Stok::forFaskes($this->faskesA->id)->get());
        $this->assertCount(1, Stok::search('BATCH-AMAN')->get());
        $this->assertCount(1, Stok::filterStatus('kadaluwarsa')->get());
    }

    #[Test]
    public function stok_seeder_populates_initial_inventory_records(): void
    {
        $this->seed(\Database\Seeders\StokSeeder::class);

        $this->assertDatabaseHas('stok', [
            'faskes_id' => $this->faskesA->id,
            'no_batch'  => 'EPI-2026-01',
        ]);
    }

    // ── 2. Autentikasi & Read Scope API ──────────────────────────────────

    #[Test]
    public function unauthenticated_user_cannot_access_stok_api_or_web(): void
    {
        $this->getJson('/api/stok')->assertStatus(401);
        $this->postJson('/api/stok', [])->assertStatus(401);
        $this->get('/stok')->assertRedirect('/login');
    }

    #[Test]
    public function faskes_and_penyedia_only_see_their_own_stock_while_dinkes_and_admin_see_all(): void
    {
        Stok::create([
            'faskes_id'       => $this->faskesA->id,
            'obat_id'         => $this->obat->id,
            'jumlah'          => 20,
            'tgl_kadaluwarsa' => now()->addMonths(6)->toDateString(),
            'no_batch'        => 'BATCH-FA',
        ]);

        Stok::create([
            'faskes_id'       => $this->faskesB->id,
            'obat_id'         => $this->obat->id,
            'jumlah'          => 100,
            'tgl_kadaluwarsa' => now()->addMonths(8)->toDateString(),
            'no_batch'        => 'BATCH-FB',
        ]);

        $this->actingAs($this->faskesUser)
            ->getJson('/api/stok')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['no_batch' => 'BATCH-FA'])
            ->assertJsonMissing(['no_batch' => 'BATCH-FB']);

        $this->actingAs($this->penyediaUser)
            ->getJson('/api/stok')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['no_batch' => 'BATCH-FB'])
            ->assertJsonMissing(['no_batch' => 'BATCH-FA']);

        foreach ([$this->dinkesUser, $this->adminUser] as $monitor) {
            $this->actingAs($monitor)
                ->getJson('/api/stok')
                ->assertStatus(200)
                ->assertJsonCount(2, 'data');
        }
    }

    // ── 3. CREATE, UPDATE, DELETE API & Otorisasi ────────────────────────

    #[Test]
    public function faskes_and_penyedia_can_create_update_and_delete_own_stok_with_logs(): void
    {
        $payload = [
            'obat_id'         => $this->obat->id,
            'jumlah'          => 30,
            'tgl_kadaluwarsa' => now()->addMonths(10)->toDateString(),
            'no_batch'        => 'EPI-NEW-01',
        ];

        $createRes = $this->actingAs($this->faskesUser)->postJson('/api/stok', $payload);
        $createRes->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.faskes_id', $this->faskesA->id)
            ->assertJsonPath('data.jumlah', 30);

        $stokId = $createRes->json('data.id');

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id'       => $this->faskesUser->id,
            'aktivitas'     => 'TAMBAH_STOK_OBAT',
            'tabel_terkait' => 'stok',
            'id_referensi'  => $stokId,
        ]);

        // Show detail
        $this->actingAs($this->faskesUser)
            ->getJson("/api/stok/{$stokId}")
            ->assertStatus(200)
            ->assertJsonPath('data.no_batch', 'EPI-NEW-01');

        // Update sisa jumlah & tanggal kedaluwarsa
        $newDate = now()->addMonths(12)->toDateString();
        $this->actingAs($this->faskesUser)
            ->putJson("/api/stok/{$stokId}", [
                'jumlah'          => 18,
                'tgl_kadaluwarsa' => $newDate,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.jumlah', 18);

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id'      => $this->faskesUser->id,
            'aktivitas'    => 'UPDATE_STOK_OBAT',
            'id_referensi' => $stokId,
        ]);

        // Delete
        $this->actingAs($this->faskesUser)
            ->deleteJson("/api/stok/{$stokId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('stok', ['id' => $stokId]);
        $this->assertDatabaseHas('log_aktivitas', [
            'user_id'      => $this->faskesUser->id,
            'aktivitas'    => 'HAPUS_STOK_OBAT',
            'id_referensi' => $stokId,
        ]);

        // Penyedia juga bisa mengelola stok miliknya
        $this->actingAs($this->penyediaUser)
            ->postJson('/api/stok', [
                'obat_id'         => $this->obat->id,
                'jumlah'          => 150,
                'tgl_kadaluwarsa' => now()->addYear()->toDateString(),
                'no_batch'        => 'PENYEDIA-01',
            ])->assertStatus(201);
    }

    #[Test]
    public function user_cannot_modify_other_faskes_stok_and_dinkes_admin_cannot_write(): void
    {
        $stokMilikA = Stok::create([
            'faskes_id'       => $this->faskesA->id,
            'obat_id'         => $this->obat->id,
            'jumlah'          => 25,
            'tgl_kadaluwarsa' => now()->addMonths(5)->toDateString(),
            'no_batch'        => 'MILIK-A',
        ]);

        // Penyedia (faskesB) tidak dapat melihat, mengedit, atau menghapus stok faskesA
        $this->actingAs($this->penyediaUser)->getJson("/api/stok/{$stokMilikA->id}")->assertStatus(404);
        $this->actingAs($this->penyediaUser)->putJson("/api/stok/{$stokMilikA->id}", [
            'jumlah'          => 1,
            'tgl_kadaluwarsa' => now()->addMonths(6)->toDateString(),
        ])->assertStatus(404);
        $this->actingAs($this->penyediaUser)->deleteJson("/api/stok/{$stokMilikA->id}")->assertStatus(404);

        // Dinkes & Admin bersifat read-only (ditolak 403 saat tulis)
        foreach ([$this->dinkesUser, $this->adminUser] as $nonOwner) {
            $this->actingAs($nonOwner)->postJson('/api/stok', [
                'obat_id'         => $this->obat->id,
                'jumlah'          => 10,
                'tgl_kadaluwarsa' => now()->addMonths(6)->toDateString(),
                'no_batch'        => 'ILEGAL-01',
            ])->assertStatus(403);

            $this->actingAs($nonOwner)->putJson("/api/stok/{$stokMilikA->id}", [
                'jumlah'          => 5,
                'tgl_kadaluwarsa' => now()->addMonths(6)->toDateString(),
            ])->assertStatus(403);

            $this->actingAs($nonOwner)->deleteJson("/api/stok/{$stokMilikA->id}")->assertStatus(403);
        }
    }

    #[Test]
    public function store_stok_validates_required_fields_and_duplicate_batch(): void
    {
        $this->actingAs($this->faskesUser)
            ->postJson('/api/stok', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['obat_id', 'jumlah', 'tgl_kadaluwarsa', 'no_batch']);

        Stok::create([
            'faskes_id'       => $this->faskesA->id,
            'obat_id'         => $this->obat->id,
            'jumlah'          => 10,
            'tgl_kadaluwarsa' => now()->addMonths(6)->toDateString(),
            'no_batch'        => 'DUP-01',
        ]);

        $this->actingAs($this->faskesUser)
            ->postJson('/api/stok', [
                'obat_id'         => $this->obat->id,
                'jumlah'          => 20,
                'tgl_kadaluwarsa' => now()->addMonths(6)->toDateString(),
                'no_batch'        => 'DUP-01',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['no_batch']);
    }

    // ── 4. Antarmuka Web Blade (/stok) ───────────────────────────────────

    #[Test]
    public function web_stok_pages_and_crud_work_properly(): void
    {
        $this->actingAs($this->faskesUser)
            ->get('/stok')
            ->assertStatus(200)
            ->assertSee('Inventaris Stok Obat')
            ->assertSee('Input Stok Baru');

        // Store via web
        $this->actingAs($this->faskesUser)
            ->post('/stok', [
                'obat_id'         => $this->obat->id,
                'jumlah'          => 40,
                'tgl_kadaluwarsa' => now()->addMonths(9)->toDateString(),
                'no_batch'        => 'WEB-BATCH-01',
            ])
            ->assertRedirect('/stok')
            ->assertSessionHas('success');

        $stok = Stok::where('no_batch', 'WEB-BATCH-01')->firstOrFail();

        // Update via web
        $this->actingAs($this->faskesUser)
            ->put("/stok/{$stok->id}", [
                'obat_id'         => $this->obat->id,
                'jumlah'          => 25,
                'tgl_kadaluwarsa' => now()->addMonths(9)->toDateString(),
                'no_batch'        => 'WEB-BATCH-01',
            ])
            ->assertRedirect('/stok')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('stok', ['id' => $stok->id, 'jumlah' => 25]);

        // Delete via web
        $this->actingAs($this->faskesUser)
            ->delete("/stok/{$stok->id}")
            ->assertRedirect('/stok')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('stok', ['id' => $stok->id]);
    }
}
