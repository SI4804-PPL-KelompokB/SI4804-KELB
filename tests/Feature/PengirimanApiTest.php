<?php

namespace Tests\Feature;

use App\Models\DrugCategory;
use App\Models\Faskes;
use App\Models\Kendaraan;
use App\Models\Obat;
use App\Models\Penawaran;
use App\Models\PenawaranItem;
use App\Models\Pengiriman;
use App\Models\Stok;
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

class PengirimanApiTest extends TestCase
{
    use RefreshDatabase;

    private function seedEndToEndContext(): array
    {
        $wilayah = Wilayah::create(['nama_wilayah' => 'Zona Bandung Tengah', 'deskripsi' => 'Tengah']);

        $faskesPeminta = Faskes::create([
            'nama_faskes' => 'Puskesmas Sukamaju',
            'jenis' => 'Puskesmas',
            'alamat' => 'Jl. Sukamaju No. 18',
            'kota' => 'Kota Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $faskesPenyedia = Faskes::create([
            'nama_faskes' => 'RSUD Kota Bandung',
            'jenis' => 'Rumah Sakit',
            'alamat' => 'Jl. Rumah Sakit No. 22',
            'kota' => 'Kota Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $urgensi = Urgensi::create(['nama_level' => 'Kritis', 'batas_waktu_jam' => 2]);
        $kategori = DrugCategory::create(['name' => 'Injeksi', 'description' => 'Injeksi darurat']);
        $obat = Obat::create([
            'kategori_id' => $kategori->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'satuan' => 'Ampul',
            'komposisi' => 'Epinefrin',
        ]);

        $dinkes = User::factory()->create(['role' => 'dinkes', 'is_active' => true]);
        $pemintaUser = User::factory()->create(['role' => 'faskes', 'faskes_id' => $faskesPeminta->id, 'is_active' => true]);
        $penyediaUser = User::factory()->create(['role' => 'penyedia', 'faskes_id' => $faskesPenyedia->id, 'is_active' => true]);

        $kurirAktif = Kendaraan::create([
            'faskes_id' => $faskesPenyedia->id,
            'nama_kurir' => 'Budi Santoso',
            'jenis_kendaraan' => 'Mobil Box',
            'plat_nomor' => 'D 9142 AB',
            'nomor_telepon' => '0812-3456-7890',
            'status' => 'aktif',
        ]);

        $kurirMaintenance = Kendaraan::create([
            'faskes_id' => $faskesPenyedia->id,
            'nama_kurir' => 'Dedi Servis',
            'jenis_kendaraan' => 'Pick Up',
            'plat_nomor' => 'D 0000 MNT',
            'status' => 'maintenance',
        ]);

        $kurirFaskesLain = Kendaraan::create([
            'faskes_id' => $faskesPeminta->id,
            'nama_kurir' => 'Kurir Peminta',
            'jenis_kendaraan' => 'Motor',
            'plat_nomor' => 'D 2222 PMT',
            'status' => 'aktif',
        ]);

        return compact(
            'faskesPeminta',
            'faskesPenyedia',
            'urgensi',
            'obat',
            'dinkes',
            'pemintaUser',
            'penyediaUser',
            'kurirAktif',
            'kurirMaintenance',
            'kurirFaskesLain'
        );
    }

    #[Test]
    public function full_end_to_end_flow_from_permintaan_and_rekomendasi_to_persetujuan_and_surat_jalan(): void
    {
        $ctx = $this->seedEndToEndContext();

        // 1. PBI-07 & PBI-08: Faskes peminta membuat permintaan darurat + item
        $permRes = $this->actingAs($ctx['pemintaUser'])->postJson('/api/permintaan', [
            'urgensi_id' => $ctx['urgensi']->id,
            'catatan' => 'Butuh epinefrin segera untuk IGD',
        ])->assertCreated();
        $permintaanId = $permRes->json('data.id');

        $this->actingAs($ctx['pemintaUser'])->postJson("/api/permintaan/{$permintaanId}/items", [
            'nama_obat' => 'Epinefrin 1mg/mL',
            'satuan' => 'Ampul',
            'qty' => 50,
        ])->assertCreated();

        // 2. PBI-09 & PBI-10: Penawaran surplus
        $penawaran = Penawaran::create([
            'faskes_id' => $ctx['faskesPenyedia']->id,
            'user_id' => $ctx['penyediaUser']->id,
            'judul' => 'Surplus RSUD',
            'status' => Penawaran::STATUS_TERSEDIA,
        ]);
        $stokPenyedia = Stok::create([
            'faskes_id' => $ctx['faskesPenyedia']->id,
            'obat_id' => $ctx['obat']->id,
            'jumlah' => 100,
            'tgl_kadaluwarsa' => Carbon::today()->addDays(45),
            'no_batch' => 'EPI-TEST-001',
        ]);

        $penawaranItem = PenawaranItem::create([
            'penawaran_id' => $penawaran->id,
            'obat_id' => $ctx['obat']->id,
            'stok_id' => $stokPenyedia->id,
            'jumlah' => 100,
            'tgl_kadaluwarsa' => Carbon::today()->addDays(45),
        ]);

        // 3. PBI-12: Dinkes menerbitkan rekomendasi distribusi
        $rekRes = $this->actingAs($ctx['dinkes'])->postJson('/api/rekomendasi', [
            'permintaan_id' => $permintaanId,
            'penyedia_faskes_id' => $ctx['faskesPenyedia']->id,
            'penawaran_item_id' => $penawaranItem->id,
        ])->assertCreated();
        $rekomendasiId = $rekRes->json('data.id');

        // 4. PBI-13: Penyedia menyetujui bantuan
        $persRes = $this->actingAs($ctx['penyediaUser'])->postJson('/api/persetujuan', [
            'rekomendasi_id' => $rekomendasiId,
            'status' => 'disetujui',
            'catatan' => 'Siap disuplai dari RSUD Kota Bandung',
        ])->assertCreated();
        $persetujuanId = $persRes->json('data.id');

        $this->assertEquals(Permintaan::STATUS_DISETUJUI, Permintaan::find($permintaanId)->status);

        // 5. PBI-15: Tolak jika kurir sedang maintenance atau milik faskes lain
        $this->actingAs($ctx['penyediaUser'])->postJson('/api/pengiriman', [
            'persetujuan_id' => $persetujuanId,
            'kurir_id' => $ctx['kurirMaintenance']->id,
        ])->assertUnprocessable();

        $this->actingAs($ctx['penyediaUser'])->postJson('/api/pengiriman', [
            'persetujuan_id' => $persetujuanId,
            'kurir_id' => $ctx['kurirFaskesLain']->id,
        ])->assertUnprocessable();

        // 6. PBI-15: Terbitkan Surat Jalan dengan kurir aktif milik penyedia
        $shipRes = $this->actingAs($ctx['penyediaUser'])->postJson('/api/pengiriman', [
            'persetujuan_id' => $persetujuanId,
            'kurir_id' => $ctx['kurirAktif']->id,
            'instruksi' => 'Serahkan langsung ke petugas farmasi IGD.',
        ]);

        $shipRes->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', Pengiriman::STATUS_DIKIRIM)
            ->assertJsonPath('data.kurir_id', $ctx['kurirAktif']->id);

        $pengirimanId = $shipRes->json('data.id');
        $noSuratJalan = $shipRes->json('data.no_surat_jalan');
        $this->assertStringStartsWith('SJ-', $noSuratJalan);

        // Integrasi PBI-15 -> PBI-07: permintaan.pengiriman_id & status = 'dikirim'
        $permintaan = Permintaan::find($permintaanId);
        $this->assertEquals($pengirimanId, $permintaan->pengiriman_id);
        $this->assertEquals(Permintaan::STATUS_DIKIRIM, $permintaan->status);
        $this->assertEquals(50, $stokPenyedia->fresh()->jumlah);

        // Faskes peminta & dinkes dapat melihat surat jalan (Read)
        $this->actingAs($ctx['pemintaUser'])->getJson("/api/pengiriman/{$pengirimanId}")->assertOk();
        $this->actingAs($ctx['dinkes'])->getJson('/api/pengiriman')->assertOk()->assertJsonCount(1, 'data');

        // Halaman web index & detail surat jalan dapat dibuka
        $this->actingAs($ctx['penyediaUser'])->get('/pengiriman')->assertOk()->assertSee('Surat Jalan');
        $this->actingAs($ctx['pemintaUser'])->get("/pengiriman/{$pengirimanId}")->assertOk()->assertSee($noSuratJalan);

        // Status surat jalan tidak boleh mundur atau langsung menjadi diterima melalui PBI-15.
        $this->actingAs($ctx['penyediaUser'])
            ->putJson("/api/pengiriman/{$pengirimanId}", ['status' => 'disiapkan'])
            ->assertUnprocessable();
        $this->actingAs($ctx['penyediaUser'])
            ->putJson("/api/pengiriman/{$pengirimanId}", ['status' => 'diterima'])
            ->assertUnprocessable();

        // Update instruksi oleh penyedia (Update), peminta ditolak (403)
        $this->actingAs($ctx['pemintaUser'])->putJson("/api/pengiriman/{$pengirimanId}", [
            'instruksi' => 'Ubah oleh peminta',
        ])->assertForbidden();

        $this->actingAs($ctx['penyediaUser'])->putJson("/api/pengiriman/{$pengirimanId}", [
            'instruksi' => 'Simpan pada coolbox 2-8 derajat Celsius.',
        ])->assertOk()->assertJsonPath('data.instruksi', 'Simpan pada coolbox 2-8 derajat Celsius.');

        // Delete surat jalan sebelum diterima mengembalikan status permintaan ke 'disetujui'
        $this->actingAs($ctx['penyediaUser'])->deleteJson("/api/pengiriman/{$pengirimanId}")->assertOk();
        $this->assertDatabaseMissing('pengiriman', ['id' => $pengirimanId]);
        $permintaan->refresh();
        $this->assertNull($permintaan->pengiriman_id);
        $this->assertEquals(Permintaan::STATUS_DISETUJUI, $permintaan->status);
        $this->assertEquals(100, $stokPenyedia->fresh()->jumlah);
    }

    #[Test]
    public function pengiriman_cannot_be_created_for_rejected_persetujuan_or_deleted_after_diterima(): void
    {
        $ctx = $this->seedEndToEndContext();

        $permintaan = Permintaan::create([
            'faskes_id' => $ctx['faskesPeminta']->id,
            'urgensi_id' => $ctx['urgensi']->id,
            'user_id' => $ctx['pemintaUser']->id,
            'status' => Permintaan::STATUS_DIPROSES,
        ]);

        $rekomendasi = Rekomendasi::create([
            'permintaan_id' => $permintaan->id,
            'penyedia_faskes_id' => $ctx['faskesPenyedia']->id,
            'dinkes_user_id' => $ctx['dinkes']->id,
            'status' => Rekomendasi::STATUS_DITOLAK,
        ]);

        $persetujuanDitolak = Persetujuan::create([
            'rekomendasi_id' => $rekomendasi->id,
            'user_id' => $ctx['penyediaUser']->id,
            'status' => Persetujuan::STATUS_DITOLAK,
            'catatan' => 'Stok kosong',
        ]);

        $this->actingAs($ctx['penyediaUser'])->postJson('/api/pengiriman', [
            'persetujuan_id' => $persetujuanDitolak->id,
            'kurir_id' => $ctx['kurirAktif']->id,
        ])->assertUnprocessable();

        // Uji blokir hapus jika pengiriman sudah berstatus 'diterima'
        $persetujuanDitolak->update(['status' => Persetujuan::STATUS_DISETUJUI]);
        $pengiriman = Pengiriman::create([
            'persetujuan_id' => $persetujuanDitolak->id,
            'kurir_id' => $ctx['kurirAktif']->id,
            'user_id' => $ctx['penyediaUser']->id,
            'no_surat_jalan' => 'SJ-20261205-0777',
            'status' => Pengiriman::STATUS_DITERIMA,
        ]);
        $permintaan->update([
            'pengiriman_id' => $pengiriman->id,
            'status' => Permintaan::STATUS_DITERIMA,
        ]);

        $this->actingAs($ctx['penyediaUser'])
            ->deleteJson("/api/pengiriman/{$pengiriman->id}")
            ->assertUnprocessable();
    }
}
