<?php

namespace Tests\Feature;

use App\Models\ArsipLaporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * PBI-19: Tests untuk Manajemen Arsip Laporan Dinkes (F20).
 * Tahap 1: Skema database, model ArsipLaporan, relasi User, dan Seeder.
 */
class ArsipLaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $dinkes;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dinkes = User::create([
            'name'      => 'Dr. Hendra Gunawan',
            'email'     => 'dinkes@bandung.go.id',
            'password'  => Hash::make('password123'),
            'role'      => 'dinkes',
            'is_active' => true,
        ]);
    }

    #[Test]
    public function arsip_laporan_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('arsip_laporan'));
        $this->assertTrue(Schema::hasColumns('arsip_laporan', [
            'id',
            'user_id',
            'judul',
            'periode',
            'path_file',
            'catatan',
            'ringkasan',
            'created_at',
            'updated_at',
        ]));
    }

    #[Test]
    public function arsip_laporan_model_relationships_and_scopes_work(): void
    {
        $arsip1 = ArsipLaporan::create([
            'user_id'   => $this->dinkes->id,
            'judul'     => 'Rekapitulasi November 2026',
            'periode'   => '2026-11',
            'path_file' => 'arsip/rekap-2026-11.csv',
            'catatan'   => 'Catatan distribusi insulin dan infus',
            'ringkasan' => ['total_permintaan' => 10, 'total_pengiriman' => 8],
        ]);

        ArsipLaporan::create([
            'user_id'   => $this->dinkes->id,
            'judul'     => 'Rekapitulasi Oktober 2026',
            'periode'   => '2026-10',
            'path_file' => 'arsip/rekap-2026-10.csv',
        ]);

        $this->assertEquals($this->dinkes->id, $arsip1->user->id);
        $this->assertCount(2, $this->dinkes->arsipLaporan);
        $this->assertEquals(['total_permintaan' => 10, 'total_pengiriman' => 8], $arsip1->ringkasan);
        $this->assertEquals('November 2026', $arsip1->periode_label);

        $this->assertCount(1, ArsipLaporan::periode('2026-11')->get());
        $this->assertCount(1, ArsipLaporan::search('insulin')->get());
    }

    #[Test]
    public function arsip_laporan_seeder_populates_initial_records(): void
    {
        $this->seed(\Database\Seeders\ArsipLaporanSeeder::class);

        $this->assertDatabaseHas('arsip_laporan', [
            'periode' => '2026-10',
            'user_id' => $this->dinkes->id,
        ]);

        $this->assertDatabaseHas('arsip_laporan', [
            'periode' => '2026-11',
            'user_id' => $this->dinkes->id,
        ]);
    }
}
