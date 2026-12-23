<?php

namespace Tests\Feature;

use App\Models\BeritaAcaraPenerimaan;
use App\Models\BeritaAcaraPenerimaanItem;
use App\Models\DrugCategory;
use App\Models\Faskes;
use App\Models\Kendaraan;
use App\Models\LogAktivitas;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BeritaAcaraApiTest extends TestCase
{
    use RefreshDatabase;

    private int $seedSeq = 0;

    private function seedContext(bool $sudahDiterima = true): array
    {
        $seq = ++$this->seedSeq;

        $wilayah = Wilayah::create(['nama_wilayah' => "Zona Bandung Utara {$seq}", 'deskripsi' => 'Utara']);

        $faskesPeminta = Faskes::create([
            'nama_faskes' => 'Puskesmas Ciumbuleuit',
            'jenis' => 'Puskesmas',
            'alamat' => 'Jl. Ciumbuleuit No. 10',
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

        $faskesLain = Faskes::create([
            'nama_faskes' => 'Puskesmas Coblong',
            'jenis' => 'Puskesmas',
            'alamat' => 'Jl. Coblong No. 5',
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
            'catatan' => 'Permintaan darurat IGD',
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
            'judul' => 'Surplus Epinefrin',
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
            'skor_kecocokan' => 92.5,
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
            'plat_nomor' => "D 914{$seq} AB",
            'nomor_telepon' => '081234567890',
            'status' => 'aktif',
        ]);

        $pengiriman = Pengiriman::create([
            'persetujuan_id' => $persetujuan->id,
            'kurir_id' => $kurir->id,
            'user_id' => $penyedia->id,
            'no_surat_jalan' => sprintf('SJ-20261218-%04d', $seq),
            'tgl_kirim' => now()->subHours(3),
            'estimasi_tiba' => now()->subHour(),
            'status' => $sudahDiterima ? Pengiriman::STATUS_DITERIMA : Pengiriman::STATUS_DALAM_PERJALANAN,
        ]);

        $permintaan->update(['pengiriman_id' => $pengiriman->id]);

        $logDiterima = null;
        if ($sudahDiterima) {
            LogPengiriman::create([
                'pengiriman_id' => $pengiriman->id,
                'user_id' => $penyedia->id,
                'status' => LogPengiriman::STATUS_DISETUJUI,
                'waktu_update' => now()->subHours(4),
            ]);
            LogPengiriman::create([
                'pengiriman_id' => $pengiriman->id,
                'user_id' => $penyedia->id,
                'status' => LogPengiriman::STATUS_SURAT_JALAN_TERBIT,
                'waktu_update' => now()->subHours(3),
            ]);
            LogPengiriman::create([
                'pengiriman_id' => $pengiriman->id,
                'user_id' => $penyedia->id,
                'status' => LogPengiriman::STATUS_DALAM_PERJALANAN,
                'waktu_update' => now()->subHours(2),
            ]);
            $logDiterima = LogPengiriman::create([
                'pengiriman_id' => $pengiriman->id,
                'user_id' => $peminta->id,
                'status' => LogPengiriman::STATUS_DITERIMA,
                'waktu_update' => now()->subHour(),
            ]);
        }

        return compact(
            'admin',
            'dinkes',
            'peminta',
            'penyedia',
            'lain',
            'permintaan',
            'permintaanItem',
            'pengiriman',
            'logDiterima'
        );
    }

    #[Test]
    public function faskes_peminta_dapat_membuat_mengubah_memfinalkan_dan_mengakses_lampiran_berita_acara(): void
    {
        Storage::fake('local');
        $ctx = $this->seedContext(true);

        // 17a: Buat berita acara sebagai draft dengan 2 baris (baik & rusak) + lampiran PDF
        $file = UploadedFile::fake()->create('bukti-terima.pdf', 120, 'application/pdf');

        $createRes = $this->actingAs($ctx['peminta'])->post('/api/berita-acara', [
            'pengiriman_id' => $ctx['pengiriman']->id,
            'catatan' => 'Diterima dengan 5 ampul pecah',
            'lampiran' => $file,
            'items' => json_encode([
                [
                    'permintaan_item_id' => $ctx['permintaanItem']->id,
                    'nama_obat' => 'Epinefrin 1mg/mL',
                    'satuan' => 'Ampul',
                    'qty_dikirim' => 100,
                    'qty_diterima' => 95,
                    'kondisi' => BeritaAcaraPenerimaanItem::KONDISI_BAIK,
                    'catatan' => 'Segel utuh',
                ],
                [
                    'permintaan_item_id' => $ctx['permintaanItem']->id,
                    'nama_obat' => 'Epinefrin 1mg/mL',
                    'satuan' => 'Ampul',
                    'qty_dikirim' => 0,
                    'qty_diterima' => 5,
                    'kondisi' => BeritaAcaraPenerimaanItem::KONDISI_RUSAK,
                    'catatan' => 'Botol pecah saat pengiriman',
                ],
            ]),
        ], ['Accept' => 'application/json']);

        $createRes->assertCreated()
            ->assertJsonPath('data.status', BeritaAcaraPenerimaan::STATUS_DRAFT)
            ->assertJsonPath('data.ringkasan.total_diterima', 100)
            ->assertJsonPath('data.ringkasan.total_baik', 95)
            ->assertJsonPath('data.ringkasan.total_rusak', 5)
            ->assertJsonPath('data.lampiran.nama', 'bukti-terima.pdf');

        $bapId = $createRes->json('data.id');

        // Lampiran dapat diakses oleh peminta, penyedia, dan dinkes
        $this->actingAs($ctx['peminta'])->get("/api/berita-acara/{$bapId}/lampiran")->assertOk();
        $this->actingAs($ctx['penyedia'])->get("/api/berita-acara/{$bapId}/lampiran")->assertOk();
        $this->actingAs($ctx['dinkes'])->get("/api/berita-acara/{$bapId}/lampiran")->assertOk();

        // Faskes lain ditolak mengakses lampiran
        $this->actingAs($ctx['lain'])->get("/api/berita-acara/{$bapId}/lampiran")->assertForbidden();

        // Satu pengiriman hanya boleh punya satu berita acara
        $this->actingAs($ctx['peminta'])->postJson('/api/berita-acara', [
            'pengiriman_id' => $ctx['pengiriman']->id,
            'items' => [[
                'nama_obat' => 'Epinefrin 1mg/mL',
                'qty_diterima' => 100,
                'kondisi' => 'baik',
            ]],
        ])->assertStatus(409);

        // 17c: Ubah kondisi dan jumlah diterima selama masih draft
        $updateRes = $this->actingAs($ctx['peminta'])->putJson("/api/berita-acara/{$bapId}", [
            'catatan' => 'Revisi setelah cek ulang',
            'items' => [
                [
                    'permintaan_item_id' => $ctx['permintaanItem']->id,
                    'nama_obat' => 'Epinefrin 1mg/mL',
                    'satuan' => 'Ampul',
                    'qty_dikirim' => 100,
                    'qty_diterima' => 98,
                    'kondisi' => 'baik',
                ],
                [
                    'permintaan_item_id' => $ctx['permintaanItem']->id,
                    'nama_obat' => 'Epinefrin 1mg/mL',
                    'satuan' => 'Ampul',
                    'qty_dikirim' => 0,
                    'qty_diterima' => 2,
                    'kondisi' => 'rusak',
                ],
            ],
        ]);

        $updateRes->assertOk()
            ->assertJsonPath('data.ringkasan.total_baik', 98)
            ->assertJsonPath('data.ringkasan.total_rusak', 2);

        // Integrasi PBI-16: log "diterima" tidak boleh dihapus selama ada Berita Acara
        $this->actingAs($ctx['peminta'])
            ->deleteJson("/api/log-pengiriman/{$ctx['logDiterima']->id}")
            ->assertStatus(409);

        // Finalkan berita acara
        $finalRes = $this->actingAs($ctx['peminta'])
            ->patchJson("/api/berita-acara/{$bapId}/finalkan");

        $finalRes->assertOk()
            ->assertJsonPath('data.status', BeritaAcaraPenerimaan::STATUS_FINAL);

        // Status permintaan diperbarui menjadi diterima
        $this->assertEquals(Permintaan::STATUS_DITERIMA, $ctx['permintaan']->fresh()->status);

        // Setelah final, tidak bisa diubah maupun dihapus
        $this->actingAs($ctx['peminta'])->putJson("/api/berita-acara/{$bapId}", [
            'items' => [[
                'nama_obat' => 'Epinefrin 1mg/mL',
                'qty_diterima' => 100,
                'kondisi' => 'baik',
            ]],
        ])->assertStatus(409);

        $this->actingAs($ctx['peminta'])->deleteJson("/api/berita-acara/{$bapId}")
            ->assertStatus(409);

        // Log aktivitas tercatat untuk buat, ubah, finalkan
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'buat_berita_acara',
            'tabel_terkait' => 'berita_acara_penerimaan',
            'id_referensi' => $bapId,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'ubah_berita_acara',
            'tabel_terkait' => 'berita_acara_penerimaan',
            'id_referensi' => $bapId,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'finalkan_berita_acara',
            'tabel_terkait' => 'berita_acara_penerimaan',
            'id_referensi' => $bapId,
        ]);
    }

    #[Test]
    public function faskes_peminta_dapat_menghapus_draft_berita_acara_dan_log_pbi16_kembali_bisa_dihapus(): void
    {
        $ctx = $this->seedContext(true);

        $createRes = $this->actingAs($ctx['peminta'])->postJson('/api/berita-acara', [
            'pengiriman_id' => $ctx['pengiriman']->id,
            'items' => [[
                'nama_obat' => 'Epinefrin 1mg/mL',
                'qty_dikirim' => 100,
                'qty_diterima' => 100,
                'kondisi' => 'baik',
            ]],
        ])->assertCreated();

        $bapId = $createRes->json('data.id');

        // 17d: Hapus draft
        $this->actingAs($ctx['peminta'])
            ->deleteJson("/api/berita-acara/{$bapId}")
            ->assertOk();

        $this->assertDatabaseMissing('berita_acara_penerimaan', ['id' => $bapId]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'hapus_berita_acara',
            'tabel_terkait' => 'berita_acara_penerimaan',
            'id_referensi' => $bapId,
        ]);

        // Setelah draft dihapus, log diterima PBI-16 kembali bisa dihapus
        $this->actingAs($ctx['peminta'])
            ->deleteJson("/api/log-pengiriman/{$ctx['logDiterima']->id}")
            ->assertOk();
    }

    #[Test]
    public function hak_akses_per_role_ditegakkan_dengan_ketat(): void
    {
        $ctx = $this->seedContext(true);

        $payload = [
            'pengiriman_id' => $ctx['pengiriman']->id,
            'items' => [[
                'nama_obat' => 'Epinefrin 1mg/mL',
                'qty_dikirim' => 100,
                'qty_diterima' => 100,
                'kondisi' => 'baik',
            ]],
        ];

        // Faskes lain, penyedia, dinkes, admin dilarang membuat berita acara
        $this->actingAs($ctx['lain'])->postJson('/api/berita-acara', $payload)->assertForbidden();
        $this->actingAs($ctx['penyedia'])->postJson('/api/berita-acara', $payload)->assertForbidden();
        $this->actingAs($ctx['dinkes'])->postJson('/api/berita-acara', $payload)->assertForbidden();
        $this->actingAs($ctx['admin'])->postJson('/api/berita-acara', $payload)->assertForbidden();

        // Buat oleh faskes peminta
        $bapId = $this->actingAs($ctx['peminta'])->postJson('/api/berita-acara', $payload)
            ->assertCreated()
            ->json('data.id');

        // 17b: Peminta, penyedia, dinkes, admin boleh melihat
        $this->actingAs($ctx['peminta'])->getJson("/api/berita-acara/{$bapId}")->assertOk();
        $this->actingAs($ctx['penyedia'])->getJson("/api/berita-acara/{$bapId}")->assertOk();
        $this->actingAs($ctx['dinkes'])->getJson("/api/berita-acara/{$bapId}")->assertOk();
        $this->actingAs($ctx['admin'])->getJson("/api/berita-acara/{$bapId}")->assertOk();

        // Faskes lain ditolak melihat detail maupun prefill, dan tidak muncul di riwayat
        $this->actingAs($ctx['lain'])->getJson("/api/berita-acara/{$bapId}")->assertForbidden();
        $this->actingAs($ctx['lain'])->getJson("/api/berita-acara/pengiriman/{$ctx['pengiriman']->id}")->assertForbidden();
        $this->actingAs($ctx['lain'])->getJson('/api/berita-acara')->assertOk()->assertJsonCount(0, 'data');

        // Penyedia, dinkes, dan faskes lain tidak boleh mengubah, memfinalkan, atau menghapus
        foreach ([$ctx['lain'], $ctx['penyedia'], $ctx['dinkes']] as $user) {
            $this->actingAs($user)->putJson("/api/berita-acara/{$bapId}", ['items' => $payload['items']])->assertForbidden();
            $this->actingAs($user)->patchJson("/api/berita-acara/{$bapId}/finalkan")->assertForbidden();
            $this->actingAs($user)->deleteJson("/api/berita-acara/{$bapId}")->assertForbidden();
        }
    }

    #[Test]
    public function validasi_status_pengiriman_dan_field_item_berjalan(): void
    {
        $ctxBelum = $this->seedContext(false);

        // Tidak boleh membuat BAP jika status belum "Barang Diterima"
        $this->actingAs($ctxBelum['peminta'])->postJson('/api/berita-acara', [
            'pengiriman_id' => $ctxBelum['pengiriman']->id,
            'items' => [[
                'nama_obat' => 'Epinefrin 1mg/mL',
                'qty_diterima' => 50,
                'kondisi' => 'baik',
            ]],
        ])->assertStatus(422);

        $ctx = $this->seedContext(true);

        // Jumlah diterima negatif ditolak
        $this->actingAs($ctx['peminta'])->postJson('/api/berita-acara', [
            'pengiriman_id' => $ctx['pengiriman']->id,
            'items' => [[
                'nama_obat' => 'Epinefrin 1mg/mL',
                'qty_diterima' => -5,
                'kondisi' => 'baik',
            ]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.qty_diterima']);

        // Kondisi selain baik/rusak ditolak
        $this->actingAs($ctx['peminta'])->postJson('/api/berita-acara', [
            'pengiriman_id' => $ctx['pengiriman']->id,
            'items' => [[
                'nama_obat' => 'Epinefrin 1mg/mL',
                'qty_diterima' => 10,
                'kondisi' => 'sebagian_rusak',
            ]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.kondisi']);

        // Daftar item kosong ditolak
        $this->actingAs($ctx['peminta'])->postJson('/api/berita-acara', [
            'pengiriman_id' => $ctx['pengiriman']->id,
            'items' => [],
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    #[Test]
    public function halaman_web_berita_acara_dapat_diakses(): void
    {
        $ctx = $this->seedContext(true);

        $this->actingAs($ctx['peminta'])->get('/berita-acara')->assertOk();
        $this->actingAs($ctx['peminta'])->get("/pengiriman/{$ctx['pengiriman']->id}/berita-acara")->assertOk();
        $this->actingAs($ctx['penyedia'])->get('/berita-acara')->assertOk();
        $this->actingAs($ctx['dinkes'])->get('/berita-acara')->assertOk();
    }
}
