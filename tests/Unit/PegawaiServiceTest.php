<?php

namespace Tests\Unit;

use App\Models\Faskes;
use App\Models\Penawaran;
use App\Models\Pengiriman;
use App\Models\Permintaan;
use App\Models\PicFaskes;
use App\Models\Persetujuan;
use App\Models\Rekomendasi;
use App\Models\Urgensi;
use App\Models\User;
use App\Models\Kendaraan;
use App\Services\PegawaiService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class PegawaiServiceTest extends TestCase
{
    use RefreshDatabase;

    private PegawaiService $service;
    private Faskes $faskes;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(PegawaiService::class);
        $this->faskes = Faskes::create([
            'nama_faskes' => 'Puskesmas Sukamaju',
            'jenis'       => 'Puskesmas',
            'kota'        => 'Kota Bandung',
        ]);
        $this->admin = User::factory()->create([
            'role'      => 'admin',
            'is_active' => true,
        ]);
    }

    #[Test]
    public function create_rolls_back_user_when_pic_faskes_creation_fails(): void
    {
        PicFaskes::creating(function () {
            throw new RuntimeException('Simulasi kegagalan DB');
        });

        try {
            $this->service->create([
                'nama_lengkap' => 'Rollback User',
                'email'        => 'rollback@puskesmas.go.id',
                'nip'          => '199901012022011001',
                'jabatan'      => 'Petugas Farmasi',
                'telepon'      => '081200001111',
                'role'         => 'faskes',
                'faskes_id'    => $this->faskes->id,
                'password'     => 'password123',
            ], $this->admin);
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException) {
            // Expected
        } finally {
            PicFaskes::flushEventListeners();
        }

        $this->assertDatabaseMissing('users', ['email' => 'rollback@puskesmas.go.id']);
        $this->assertDatabaseMissing('pic_faskes', ['nip' => '199901012022011001']);
    }

    #[Test]
    public function update_rolls_back_user_when_pic_faskes_update_fails(): void
    {
        $pic = PicFaskes::factory()->create([
            'faskes_id'    => $this->faskes->id,
            'nama_lengkap' => 'Nama Awal',
        ]);
        $originalEmail = $pic->user->email;

        PicFaskes::updating(function () {
            throw new RuntimeException('Simulasi gagal update');
        });

        try {
            $this->service->update($pic, [
                'nama_lengkap' => 'Nama Baru',
                'email'        => 'emailbaru@puskesmas.go.id',
                'jabatan'      => 'Jabatan Baru',
                'role'         => 'faskes',
                'faskes_id'    => $this->faskes->id,
                'status_aktif' => true,
            ], $this->admin);
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException) {
            // Expected
        } finally {
            PicFaskes::flushEventListeners();
        }

        $this->assertSame($originalEmail, $pic->user->fresh()->email);
        $this->assertSame('Nama Awal', $pic->fresh()->nama_lengkap);
    }

    #[Test]
    public function delete_protects_logged_in_account_and_active_operational_relations(): void
    {
        $selfPic = PicFaskes::factory()->create([
            'user_id'   => $this->admin->id,
            'faskes_id' => $this->faskes->id,
        ]);

        // 1. Akun yang sedang login
        $this->actingAs($this->admin);
        try {
            $this->service->delete($selfPic, $this->admin);
            $this->fail('Seharusnya menolak penghapusan akun sendiri.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('sedang login', $e->getMessage());
        }

        // 2. PIC terikat permintaan aktif vs permintaan selesai
        $pic = PicFaskes::factory()->create(['faskes_id' => $this->faskes->id]);
        $urgensi = Urgensi::create(['nama_level' => 'Kritis', 'batas_waktu_jam' => 2]);
        $permintaan = Permintaan::create([
            'faskes_id'  => $this->faskes->id,
            'urgensi_id' => $urgensi->id,
            'user_id'    => $pic->user_id,
            'status'     => Permintaan::STATUS_DIAJUKAN,
        ]);

        try {
            $this->service->delete($pic, $this->admin);
            $this->fail('Seharusnya menolak PIC dengan permintaan aktif.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('permintaan darurat aktif', $e->getMessage());
        }

        // Setelah permintaan selesai ('diterima'), penghapusan diizinkan
        $permintaan->update(['status' => Permintaan::STATUS_DITERIMA]);

        // Cek juga penawaran & pengiriman aktif
        $penawaran = Penawaran::create([
            'faskes_id' => $this->faskes->id,
            'user_id'   => $pic->user_id,
            'judul'     => 'Surplus',
            'status'    => Penawaran::STATUS_TERSEDIA,
        ]);

        try {
            $this->service->delete($pic, $this->admin);
            $this->fail('Seharusnya menolak PIC dengan penawaran aktif.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('penawaran surplus aktif', $e->getMessage());
        }
        $penawaran->update(['status' => 'selesai']);

        $rekomendasi = Rekomendasi::create([
            'permintaan_id'      => $permintaan->id,
            'penyedia_faskes_id' => $this->faskes->id,
            'dinkes_user_id'     => $pic->user_id,
            'status'             => Rekomendasi::STATUS_MENUNGGU,
        ]);

        try {
            $this->service->delete($pic, $this->admin);
            $this->fail('Seharusnya menolak PIC dengan rekomendasi menunggu.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('rekomendasi distribusi', $e->getMessage());
        }
        $rekomendasi->update(['status' => Rekomendasi::STATUS_DISETUJUI]);

        $persetujuan = Persetujuan::create([
            'rekomendasi_id' => $rekomendasi->id,
            'user_id'        => $pic->user_id,
            'status'         => Persetujuan::STATUS_DISETUJUI,
        ]);
        $kurir = Kendaraan::create([
            'faskes_id'       => $this->faskes->id,
            'nama_kurir'      => 'Kurir Unit',
            'jenis_kendaraan' => 'Motor',
            'plat_nomor'      => 'D 1111 UNT',
            'status'          => 'aktif',
        ]);
        $pengiriman = Pengiriman::create([
            'persetujuan_id' => $persetujuan->id,
            'kurir_id'       => $kurir->id,
            'user_id'        => $pic->user_id,
            'no_surat_jalan' => 'SJ-UNIT-0001',
            'status'         => Pengiriman::STATUS_DIKIRIM,
        ]);

        try {
            $this->service->delete($pic, $this->admin);
            $this->fail('Seharusnya menolak PIC dengan pengiriman berjalan.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('pengiriman obat', $e->getMessage());
        }

        $pengiriman->update(['status' => Pengiriman::STATUS_DITERIMA]);

        $this->service->delete($pic, $this->admin);
        $this->assertSoftDeleted('pic_faskes', ['id' => $pic->id]);
        $this->assertFalse($pic->user->fresh()->is_active);
    }

    #[Test]
    public function model_scopes_and_password_reset_work(): void
    {
        $faskes2 = Faskes::create(['nama_faskes' => 'Klinik Harapan', 'jenis' => 'Klinik']);
        $pic1 = PicFaskes::factory()->create([
            'faskes_id'    => $this->faskes->id,
            'nama_lengkap' => 'Sari Melati',
            'status_aktif' => true,
        ]);
        $pic2 = PicFaskes::factory()->inactive()->create([
            'faskes_id'    => $faskes2->id,
            'nama_lengkap' => 'Rudi Hartono',
        ]);

        $this->assertCount(1, PicFaskes::active()->get());
        $this->assertCount(1, PicFaskes::active(false)->get());
        $this->assertCount(1, PicFaskes::byFaskes($faskes2->id)->get());
        $this->assertCount(1, PicFaskes::search('Melati')->get());
        $this->assertEquals($pic1->id, $pic1->user->picFaskes->id);
        $this->assertTrue($this->faskes->picFaskes->contains('id', $pic1->id));

        $this->service->resetPassword($pic2, 'PasswordBaru99', $this->admin);
        $this->assertTrue(Hash::check('PasswordBaru99', $pic2->user->fresh()->password));
    }
}
