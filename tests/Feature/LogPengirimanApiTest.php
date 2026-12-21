<?php

namespace Tests\Feature;

use App\Models\DrugCategory;
use App\Models\Faskes;
use App\Models\Kendaraan;
use App\Models\LogPengiriman;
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

class LogPengirimanApiTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private function seedContext(): array
    {
        $seq = ++$this->seq;

        $wilayah = Wilayah::create(['nama_wilayah' => "Zona Tracking {$seq}", 'deskripsi' => 'Zona uji']);

        $faskesPeminta = Faskes::create([
            'nama_faskes' => "Puskesmas Tujuan {$seq}",
            'jenis' => 'Puskesmas',
            'alamat' => 'Jl. Tujuan No. 1',
            'kota' => 'Kota Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $faskesPenyedia = Faskes::create([
            'nama_faskes' => "Gudang Penyedia {$seq}",
            'jenis' => 'Gudang Farmasi',
            'alamat' => 'Jl. Penyedia No. 2',
            'kota' => 'Kota Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $faskesLain = Faskes::create([
            'nama_faskes' => "Puskesmas Lain {$seq}",
            'jenis' => 'Puskesmas',
            'alamat' => 'Jl. Lain No. 3',
            'kota' => 'Kota Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $dinkes = User::factory()->create(['role' => 'dinkes', 'is_active' => true]);
        $peminta = User::factory()->create(['role' => 'faskes', 'faskes_id' => $faskesPeminta->id, 'is_active' => true]);
        $penyedia = User::factory()->create(['role' => 'penyedia', 'faskes_id' => $faskesPenyedia->id, 'is_active' => true]);
        $lain = User::factory()->create(['role' => 'faskes', 'faskes_id' => $faskesLain->id, 'is_active' => true]);

        $urgensi = Urgensi::create(['nama_level' => "Kritis {$seq}", 'batas_waktu_jam' => 4]);
        $kategori = DrugCategory::create(['name' => "Injeksi {$seq}", 'description' => 'Injeksi darurat']);
        $obat = Obat::create([
            'kategori_id' => $kategori->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'satuan' => 'Ampul',
            'komposisi' => 'Epinefrin',
        ]);

        $permintaan = Permintaan::create([
            'faskes_id' => $faskesPeminta->id,
            'urgensi_id' => $urgensi->id,
            'user_id' => $peminta->id,
            'status' => Permintaan::STATUS_DIKIRIM,
        ]);

        PermintaanItem::create([
            'permintaan_id' => $permintaan->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'satuan' => 'Ampul',
            'qty' => 100,
        ]);

        $penawaran = Penawaran::create([
            'faskes_id' => $faskesPenyedia->id,
            'user_id' => $penyedia->id,
            'judul' => "Surplus Epinefrin {$seq}",
            'status' => Penawaran::STATUS_TERSEDIA,
        ]);

        $penawaranItem = PenawaranItem::create([
            'penawaran_id' => $penawaran->id,
            'obat_id' => $obat->id,
            'jumlah' => 150,
            'tgl_kadaluwarsa' => now()->addYear()->toDateString(),
        ]);

        $rekomendasi = Rekomendasi::create([
            'permintaan_id' => $permintaan->id,
            'penyedia_faskes_id' => $faskesPenyedia->id,
            'penawaran_item_id' => $penawaranItem->id,
            'dinkes_user_id' => $dinkes->id,
            'skor_kecocokan' => 92,
            'status' => Rekomendasi::STATUS_DISETUJUI,
        ]);

        $persetujuan = Persetujuan::create([
            'rekomendasi_id' => $rekomendasi->id,
            'user_id' => $penyedia->id,
            'status' => Persetujuan::STATUS_DISETUJUI,
        ]);

        $kurir = Kendaraan::create([
            'faskes_id' => $faskesPenyedia->id,
            'nama_kurir' => 'Ahmad Suryadi',
            'jenis_kendaraan' => 'Ambulans',
            'plat_nomor' => "D 12{$seq}4 MED",
            'nomor_telepon' => '081234567890',
            'status' => 'aktif',
        ]);

        $pengiriman = Pengiriman::create([
            'persetujuan_id' => $persetujuan->id,
            'kurir_id' => $kurir->id,
            'user_id' => $penyedia->id,
            'no_surat_jalan' => sprintf('SJ-20261219-%04d', $seq),
            'tgl_kirim' => now()->subHours(3),
            'estimasi_tiba' => now()->addHour(),
            'status' => Pengiriman::STATUS_DIKIRIM,
        ]);

        $permintaan->update(['pengiriman_id' => $pengiriman->id]);

        return compact('admin', 'dinkes', 'peminta', 'penyedia', 'lain', 'pengiriman');
    }

    #[Test]
    public function alur_lengkap_empat_tahap_tracking_ubah_dan_hapus_berjalan(): void
    {
        $ctx = $this->seedContext();
        $pid = $ctx['pengiriman']->id;

        $t1 = Carbon::now()->subHours(4)->format('Y-m-d H:i:s');
        $t2 = Carbon::now()->subHours(3)->format('Y-m-d H:i:s');
        $t3 = Carbon::now()->subHours(2)->format('Y-m-d H:i:s');
        $t4 = Carbon::now()->subHour()->format('Y-m-d H:i:s');

        // 1. Penyedia mencatat 3 tahap awal secara berurutan
        $log1 = $this->actingAs($ctx['penyedia'])->postJson('/api/log-pengiriman', [
            'pengiriman_id' => $pid,
            'status' => LogPengiriman::STATUS_DISETUJUI,
            'keterangan' => 'Permintaan disetujui penyedia',
            'waktu_update' => $t1,
        ])->assertCreated()->json('data.id');

        $log2 = $this->actingAs($ctx['penyedia'])->postJson('/api/log-pengiriman', [
            'pengiriman_id' => $pid,
            'status' => LogPengiriman::STATUS_SURAT_JALAN_TERBIT,
            'keterangan' => 'Surat jalan dicetak',
            'waktu_update' => $t2,
        ])->assertCreated()->json('data.id');

        $log3 = $this->actingAs($ctx['penyedia'])->postJson('/api/log-pengiriman', [
            'pengiriman_id' => $pid,
            'status' => LogPengiriman::STATUS_DALAM_PERJALANAN,
            'keterangan' => 'Kurir berangkat menuju lokasi',
            'waktu_update' => $t3,
        ])->assertCreated()->json('data.id');

        // Sinkronisasi status pengiriman -> dalam_perjalanan
        $this->assertEquals(Pengiriman::STATUS_DALAM_PERJALANAN, $ctx['pengiriman']->fresh()->status);

        // 2. Ubah keterangan & waktu pada log2 (di antara t1 dan t3)
        $t2Baru = Carbon::now()->subHours(3)->addMinutes(15)->format('Y-m-d H:i:s');
        $this->actingAs($ctx['penyedia'])->putJson("/api/log-pengiriman/{$log2}", [
            'waktu_update' => $t2Baru,
            'keterangan' => 'Surat jalan diverifikasi ulang',
        ])->assertOk()->assertJsonPath('data.keterangan', 'Surat jalan diverifikasi ulang');

        // Tolak ubah waktu log2 menjadi lebih awal dari log1 (422)
        $this->actingAs($ctx['penyedia'])->putJson("/api/log-pengiriman/{$log2}", [
            'waktu_update' => Carbon::now()->subHours(5)->format('Y-m-d H:i:s'),
        ])->assertStatus(422);

        // Tolak hapus log tengah (bukan terakhir) -> 409
        $this->actingAs($ctx['penyedia'])->deleteJson("/api/log-pengiriman/{$log1}")->assertStatus(409);

        // 3. Faskes tujuan mencatat tahap "Barang Diterima"
        $log4 = $this->actingAs($ctx['peminta'])->postJson('/api/log-pengiriman', [
            'pengiriman_id' => $pid,
            'status' => LogPengiriman::STATUS_DITERIMA,
            'keterangan' => 'Diterima di instalasi farmasi',
            'waktu_update' => $t4,
        ])->assertCreated()->json('data.id');

        $this->assertEquals(Pengiriman::STATUS_DITERIMA, $ctx['pengiriman']->fresh()->status);

        // Timeline mengembalikan barang_diterima = true
        $this->actingAs($ctx['peminta'])
            ->getJson("/api/log-pengiriman?pengiriman_id={$pid}")
            ->assertOk()
            ->assertJsonPath('data.barang_diterima', true)
            ->assertJsonCount(4, 'data.timeline');

        // 4. Hapus status terakhir ("diterima") mengembalikan pengiriman.status ke dalam_perjalanan
        $this->actingAs($ctx['peminta'])->deleteJson("/api/log-pengiriman/{$log4}")->assertOk();
        $this->assertEquals(Pengiriman::STATUS_DALAM_PERJALANAN, $ctx['pengiriman']->fresh()->status);

        // Audit trail tercatat di log_aktivitas
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'tambah_log_pengiriman',
            'tabel_terkait' => 'log_pengiriman',
            'id_referensi' => $log3,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'ubah_log_pengiriman',
            'tabel_terkait' => 'log_pengiriman',
            'id_referensi' => $log2,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'hapus_log_pengiriman',
            'tabel_terkait' => 'log_pengiriman',
            'id_referensi' => $log4,
        ]);
    }

    #[Test]
    public function hak_akses_dan_validasi_urutan_status_tracking_ditegakkan(): void
    {
        $ctx = $this->seedContext();
        $pid = $ctx['pengiriman']->id;

        // Faskes lain ditolak melihat timeline (403)
        $this->actingAs($ctx['lain'])->getJson("/api/log-pengiriman?pengiriman_id={$pid}")->assertForbidden();

        // Dinkes & Admin boleh melihat timeline, tapi dilarang menambah status (403)
        $this->actingAs($ctx['dinkes'])->getJson("/api/log-pengiriman?pengiriman_id={$pid}")->assertOk();
        $this->actingAs($ctx['admin'])->getJson("/api/log-pengiriman?pengiriman_id={$pid}")->assertOk();
        $this->actingAs($ctx['dinkes'])->postJson('/api/log-pengiriman', [
            'pengiriman_id' => $pid,
            'status' => LogPengiriman::STATUS_DISETUJUI,
        ])->assertForbidden();

        // Faskes peminta tidak boleh mencatat status tahap penyedia (403)
        $this->actingAs($ctx['peminta'])->postJson('/api/log-pengiriman', [
            'pengiriman_id' => $pid,
            'status' => LogPengiriman::STATUS_DISETUJUI,
        ])->assertForbidden();

        // Urutan lompat (langsung surat_jalan_terbit tanpa disetujui) ditolak (422)
        $this->actingAs($ctx['penyedia'])->postJson('/api/log-pengiriman', [
            'pengiriman_id' => $pid,
            'status' => LogPengiriman::STATUS_SURAT_JALAN_TERBIT,
        ])->assertStatus(422);

        // Penyedia tidak boleh mencatat status "diterima" (403)
        $this->actingAs($ctx['penyedia'])->postJson('/api/log-pengiriman', [
            'pengiriman_id' => $pid,
            'status' => LogPengiriman::STATUS_DITERIMA,
        ])->assertForbidden();
    }

    #[Test]
    public function halaman_web_tracking_dapat_diakses(): void
    {
        $ctx = $this->seedContext();
        $pid = $ctx['pengiriman']->id;

        $this->actingAs($ctx['penyedia'])->get("/pengiriman/{$pid}/tracking")->assertOk();
        $this->actingAs($ctx['peminta'])->get("/pengiriman/{$pid}/tracking")->assertOk();
        $this->actingAs($ctx['dinkes'])->get("/pengiriman/{$pid}/tracking")->assertOk();
    }
}
