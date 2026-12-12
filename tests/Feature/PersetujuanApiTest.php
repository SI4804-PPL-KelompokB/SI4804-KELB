<?php

namespace Tests\Feature;

use App\Models\DrugCategory;
use App\Models\Faskes;
use App\Models\Kendaraan;
use App\Models\Obat;
use App\Models\Penawaran;
use App\Models\PenawaranItem;
use App\Models\Pengiriman;
use App\Models\Permintaan;
use App\Models\PermintaanItem;
use App\Models\Persetujuan;
use App\Models\Rekomendasi;
use App\Models\Urgensi;
use App\Models\User;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PersetujuanApiTest extends TestCase
{
    use RefreshDatabase;

    private function seedScenario(): array
    {
        $wilayah = Wilayah::create(['nama_wilayah' => 'Zona Bandung Utara', 'deskripsi' => 'Utara']);

        $faskesPeminta = Faskes::create([
            'nama_faskes' => 'Puskesmas Sukamaju',
            'jenis' => 'Puskesmas',
            'alamat' => 'Jl. Sukamaju No. 18',
            'kota' => 'Kota Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $faskesPenyedia = Faskes::create([
            'nama_faskes' => 'Gudang Farmasi Dinkes',
            'jenis' => 'Gudang Farmasi',
            'alamat' => 'Jl. Citarum No. 34',
            'kota' => 'Kota Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $faskesLain = Faskes::create([
            'nama_faskes' => 'Klinik Cibiru',
            'jenis' => 'Klinik',
            'alamat' => 'Jl. Cibiru No. 5',
            'kota' => 'Kota Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $urgensi = Urgensi::create(['nama_level' => 'Kritis', 'batas_waktu_jam' => 2]);
        $kategori = DrugCategory::create(['name' => 'Injeksi', 'description' => 'Obat injeksi']);
        $obat = Obat::create([
            'kategori_id' => $kategori->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'satuan' => 'Ampul',
            'komposisi' => 'Epinefrin',
        ]);

        $dinkes = User::factory()->create(['role' => 'dinkes', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $pemintaUser = User::factory()->create(['role' => 'faskes', 'faskes_id' => $faskesPeminta->id, 'is_active' => true]);
        $penyediaUser = User::factory()->create(['role' => 'penyedia', 'faskes_id' => $faskesPenyedia->id, 'is_active' => true]);
        $faskesLainUser = User::factory()->create(['role' => 'faskes', 'faskes_id' => $faskesLain->id, 'is_active' => true]);

        $permintaan = Permintaan::create([
            'faskes_id' => $faskesPeminta->id,
            'urgensi_id' => $urgensi->id,
            'user_id' => $pemintaUser->id,
            'status' => Permintaan::STATUS_DIPROSES,
        ]);

        PermintaanItem::create([
            'permintaan_id' => $permintaan->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'satuan' => 'Ampul',
            'qty' => 25,
        ]);

        $penawaran = Penawaran::create([
            'faskes_id' => $faskesPenyedia->id,
            'user_id' => $penyediaUser->id,
            'judul' => 'Surplus Gudang Farmasi',
            'status' => Penawaran::STATUS_TERSEDIA,
        ]);

        $penawaranItem = PenawaranItem::create([
            'penawaran_id' => $penawaran->id,
            'obat_id' => $obat->id,
            'jumlah' => 100,
            'tgl_kadaluwarsa' => Carbon::today()->addMonths(6),
        ]);

        $rekomendasi = Rekomendasi::create([
            'permintaan_id' => $permintaan->id,
            'penyedia_faskes_id' => $faskesPenyedia->id,
            'penawaran_item_id' => $penawaranItem->id,
            'dinkes_user_id' => $dinkes->id,
            'skor_kecocokan' => 92.5,
            'status' => Rekomendasi::STATUS_MENUNGGU,
        ]);

        return compact(
            'faskesPeminta',
            'faskesPenyedia',
            'faskesLain',
            'dinkes',
            'admin',
            'pemintaUser',
            'penyediaUser',
            'faskesLainUser',
            'permintaan',
            'rekomendasi'
        );
    }

    #[Test]
    public function guest_cannot_access_persetujuan_endpoints(): void
    {
        $this->getJson('/api/persetujuan')->assertUnauthorized();
        $this->postJson('/api/persetujuan', [])->assertUnauthorized();
        $this->get('/persetujuan')->assertRedirect('/login');
    }

    #[Test]
    public function penyedia_can_crud_persetujuan_and_sync_rekomendasi_and_permintaan_status(): void
    {
        $data = $this->seedScenario();

        // Peminta tidak boleh menyetujui rekomendasi untuk dirinya sendiri
        $this->actingAs($data['pemintaUser'])
            ->postJson('/api/persetujuan', [
                'rekomendasi_id' => $data['rekomendasi']->id,
                'status' => 'disetujui',
                'catatan' => 'Paksa setuju',
            ])
            ->assertForbidden();

        // Penyedia membuat form kesediaan bantuan (Create)
        $createRes = $this->actingAs($data['penyediaUser'])
            ->postJson('/api/persetujuan', [
                'rekomendasi_id' => $data['rekomendasi']->id,
                'status' => 'disetujui',
                'catatan' => 'Stok tersedia di Gudang Farmasi, siap kirim.',
            ]);

        $createRes->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', 'disetujui')
            ->assertJsonPath('data.catatan', 'Stok tersedia di Gudang Farmasi, siap kirim.');

        $persetujuanId = $createRes->json('data.id');

        $this->assertEquals(Rekomendasi::STATUS_DISETUJUI, $data['rekomendasi']->fresh()->status);
        $this->assertEquals(Permintaan::STATUS_DISETUJUI, $data['permintaan']->fresh()->status);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'BUAT_PERSETUJUAN_BANTUAN',
            'tabel_terkait' => 'persetujuan',
            'id_referensi' => $persetujuanId,
        ]);

        // Duplikasi persetujuan pada rekomendasi sama ditolak (422)
        $this->actingAs($data['penyediaUser'])
            ->postJson('/api/persetujuan', [
                'rekomendasi_id' => $data['rekomendasi']->id,
                'status' => 'disetujui',
            ])
            ->assertUnprocessable();

        // Read list & detail oleh penyedia, peminta, dan dinkes; faskes lain terisolasi (404)
        $this->actingAs($data['penyediaUser'])->getJson('/api/persetujuan')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($data['pemintaUser'])->getJson('/api/persetujuan')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($data['dinkes'])->getJson('/api/persetujuan?search=Epinefrin')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($data['dinkes'])->getJson("/api/persetujuan/{$persetujuanId}")->assertOk();
        $this->actingAs($data['faskesLainUser'])->getJson("/api/persetujuan/{$persetujuanId}")->assertNotFound();

        // Update catatan kesediaan (Update)
        $this->actingAs($data['penyediaUser'])
            ->putJson("/api/persetujuan/{$persetujuanId}", [
                'catatan' => 'Catatan diperbarui: pengambilan di pintu loading B.',
            ])
            ->assertOk()
            ->assertJsonPath('data.catatan', 'Catatan diperbarui: pengambilan di pintu loading B.');

        // Delete / batalkan persetujuan sebelum pengiriman dibuat (Delete)
        $this->actingAs($data['penyediaUser'])
            ->deleteJson("/api/persetujuan/{$persetujuanId}")
            ->assertOk();

        $this->assertDatabaseMissing('persetujuan', ['id' => $persetujuanId]);
        $this->assertEquals(Rekomendasi::STATUS_MENUNGGU, $data['rekomendasi']->fresh()->status);
        $this->assertEquals(Permintaan::STATUS_DIPROSES, $data['permintaan']->fresh()->status);
    }

    #[Test]
    public function persetujuan_cannot_be_deleted_once_pengiriman_exists(): void
    {
        $data = $this->seedScenario();

        $persetujuan = Persetujuan::create([
            'rekomendasi_id' => $data['rekomendasi']->id,
            'user_id' => $data['penyediaUser']->id,
            'status' => Persetujuan::STATUS_DISETUJUI,
            'catatan' => 'Siap kirim',
        ]);

        $kurir = Kendaraan::create([
            'faskes_id' => $data['faskesPenyedia']->id,
            'nama_kurir' => 'Ahmad',
            'jenis_kendaraan' => 'Ambulans',
            'plat_nomor' => 'D 1111 MED',
            'status' => 'aktif',
        ]);

        Pengiriman::create([
            'persetujuan_id' => $persetujuan->id,
            'kurir_id' => $kurir->id,
            'user_id' => $data['penyediaUser']->id,
            'no_surat_jalan' => 'SJ-20261205-0001',
            'status' => Pengiriman::STATUS_DIKIRIM,
        ]);

        $this->actingAs($data['penyediaUser'])
            ->deleteJson("/api/persetujuan/{$persetujuan->id}")
            ->assertUnprocessable();

        $this->actingAs($data['penyediaUser'])
            ->putJson("/api/persetujuan/{$persetujuan->id}", ['status' => 'ditolak'])
            ->assertUnprocessable();

        // Dinkes menerbitkan rekomendasi, tetapi tidak boleh mengatasnamakan penyedia.
        $this->actingAs($data['dinkes'])
            ->postJson('/api/persetujuan', [
                'rekomendasi_id' => $data['rekomendasi']->id,
                'status' => 'disetujui',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('persetujuan', ['id' => $persetujuan->id]);
    }

    #[Test]
    public function web_page_renders_for_authorized_roles(): void
    {
        $data = $this->seedScenario();

        $this->actingAs($data['penyediaUser'])
            ->get('/persetujuan')
            ->assertOk()
            ->assertSee('Persetujuan Bantuan Obat');

        $this->actingAs($data['dinkes'])
            ->get('/persetujuan')
            ->assertOk()
            ->assertSee('Persetujuan Bantuan Obat');
    }
}
