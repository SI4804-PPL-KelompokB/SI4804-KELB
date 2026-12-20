<?php

namespace Tests\Feature;

use App\Models\BeritaAcaraPenerimaan;
use App\Models\BeritaAcaraPenerimaanItem;
use App\Models\DrugCategory;
use App\Models\Faskes;
use App\Models\Kendaraan;
use App\Models\LaporanObatBermasalah;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LaporanObatBermasalahApiTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private function seedContext(bool $bapFinal = true): array
    {
        $seq = ++$this->seq;

        $wilayah = Wilayah::create(['nama_wilayah' => "Zona Bandung Selatan {$seq}", 'deskripsi' => 'Selatan']);

        $faskesPeminta = Faskes::create([
            'nama_faskes' => "Puskesmas Peminta {$seq}",
            'jenis' => 'Puskesmas',
            'alamat' => 'Jl. Peminta No. 1',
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

        $penyediaLainFaskes = Faskes::create([
            'nama_faskes' => "Gudang Penyedia Lain {$seq}",
            'jenis' => 'Gudang Farmasi',
            'alamat' => 'Jl. Lain No. 4',
            'kota' => 'Kota Bandung',
            'wilayah_id' => $wilayah->id,
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $dinkes = User::factory()->create(['role' => 'dinkes', 'is_active' => true]);
        $peminta = User::factory()->create(['role' => 'faskes', 'faskes_id' => $faskesPeminta->id, 'is_active' => true]);
        $penyedia = User::factory()->create(['role' => 'penyedia', 'faskes_id' => $faskesPenyedia->id, 'is_active' => true]);
        $faskesLainUser = User::factory()->create(['role' => 'faskes', 'faskes_id' => $faskesLain->id, 'is_active' => true]);
        $penyediaLainUser = User::factory()->create(['role' => 'penyedia', 'faskes_id' => $penyediaLainFaskes->id, 'is_active' => true]);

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
            'status' => Permintaan::STATUS_DITERIMA,
        ]);

        $permintaanItem = PermintaanItem::create([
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
            'skor_kecocokan' => 95,
            'status' => Rekomendasi::STATUS_DISETUJUI,
        ]);

        $persetujuan = Persetujuan::create([
            'rekomendasi_id' => $rekomendasi->id,
            'user_id' => $penyedia->id,
            'status' => Persetujuan::STATUS_DISETUJUI,
        ]);

        $kurir = Kendaraan::create([
            'faskes_id' => $faskesPenyedia->id,
            'nama_kurir' => 'Budi Santoso',
            'jenis_kendaraan' => 'Mobil Box',
            'plat_nomor' => "D 88{$seq}0 AB",
            'nomor_telepon' => '081234567890',
            'status' => 'aktif',
        ]);

        $pengiriman = Pengiriman::create([
            'persetujuan_id' => $persetujuan->id,
            'kurir_id' => $kurir->id,
            'user_id' => $penyedia->id,
            'no_surat_jalan' => sprintf('SJ-20261219-%04d', $seq),
            'tgl_kirim' => now()->subHours(4),
            'estimasi_tiba' => now()->subHours(2),
            'status' => Pengiriman::STATUS_DITERIMA,
        ]);

        $permintaan->update(['pengiriman_id' => $pengiriman->id]);

        $bap = BeritaAcaraPenerimaan::create([
            'pengiriman_id' => $pengiriman->id,
            'user_id' => $peminta->id,
            'no_berita_acara' => sprintf('BAP-20261219-%04d', $seq),
            'tgl_penerimaan' => now()->subHour(),
            'status' => $bapFinal ? BeritaAcaraPenerimaan::STATUS_FINAL : BeritaAcaraPenerimaan::STATUS_DRAFT,
            'finalized_at' => $bapFinal ? now()->subMinutes(30) : null,
        ]);

        $bapItemRusak = BeritaAcaraPenerimaanItem::create([
            'berita_acara_id' => $bap->id,
            'permintaan_item_id' => $permintaanItem->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'satuan' => 'Ampul',
            'qty_dikirim' => 0,
            'qty_diterima' => 5,
            'kondisi' => BeritaAcaraPenerimaanItem::KONDISI_RUSAK,
            'catatan' => '5 ampul pecah',
        ]);

        return compact(
            'admin',
            'dinkes',
            'peminta',
            'penyedia',
            'faskesLainUser',
            'penyediaLainUser',
            'pengiriman',
            'bap',
            'bapItemRusak'
        );
    }

    #[Test]
    public function alur_lengkap_pelaporan_ubah_ganti_foto_dan_tindak_lanjut_hingga_retur_selesai(): void
    {
        Storage::fake('local');
        $ctx = $this->seedContext(true);

        // 18a: Faskes peminta membuat laporan beserta foto bukti
        $foto1 = UploadedFile::fake()->create('ampul-pecah-1.jpg', 150, 'image/jpeg');

        $createRes = $this->actingAs($ctx['peminta'])->post('/api/laporan-obat-bermasalah', [
            'berita_acara_id' => $ctx['bap']->id,
            'berita_acara_item_id' => $ctx['bapItemRusak']->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'satuan' => 'Ampul',
            'jumlah_bermasalah' => 5,
            'kategori_masalah' => LaporanObatBermasalah::KATEGORI_RUSAK,
            'deskripsi' => '5 ampul pecah di dalam kotak pengiriman.',
            'foto_bukti' => $foto1,
        ], ['Accept' => 'application/json']);

        $createRes->assertCreated()
            ->assertJsonPath('data.status', LaporanObatBermasalah::STATUS_DILAPORKAN)
            ->assertJsonPath('data.kategori_masalah', LaporanObatBermasalah::KATEGORI_RUSAK)
            ->assertJsonPath('data.foto_bukti.nama', 'ampul-pecah-1.jpg');

        $laporanId = $createRes->json('data.id');

        // Akses foto bukti oleh pihak berwenang & ditolak untuk faskes lain
        $this->actingAs($ctx['peminta'])->get("/api/laporan-obat-bermasalah/{$laporanId}/foto")->assertOk();
        $this->actingAs($ctx['penyedia'])->get("/api/laporan-obat-bermasalah/{$laporanId}/foto")->assertOk();
        $this->actingAs($ctx['dinkes'])->get("/api/laporan-obat-bermasalah/{$laporanId}/foto")->assertOk();
        $this->actingAs($ctx['faskesLainUser'])->get("/api/laporan-obat-bermasalah/{$laporanId}/foto")->assertForbidden();

        // 18c: Faskes peminta mengubah laporan & mengganti foto bukti selama status masih dilaporkan
        $foto2 = UploadedFile::fake()->create('ampul-pecah-2.png', 180, 'image/png');

        $updateRes = $this->actingAs($ctx['peminta'])->post("/api/laporan-obat-bermasalah/{$laporanId}", [
            '_method' => 'PUT',
            'nama_obat' => 'Epinefrin 1mg/mL',
            'satuan' => 'Ampul',
            'jumlah_bermasalah' => 4,
            'kategori_masalah' => LaporanObatBermasalah::KATEGORI_RUSAK,
            'deskripsi' => 'Revisi: ternyata 4 ampul yang pecah.',
            'foto_bukti' => $foto2,
        ], ['Accept' => 'application/json']);

        $updateRes->assertOk()
            ->assertJsonPath('data.jumlah_bermasalah', 4)
            ->assertJsonPath('data.foto_bukti.nama', 'ampul-pecah-2.png');

        // Penyedia menanggapi -> status: ditanggapi
        $this->actingAs($ctx['penyedia'])
            ->patchJson("/api/laporan-obat-bermasalah/{$laporanId}/tanggapi", [
                'status' => LaporanObatBermasalah::STATUS_DITANGGAPI,
                'tanggapan' => 'Laporan diterima, sedang menyiapkan obat pengganti.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', LaporanObatBermasalah::STATUS_DITANGGAPI);

        // Setelah ditanggapi, faskes peminta tidak boleh mengubah maupun membatalkan laporan (409)
        $this->actingAs($ctx['peminta'])->putJson("/api/laporan-obat-bermasalah/{$laporanId}", [
            'nama_obat' => 'Epinefrin 1mg/mL',
            'jumlah_bermasalah' => 3,
            'kategori_masalah' => 'rusak',
            'deskripsi' => 'Coba ubah setelah ditanggapi',
        ])->assertStatus(409);

        $this->actingAs($ctx['peminta'])->deleteJson("/api/laporan-obat-bermasalah/{$laporanId}")
            ->assertStatus(409);

        // Tidak boleh mundur status (422)
        $this->actingAs($ctx['penyedia'])
            ->patchJson("/api/laporan-obat-bermasalah/{$laporanId}/tanggapi", [
                'status' => LaporanObatBermasalah::STATUS_DITANGGAPI,
                'tanggapan' => 'Status sama tidak boleh',
            ])
            ->assertStatus(422);

        // Dinkes memperbarui status ke proses_retur lalu selesai
        $this->actingAs($ctx['dinkes'])
            ->patchJson("/api/laporan-obat-bermasalah/{$laporanId}/tanggapi", [
                'status' => LaporanObatBermasalah::STATUS_PROSES_RETUR,
                'tanggapan' => 'Kurir sedang menjemput obat rusak.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', LaporanObatBermasalah::STATUS_PROSES_RETUR);

        $this->actingAs($ctx['penyedia'])
            ->patchJson("/api/laporan-obat-bermasalah/{$laporanId}/tanggapi", [
                'status' => LaporanObatBermasalah::STATUS_SELESAI,
                'tanggapan' => '4 ampul pengganti sudah diterima faskes.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', LaporanObatBermasalah::STATUS_SELESAI);

        // Setelah selesai, terkunci (409)
        $this->actingAs($ctx['dinkes'])
            ->patchJson("/api/laporan-obat-bermasalah/{$laporanId}/tanggapi", [
                'status' => LaporanObatBermasalah::STATUS_SELESAI,
                'tanggapan' => 'Coba ubah lagi',
            ])
            ->assertStatus(409);

        // Audit trail tercatat di log_aktivitas
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'buat_laporan_obat_bermasalah',
            'tabel_terkait' => 'laporan_obat_bermasalah',
            'id_referensi' => $laporanId,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'ubah_laporan_obat_bermasalah',
            'tabel_terkait' => 'laporan_obat_bermasalah',
            'id_referensi' => $laporanId,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'tanggapi_laporan_obat_bermasalah',
            'tabel_terkait' => 'laporan_obat_bermasalah',
            'id_referensi' => $laporanId,
        ]);
    }

    #[Test]
    public function faskes_peminta_dapat_membuat_tanpa_foto_dan_membatalkan_sebelum_ditanggapi(): void
    {
        $ctx = $this->seedContext(true);

        // Foto bukti opsional untuk sementara
        $res = $this->actingAs($ctx['peminta'])->postJson('/api/laporan-obat-bermasalah', [
            'berita_acara_id' => $ctx['bap']->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'satuan' => 'Ampul',
            'jumlah_bermasalah' => 2,
            'kategori_masalah' => LaporanObatBermasalah::KATEGORI_KADALUARSA,
            'deskripsi' => 'Tanggal kadaluarsa sudah lewat bulan lalu.',
        ])->assertCreated();

        $laporanId = $res->json('data.id');

        // 18d: Batalkan laporan selama masih dilaporkan
        $this->actingAs($ctx['peminta'])
            ->deleteJson("/api/laporan-obat-bermasalah/{$laporanId}")
            ->assertOk();

        $this->assertDatabaseMissing('laporan_obat_bermasalah', ['id' => $laporanId]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'hapus_laporan_obat_bermasalah',
            'tabel_terkait' => 'laporan_obat_bermasalah',
            'id_referensi' => $laporanId,
        ]);
    }

    #[Test]
    public function hak_akses_per_role_ditegakkan_dengan_ketat(): void
    {
        $ctx = $this->seedContext(true);

        $payload = [
            'berita_acara_id' => $ctx['bap']->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'jumlah_bermasalah' => 3,
            'kategori_masalah' => LaporanObatBermasalah::KATEGORI_TIDAK_SESUAI,
            'deskripsi' => 'Dosis berbeda dari surat jalan.',
        ];

        // Selain faskes peminta dilarang membuat laporan
        $this->actingAs($ctx['faskesLainUser'])->postJson('/api/laporan-obat-bermasalah', $payload)->assertForbidden();
        $this->actingAs($ctx['penyedia'])->postJson('/api/laporan-obat-bermasalah', $payload)->assertForbidden();
        $this->actingAs($ctx['dinkes'])->postJson('/api/laporan-obat-bermasalah', $payload)->assertForbidden();

        // Buat oleh faskes peminta
        $laporanId = $this->actingAs($ctx['peminta'])->postJson('/api/laporan-obat-bermasalah', $payload)
            ->assertCreated()
            ->json('data.id');

        // 18b: Faskes lain & penyedia lain ditolak melihat detail dan tidak muncul di daftar
        $this->actingAs($ctx['faskesLainUser'])->getJson("/api/laporan-obat-bermasalah/{$laporanId}")->assertForbidden();
        $this->actingAs($ctx['faskesLainUser'])->getJson('/api/laporan-obat-bermasalah')->assertOk()->assertJsonCount(0, 'data');

        $this->actingAs($ctx['penyediaLainUser'])->getJson("/api/laporan-obat-bermasalah/{$laporanId}")->assertForbidden();
        $this->actingAs($ctx['penyediaLainUser'])->getJson('/api/laporan-obat-bermasalah')->assertOk()->assertJsonCount(0, 'data');

        // Faskes peminta & penyedia lain tidak boleh menanggapi
        $tanggapiPayload = ['status' => 'ditanggapi', 'tanggapan' => 'Test'];
        $this->actingAs($ctx['peminta'])->patchJson("/api/laporan-obat-bermasalah/{$laporanId}/tanggapi", $tanggapiPayload)->assertForbidden();
        $this->actingAs($ctx['penyediaLainUser'])->patchJson("/api/laporan-obat-bermasalah/{$laporanId}/tanggapi", $tanggapiPayload)->assertForbidden();

        // Penyedia & Dinkes tidak boleh edit / hapus laporan milik faskes
        foreach ([$ctx['faskesLainUser'], $ctx['penyedia'], $ctx['dinkes']] as $user) {
            $this->actingAs($user)->putJson("/api/laporan-obat-bermasalah/{$laporanId}", $payload)->assertForbidden();
            $this->actingAs($user)->deleteJson("/api/laporan-obat-bermasalah/{$laporanId}")->assertForbidden();
        }
    }

    #[Test]
    public function validasi_berita_acara_final_dan_input_berjalan(): void
    {
        // BAP masih draft -> ditolak 422
        $ctxDraft = $this->seedContext(false);
        $this->actingAs($ctxDraft['peminta'])->postJson('/api/laporan-obat-bermasalah', [
            'berita_acara_id' => $ctxDraft['bap']->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'jumlah_bermasalah' => 2,
            'kategori_masalah' => 'rusak',
            'deskripsi' => 'Draft belum final',
        ])->assertStatus(422);

        $ctx = $this->seedContext(true);

        // Jumlah bermasalah < 1 -> ditolak 422
        $this->actingAs($ctx['peminta'])->postJson('/api/laporan-obat-bermasalah', [
            'berita_acara_id' => $ctx['bap']->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'jumlah_bermasalah' => 0,
            'kategori_masalah' => 'rusak',
            'deskripsi' => 'Jumlah nol',
        ])->assertStatus(422)->assertJsonValidationErrors(['jumlah_bermasalah']);

        // Kategori tidak valid -> ditolak 422
        $this->actingAs($ctx['peminta'])->postJson('/api/laporan-obat-bermasalah', [
            'berita_acara_id' => $ctx['bap']->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'jumlah_bermasalah' => 1,
            'kategori_masalah' => 'hilang',
            'deskripsi' => 'Kategori salah',
        ])->assertStatus(422)->assertJsonValidationErrors(['kategori_masalah']);
    }

    #[Test]
    public function halaman_web_pelaporan_obat_bermasalah_dapat_diakses(): void
    {
        $ctx = $this->seedContext(true);

        $laporanId = $this->actingAs($ctx['peminta'])->postJson('/api/laporan-obat-bermasalah', [
            'berita_acara_id' => $ctx['bap']->id,
            'nama_obat' => 'Epinefrin 1mg/mL',
            'jumlah_bermasalah' => 1,
            'kategori_masalah' => 'rusak',
            'deskripsi' => 'Ampul retak',
        ])->assertCreated()->json('data.id');

        $this->actingAs($ctx['peminta'])->get('/laporan-obat-bermasalah')->assertOk();
        $this->actingAs($ctx['peminta'])->get("/laporan-obat-bermasalah/{$laporanId}")->assertOk();
        $this->actingAs($ctx['penyedia'])->get('/laporan-obat-bermasalah')->assertOk();
        $this->actingAs($ctx['dinkes'])->get('/laporan-obat-bermasalah')->assertOk();
    }
}
