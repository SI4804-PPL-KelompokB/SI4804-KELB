<?php

namespace Tests\Feature;

use App\Models\DrugCategory;
use App\Models\Faskes;
use App\Models\LogAktivitas;
use App\Models\Obat;
use App\Models\Penawaran;
use App\Models\PenawaranItem;
use App\Models\Stok;
use App\Models\Permintaan;
use App\Models\PermintaanItem;
use App\Models\Rekomendasi;
use App\Models\Urgensi;
use App\Models\User;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekomendasiDistribusiTest extends TestCase
{
    use RefreshDatabase;

    private function buatDataDasar(): array
    {
        $wilayahA = Wilayah::create(['nama_wilayah' => 'Zona Bandung Utara', 'deskripsi' => 'Utara']);
        $wilayahB = Wilayah::create(['nama_wilayah' => 'Zona Bandung Selatan', 'deskripsi' => 'Selatan']);

        $faskesPeminta = Faskes::create([
            'nama_faskes' => 'RSUD Kota Bandung',
            'jenis' => 'Rumah Sakit',
            'alamat' => 'Jl. Rumah Sakit No. 1',
            'kota' => 'Bandung',
            'telepon' => '022111111',
            'wilayah_id' => $wilayahA->id,
        ]);

        $faskesSatuWilayah = Faskes::create([
            'nama_faskes' => 'Puskesmas Sukajadi',
            'jenis' => 'Puskesmas',
            'alamat' => 'Jl. Sukajadi No. 10',
            'kota' => 'Bandung',
            'telepon' => '022222222',
            'wilayah_id' => $wilayahA->id,
        ]);

        $faskesBedaWilayah = Faskes::create([
            'nama_faskes' => 'Klinik Soreang',
            'jenis' => 'Klinik',
            'alamat' => 'Jl. Soreang No. 5',
            'kota' => 'Kabupaten Bandung',
            'telepon' => '022333333',
            'wilayah_id' => $wilayahB->id,
        ]);

        $urgensiKritis = Urgensi::create(['nama_level' => 'Kritis', 'batas_waktu_jam' => 2]);
        $urgensiSedang = Urgensi::create(['nama_level' => 'Sedang', 'batas_waktu_jam' => 24]);

        $kategori = DrugCategory::create(['name' => 'Antibiotik', 'description' => 'Obat antibiotik']);
        $obat = Obat::create([
            'kategori_id' => $kategori->id,
            'nama_obat' => 'Amoxicillin 500mg',
            'satuan' => 'Box',
            'komposisi' => 'Amoxicillin',
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $dinkes = User::factory()->create(['role' => 'dinkes', 'is_active' => true]);
        $faskesUser = User::factory()->create(['role' => 'faskes', 'faskes_id' => $faskesPeminta->id, 'is_active' => true]);
        $penyediaFaskesUser = User::factory()->create(['role' => 'faskes', 'faskes_id' => $faskesSatuWilayah->id, 'is_active' => true]);
        $kurirUser = User::factory()->create(['role' => 'penyedia', 'is_active' => true]);

        return compact(
            'wilayahA',
            'wilayahB',
            'faskesPeminta',
            'faskesSatuWilayah',
            'faskesBedaWilayah',
            'urgensiKritis',
            'urgensiSedang',
            'obat',
            'admin',
            'dinkes',
            'faskesUser',
            'penyediaFaskesUser',
            'kurirUser'
        );
    }

    public function test_pencocokan_memprioritaskan_wilayah_sama_stok_cukup_dan_fefo_serta_mengabaikan_expired(): void
    {
        $data = $this->buatDataDasar();

        $permintaan = Permintaan::create([
            'faskes_id' => $data['faskesPeminta']->id,
            'urgensi_id' => $data['urgensiKritis']->id,
            'user_id' => $data['faskesUser']->id,
            'status' => 'diajukan',
        ]);
        PermintaanItem::create([
            'permintaan_id' => $permintaan->id,
            'nama_obat' => 'Amoxicillin 500mg',
            'satuan' => 'Box',
            'qty' => 20,
        ]);

        $penawaranSatuWilayah = Penawaran::create([
            'faskes_id' => $data['faskesSatuWilayah']->id,
            'user_id' => $data['penyediaFaskesUser']->id,
            'judul' => 'Surplus Sukajadi',
            'status' => 'tersedia',
        ]);
        // Item valid FEFO dekat (20 hari lagi), stok cukup
        $itemFefoDekat = PenawaranItem::create([
            'penawaran_id' => $penawaranSatuWilayah->id,
            'obat_id' => $data['obat']->id,
            'jumlah' => 40,
            'tgl_kadaluwarsa' => Carbon::today()->addDays(20),
        ]);
        $stokFefoDekat = Stok::create([
            'faskes_id' => $data['faskesSatuWilayah']->id,
            'obat_id' => $data['obat']->id,
            'jumlah' => 40,
            'tgl_kadaluwarsa' => Carbon::today()->addDays(20),
            'no_batch' => 'AMX-UTARA-001',
        ]);
        $itemFefoDekat->update(['stok_id' => $stokFefoDekat->id]);

        // Item valid FEFO jauh (200 hari lagi), stok cukup
        $itemFefoJauh = PenawaranItem::create([
            'penawaran_id' => $penawaranSatuWilayah->id,
            'obat_id' => $data['obat']->id,
            'jumlah' => 40,
            'tgl_kadaluwarsa' => Carbon::today()->addDays(200),
        ]);
        $stokFefoJauh = Stok::create([
            'faskes_id' => $data['faskesSatuWilayah']->id,
            'obat_id' => $data['obat']->id,
            'jumlah' => 40,
            'tgl_kadaluwarsa' => Carbon::today()->addDays(200),
            'no_batch' => 'AMX-UTARA-002',
        ]);
        $itemFefoJauh->update(['stok_id' => $stokFefoJauh->id]);
        // Item expired (harus diabaikan)
        PenawaranItem::create([
            'penawaran_id' => $penawaranSatuWilayah->id,
            'obat_id' => $data['obat']->id,
            'jumlah' => 100,
            'tgl_kadaluwarsa' => Carbon::today()->subDay(),
        ]);
        // Item stok kurang dari qty diminta (harus diabaikan)
        $itemStokKurang = PenawaranItem::create([
            'penawaran_id' => $penawaranSatuWilayah->id,
            'obat_id' => $data['obat']->id,
            'jumlah' => 5,
            'tgl_kadaluwarsa' => Carbon::today()->addDays(15),
        ]);
        $stokKurang = Stok::create([
            'faskes_id' => $data['faskesSatuWilayah']->id,
            'obat_id' => $data['obat']->id,
            'jumlah' => 5,
            'tgl_kadaluwarsa' => Carbon::today()->addDays(15),
            'no_batch' => 'AMX-UTARA-003',
        ]);
        $itemStokKurang->update(['stok_id' => $stokKurang->id]);

        $penawaranBedaWilayah = Penawaran::create([
            'faskes_id' => $data['faskesBedaWilayah']->id,
            'user_id' => $data['dinkes']->id,
            'judul' => 'Surplus Soreang',
            'status' => 'tersedia',
        ]);
        $itemBedaWilayah = PenawaranItem::create([
            'penawaran_id' => $penawaranBedaWilayah->id,
            'obat_id' => $data['obat']->id,
            'jumlah' => 40,
            'tgl_kadaluwarsa' => Carbon::today()->addDays(20),
        ]);
        $stokBedaWilayah = Stok::create([
            'faskes_id' => $data['faskesBedaWilayah']->id,
            'obat_id' => $data['obat']->id,
            'jumlah' => 40,
            'tgl_kadaluwarsa' => Carbon::today()->addDays(20),
            'no_batch' => 'AMX-SELATAN-001',
        ]);
        $itemBedaWilayah->update(['stok_id' => $stokBedaWilayah->id]);

        $response = $this->actingAs($data['dinkes'])
            ->getJson("/api/permintaan/{$permintaan->id}/rekomendasi");

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.total_kandidat', 3);

        $kandidat = $response->json('data.kandidat_penyedia');
        $this->assertEquals($itemFefoDekat->id, $kandidat[0]['penawaran_item_id']);
        $this->assertTrue($kandidat[0]['satu_wilayah']);
        $this->assertGreaterThan($kandidat[2]['skor_kecocokan'], $kandidat[0]['skor_kecocokan']);
        $this->assertEquals($itemBedaWilayah->id, $kandidat[2]['penawaran_item_id']);
    }

    public function test_dinkes_dapat_menerbitkan_memperbarui_menyetujui_dan_menghapus_rekomendasi_dengan_log_aktivitas(): void
    {
        $data = $this->buatDataDasar();

        $permintaan = Permintaan::create([
            'faskes_id' => $data['faskesPeminta']->id,
            'urgensi_id' => $data['urgensiKritis']->id,
            'user_id' => $data['faskesUser']->id,
            'status' => 'diajukan',
        ]);
        PermintaanItem::create([
            'permintaan_id' => $permintaan->id,
            'nama_obat' => 'Amoxicillin 500mg',
            'satuan' => 'Box',
            'qty' => 10,
        ]);

        $penawaran = Penawaran::create([
            'faskes_id' => $data['faskesSatuWilayah']->id,
            'user_id' => $data['penyediaFaskesUser']->id,
            'judul' => 'Surplus',
            'status' => 'tersedia',
        ]);
        $penawaranItem = PenawaranItem::create([
            'penawaran_id' => $penawaran->id,
            'obat_id' => $data['obat']->id,
            'jumlah' => 30,
            'tgl_kadaluwarsa' => Carbon::today()->addDays(25),
        ]);
        $stokRekomendasi = Stok::create([
            'faskes_id' => $data['faskesSatuWilayah']->id,
            'obat_id' => $data['obat']->id,
            'jumlah' => 30,
            'tgl_kadaluwarsa' => Carbon::today()->addDays(25),
            'no_batch' => 'AMX-REKOM-001',
        ]);
        $penawaranItem->update(['stok_id' => $stokRekomendasi->id]);

        // 1. Tolak jika peminta dan penyedia sama
        $this->actingAs($data['dinkes'])
            ->postJson('/api/rekomendasi', [
                'permintaan_id' => $permintaan->id,
                'penyedia_faskes_id' => $data['faskesPeminta']->id,
            ])
            ->assertStatus(422);

        // 2. Terbitkan rekomendasi
        $storeRes = $this->actingAs($data['dinkes'])
            ->postJson('/api/rekomendasi', [
                'permintaan_id' => $permintaan->id,
                'penyedia_faskes_id' => $data['faskesSatuWilayah']->id,
                'penawaran_item_id' => $penawaranItem->id,
            ]);

        $storeRes->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', Rekomendasi::STATUS_MENUNGGU);

        $this->assertDatabaseHas('inbox', [
            'penerima_id' => $data['penyediaFaskesUser']->id,
            'is_read' => false,
        ]);

        $rekomendasiId = $storeRes->json('data.id');
        $this->assertEquals('diproses', $permintaan->fresh()->status);
        $this->assertGreaterThan(0, $storeRes->json('data.skor_kecocokan'));
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'BUAT_REKOMENDASI_DISTRIBUSI',
            'tabel_terkait' => 'rekomendasi',
            'id_referensi' => $rekomendasiId,
        ]);

        // 3. Faskes peminta tidak boleh menyetujui rekomendasi untuk dirinya sendiri
        $this->actingAs($data['faskesUser'])
            ->patchJson("/api/rekomendasi/{$rekomendasiId}/status", ['status' => 'disetujui'])
            ->assertStatus(403);

        // 4. Faskes penyedia terkait boleh menyetujui
        $this->actingAs($data['penyediaFaskesUser'])
            ->patchJson("/api/rekomendasi/{$rekomendasiId}/status", ['status' => 'disetujui'])
            ->assertOk()
            ->assertJsonPath('data.status', Rekomendasi::STATUS_DISETUJUI);

        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'SETUJUI_REKOMENDASI_DISTRIBUSI',
            'id_referensi' => $rekomendasiId,
        ]);
        $this->assertDatabaseHas('persetujuan', [
            'rekomendasi_id' => $rekomendasiId,
            'user_id' => $data['penyediaFaskesUser']->id,
            'status' => 'disetujui',
        ]);

        // PBI-13 membaca keputusan supplier yang dicatat dari alur rekomendasi.
        $this->actingAs($data['penyediaFaskesUser'])
            ->getJson('/api/persetujuan')
            ->assertOk()
            ->assertJsonPath('data.0.rekomendasi_id', $rekomendasiId);

        // 5. Admin dapat menghapus rekomendasi
        $this->actingAs($data['admin'])
            ->deleteJson("/api/rekomendasi/{$rekomendasiId}")
            ->assertOk();

        $this->assertDatabaseMissing('rekomendasi', ['id' => $rekomendasiId]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'HAPUS_REKOMENDASI_DISTRIBUSI',
            'id_referensi' => $rekomendasiId,
        ]);
    }

    public function test_otorisasi_role_api_dan_halaman_web_rekomendasi_distribusi(): void
    {
        $data = $this->buatDataDasar();

        // Guest ditolak
        $this->getJson('/api/rekomendasi-distribusi')->assertStatus(401);
        $this->get('/rekomendasi-distribusi')->assertRedirect('/login');

        // Role penyedia ditolak
        $this->actingAs($data['kurirUser'])
            ->getJson('/api/rekomendasi-distribusi')
            ->assertStatus(403);
        $this->actingAs($data['kurirUser'])
            ->get('/rekomendasi-distribusi')
            ->assertRedirect('/penyedia/dashboard');

        // Role faskes tidak bisa membuat rekomendasi baru
        $this->actingAs($data['faskesUser'])
            ->postJson('/api/rekomendasi', [
                'permintaan_id' => 1,
                'penyedia_faskes_id' => $data['faskesSatuWilayah']->id,
            ])
            ->assertStatus(403);

        // Halaman web dapat diakses oleh admin, dinkes, dan faskes
        $this->actingAs($data['admin'])
            ->get('/rekomendasi-distribusi')
            ->assertOk()
            ->assertSee('Rekomendasi Distribusi Obat');

        $this->actingAs($data['dinkes'])
            ->get('/rekomendasi-distribusi')
            ->assertOk()
            ->assertSee('Rekomendasi Distribusi Obat');

        $this->actingAs($data['faskesUser'])
            ->get('/rekomendasi-distribusi')
            ->assertOk()
            ->assertSee('Mode Pantau Faskes');
    }
}
