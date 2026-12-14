<?php

namespace Tests\Feature;

use App\Models\Faskes;
use App\Models\LogAktivitas;
use App\Models\Permintaan;
use App\Models\PicFaskes;
use App\Models\Urgensi;
use App\Models\User;
use Database\Seeders\PicFaskesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PegawaiWebTest extends TestCase
{
    use RefreshDatabase;

    private Faskes $faskesA;
    private Faskes $faskesB;
    private User $admin;
    private User $dinkes;
    private User $faskesUserA;
    private User $penyedia;
    private PicFaskes $picAdmin;
    private PicFaskes $picA;
    private PicFaskes $picB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->faskesA = Faskes::create([
            'nama_faskes' => 'Puskesmas Sukamaju',
            'jenis'       => 'Puskesmas',
            'kota'        => 'Kota Bandung',
        ]);

        $this->faskesB = Faskes::create([
            'nama_faskes' => 'RSUD Kota Bandung',
            'jenis'       => 'Rumah Sakit',
            'kota'        => 'Kota Bandung',
        ]);

        $this->admin = User::create([
            'name'      => 'Admin MedStock',
            'email'     => 'admin@medstock.id',
            'password'  => Hash::make('password123'),
            'role'      => 'admin',
            'jabatan'   => 'Super Admin',
            'is_active' => true,
        ]);

        $this->picAdmin = PicFaskes::create([
            'user_id'      => $this->admin->id,
            'faskes_id'    => null,
            'nip'          => '198001012010011099',
            'nama_lengkap' => 'Admin MedStock',
            'jabatan'      => 'Super Admin',
            'telepon'      => '081111111199',
            'status_aktif' => true,
        ]);

        $this->dinkes = User::create([
            'name'      => 'Dr. Hendra Gunawan',
            'email'     => 'dinkes@bandung.go.id',
            'password'  => Hash::make('password123'),
            'role'      => 'dinkes',
            'jabatan'   => 'Koordinator Dinkes',
            'is_active' => true,
        ]);

        $this->faskesUserA = User::create([
            'name'      => 'Ayu Nuraini',
            'email'     => 'ayu@puskesmas.go.id',
            'password'  => Hash::make('password123'),
            'role'      => 'faskes',
            'jabatan'   => 'Petugas Farmasi',
            'faskes_id' => $this->faskesA->id,
            'is_active' => true,
        ]);

        $this->picA = PicFaskes::create([
            'user_id'      => $this->faskesUserA->id,
            'faskes_id'    => $this->faskesA->id,
            'nip'          => '199105142019032098',
            'nama_lengkap' => 'Ayu Nuraini',
            'jabatan'      => 'Petugas Farmasi',
            'telepon'      => '081221445598',
            'status_aktif' => true,
        ]);

        $userB = User::create([
            'name'      => 'dr. Ahmad Fauzi',
            'email'     => 'ahmad@rsudbandung.go.id',
            'password'  => Hash::make('password123'),
            'role'      => 'faskes',
            'jabatan'   => 'Kepala Farmasi',
            'faskes_id' => $this->faskesB->id,
            'is_active' => true,
        ]);

        $this->picB = PicFaskes::create([
            'user_id'      => $userB->id,
            'faskes_id'    => $this->faskesB->id,
            'nip'          => '198603112014021097',
            'nama_lengkap' => 'dr. Ahmad Fauzi',
            'jabatan'      => 'Kepala Farmasi',
            'telepon'      => '081122334497',
            'status_aktif' => true,
        ]);

        $this->penyedia = User::create([
            'name'      => 'Budi Santoso',
            'email'     => 'penyedia@farmasikota.id',
            'password'  => Hash::make('password123'),
            'role'      => 'penyedia',
            'faskes_id' => $this->faskesB->id,
            'is_active' => true,
        ]);
    }

    #[Test]
    public function guest_is_redirected_and_sidebar_reflects_pegawai_menu_access(): void
    {
        $this->get(route('pegawai.index'))->assertRedirect(route('login'));

        $this->actingAs($this->admin)->get(route('pegawai.index'))
            ->assertStatus(200)
            ->assertSee('Pegawai / PIC Faskes')
            ->assertSee('id="btn-open-modal-tambah"', false);

        $this->actingAs($this->faskesUserA)->get(route('pegawai.index'))
            ->assertStatus(200)
            ->assertSee('Ayu Nuraini')
            ->assertDontSee('dr. Ahmad Fauzi')
            ->assertSee('Hanya Lihat');

        $this->actingAs($this->penyedia)->get(route('pegawai.index'))
            ->assertRedirect(route('penyedia.dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($this->penyedia)->get(route('penyedia.dashboard'))
            ->assertStatus(200)
            ->assertDontSee('Pegawai / PIC Faskes');
    }

    #[Test]
    public function show_page_displays_pic_detail_and_enforces_faskes_scope(): void
    {
        LogAktivitas::record('LOGIN_SISTEM', 'Masuk ke sistem', 'pic_faskes', $this->picA->id, $this->faskesUserA->id, $this->faskesA->id);

        $this->actingAs($this->admin)->get(route('pegawai.show', $this->picA))
            ->assertStatus(200)
            ->assertViewIs('pegawai.show')
            ->assertSee('Ayu Nuraini')
            ->assertSee('Puskesmas Sukamaju')
            ->assertSee('LOGIN_SISTEM');

        $this->actingAs($this->faskesUserA)->get(route('pegawai.show', $this->picA))->assertStatus(200);
        $this->actingAs($this->faskesUserA)->get(route('pegawai.show', $this->picB))->assertStatus(403);
    }

    #[Test]
    public function web_store_update_toggle_reset_password_and_destroy_work(): void
    {
        // Store
        $this->actingAs($this->admin)->post(route('pegawai.store'), [
            'nama_lengkap'          => 'Rina Kartika',
            'email'                 => 'rina@puskesmas.go.id',
            'nip'                   => '199408212020122009',
            'jabatan'               => 'Tenaga Teknis Kefarmasian',
            'telepon'               => '081322667702',
            'role'                  => 'faskes',
            'faskes_id'             => $this->faskesA->id,
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'status_aktif'          => '1',
            'catatan'               => 'PIC baru',
        ])->assertRedirect(route('pegawai.index'))->assertSessionHas('success');

        $rina = PicFaskes::where('nip', '199408212020122009')->firstOrFail();

        // Update tanpa mengubah password
        $this->actingAs($this->dinkes)->put(route('pegawai.update', $rina), [
            'nama_lengkap' => 'Rina Kartika, A.Md.Farm.',
            'email'        => 'rina@puskesmas.go.id',
            'nip'          => '199408212020122009',
            'jabatan'      => 'Koordinator Batch',
            'telepon'      => '081322667702',
            'role'         => 'faskes',
            'faskes_id'    => $this->faskesA->id,
            'status_aktif' => '1',
        ])->assertRedirect(route('pegawai.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('pic_faskes', [
            'id'           => $rina->id,
            'nama_lengkap' => 'Rina Kartika, A.Md.Farm.',
            'jabatan'      => 'Koordinator Batch',
        ]);

        // Toggle status
        $this->actingAs($this->admin)->patch(route('pegawai.toggle-status', $rina))
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHas('success');

        $this->assertFalse($rina->fresh()->status_aktif);
        $this->assertFalse($rina->user->fresh()->is_active);

        // Reset password
        $this->actingAs($this->admin)->patch(route('pegawai.reset-password', $rina), [
            'password'              => 'RahasiaBaru2026',
            'password_confirmation' => 'RahasiaBaru2026',
        ])->assertRedirect(route('pegawai.index'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('RahasiaBaru2026', $rina->user->fresh()->password));

        // Self-delete & active-data delete ditolak dengan flash error
        $this->actingAs($this->admin)->delete(route('pegawai.destroy', $this->picAdmin))
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHas('error');

        $urgensi = Urgensi::create(['nama_level' => 'Segera', 'batas_waktu_jam' => 6]);
        Permintaan::create([
            'faskes_id'  => $this->faskesA->id,
            'urgensi_id' => $urgensi->id,
            'user_id'    => $this->faskesUserA->id,
            'status'     => Permintaan::STATUS_DIAJUKAN,
        ]);

        $this->actingAs($this->admin)->delete(route('pegawai.destroy', $this->picA))
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHas('error');

        // Hapus PIC bersih berhasil
        $this->actingAs($this->admin)->delete(route('pegawai.destroy', $rina))
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('pic_faskes', ['id' => $rina->id]);
    }

    #[Test]
    public function export_csv_streams_filtered_and_scoped_data(): void
    {
        $adminResponse = $this->actingAs($this->admin)
            ->get(route('pegawai.export', ['faskes_id' => $this->faskesA->id]));

        $adminResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $adminResponse->headers->get('Content-Type'));
        $adminCsv = $adminResponse->streamedContent();
        $this->assertStringContainsString('Ayu Nuraini', $adminCsv);
        $this->assertStringNotContainsString('dr. Ahmad Fauzi', $adminCsv);

        $faskesResponse = $this->actingAs($this->faskesUserA)
            ->get(route('pegawai.export'));

        $faskesResponse->assertStatus(200);
        $faskesCsv = $faskesResponse->streamedContent();
        $this->assertStringContainsString('Ayu Nuraini', $faskesCsv);
        $this->assertStringNotContainsString('dr. Ahmad Fauzi', $faskesCsv);
    }

    #[Test]
    public function seeder_populates_realistic_pic_faskes_records(): void
    {
        $this->seed(PicFaskesSeeder::class);

        $this->assertGreaterThanOrEqual(6, PicFaskes::count());
        $this->assertDatabaseHas('pic_faskes', [
            'nip'          => '199105142019032004',
            'nama_lengkap' => 'Ayu Nuraini',
        ]);
    }

    #[Test]
    public function web_filters_and_validation_and_dinkes_admin_protection_work(): void
    {
        $this->actingAs($this->admin)
            ->get(route('pegawai.index', ['q' => 'Ahmad', 'faskes_id' => $this->faskesB->id, 'status' => 'aktif']))
            ->assertStatus(200)
            ->assertSee('dr. Ahmad Fauzi')
            ->assertDontSee('row-pegawai-' . $this->picA->id);

        $this->actingAs($this->admin)->post(route('pegawai.store'), [
            '_form_mode' => 'create',
            'nama_lengkap' => '',
            'email' => 'not-an-email',
        ])->assertSessionHasErrors(['nama_lengkap', 'email', 'jabatan', 'role', 'password']);

        $this->actingAs($this->dinkes)->patch(route('pegawai.toggle-status', $this->picAdmin))
            ->assertStatus(403);
    }
}
