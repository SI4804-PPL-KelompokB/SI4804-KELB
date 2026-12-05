<?php

namespace Tests\Feature;

use App\Models\DrugCategory;
use App\Models\Faskes;
use App\Models\Kendaraan;
use App\Models\Obat;
use App\Models\Pengiriman;
use App\Models\Permintaan;
use App\Models\Persetujuan;
use App\Models\Rekomendasi;
use App\Models\Urgensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class KurirApiTest extends TestCase
{
    use RefreshDatabase;

    private Faskes $faskesA;
    private Faskes $faskesB;
    private User $penyediaA;
    private User $faskesBUser;
    private User $dinkes;

    protected function setUp(): void
    {
        parent::setUp();

        $this->faskesA = Faskes::create([
            'nama_faskes' => 'Gudang Farmasi A',
            'jenis' => 'Gudang Farmasi',
            'kota' => 'Kota Bandung',
        ]);

        $this->faskesB = Faskes::create([
            'nama_faskes' => 'RSUD Kota Bandung',
            'jenis' => 'Rumah Sakit',
            'kota' => 'Kota Bandung',
        ]);

        $this->penyediaA = User::factory()->create([
            'role' => 'penyedia',
            'faskes_id' => $this->faskesA->id,
            'is_active' => true,
        ]);

        $this->faskesBUser = User::factory()->create([
            'role' => 'faskes',
            'faskes_id' => $this->faskesB->id,
            'is_active' => true,
        ]);

        $this->dinkes = User::factory()->create([
            'role' => 'dinkes',
            'is_active' => true,
        ]);
    }

    #[Test]
    public function guest_cannot_access_kurir_api(): void
    {
        $this->getJson('/api/kurir')->assertUnauthorized();
        $this->postJson('/api/kurir', [])->assertUnauthorized();
    }

    #[Test]
    public function penyedia_and_faskes_can_crud_own_kurir_while_dinkes_is_readonly(): void
    {
        // Create by penyedia
        $storeRes = $this->actingAs($this->penyediaA)->postJson('/api/kurir', [
            'nama_kurir' => 'Ahmad Suryadi',
            'jenis_kendaraan' => 'Ambulans',
            'plat_nomor' => 'D 1234 MED',
            'nomor_telepon' => '081234567890',
            'status' => 'aktif',
            'keterangan' => 'Siap siaga 24 jam',
        ]);

        $storeRes->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.faskes_id', $this->faskesA->id)
            ->assertJsonPath('data.plat_nomor', 'D 1234 MED');

        $kurirId = $storeRes->json('data.id');

        // Read by owner, dinkes (all), and isolation for other faskes
        $this->actingAs($this->penyediaA)->getJson('/api/kurir')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($this->dinkes)->getJson('/api/kurir')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($this->faskesBUser)->getJson('/api/kurir')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($this->faskesBUser)->getJson("/api/kurir/{$kurirId}")->assertNotFound();

        // Dinkes cannot mutate
        $this->actingAs($this->dinkes)->postJson('/api/kurir', [
            'nama_kurir' => 'Test',
            'jenis_kendaraan' => 'Motor',
            'plat_nomor' => 'D 9999 TST',
            'status' => 'aktif',
        ])->assertForbidden();

        // Update plat nomor & status
        $this->actingAs($this->penyediaA)->putJson("/api/kurir/{$kurirId}", [
            'nama_kurir' => 'Ahmad Suryadi',
            'jenis_kendaraan' => 'Ambulans',
            'plat_nomor' => 'D 4321 MED',
            'status' => 'maintenance',
        ])->assertOk()->assertJsonPath('data.plat_nomor', 'D 4321 MED');

        // Delete
        $this->actingAs($this->penyediaA)->deleteJson("/api/kurir/{$kurirId}")->assertOk();
        $this->assertDatabaseMissing('kendaraan', ['id' => $kurirId]);
    }

    #[Test]
    public function kurir_referenced_by_pengiriman_cannot_be_deleted(): void
    {
        $kurir = Kendaraan::create([
            'faskes_id' => $this->faskesA->id,
            'nama_kurir' => 'Kurir Terikat',
            'jenis_kendaraan' => 'Motor',
            'plat_nomor' => 'D 5555 KRR',
            'status' => 'aktif',
        ]);

        $urgensi = Urgensi::create(['nama_level' => 'Sedang', 'batas_waktu_jam' => 12]);
        $permintaan = Permintaan::create([
            'faskes_id' => $this->faskesB->id,
            'urgensi_id' => $urgensi->id,
            'user_id' => $this->faskesBUser->id,
            'status' => Permintaan::STATUS_DISETUJUI,
        ]);
        $rek = Rekomendasi::create([
            'permintaan_id' => $permintaan->id,
            'penyedia_faskes_id' => $this->faskesA->id,
            'dinkes_user_id' => $this->dinkes->id,
            'status' => Rekomendasi::STATUS_DISETUJUI,
        ]);
        $persetujuan = Persetujuan::create([
            'rekomendasi_id' => $rek->id,
            'user_id' => $this->penyediaA->id,
            'status' => Persetujuan::STATUS_DISETUJUI,
        ]);
        Pengiriman::create([
            'persetujuan_id' => $persetujuan->id,
            'kurir_id' => $kurir->id,
            'user_id' => $this->penyediaA->id,
            'no_surat_jalan' => 'SJ-20261205-0099',
            'status' => Pengiriman::STATUS_DIKIRIM,
        ]);

        $this->actingAs($this->penyediaA)
            ->deleteJson("/api/kurir/{$kurir->id}")
            ->assertUnprocessable();

        $this->assertDatabaseHas('kendaraan', ['id' => $kurir->id]);
    }
}
