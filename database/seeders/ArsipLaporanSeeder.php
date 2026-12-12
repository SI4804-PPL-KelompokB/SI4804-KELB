<?php

namespace Database\Seeders;

use App\Models\ArsipLaporan;
use App\Models\User;
use Illuminate\Database\Seeder;

class ArsipLaporanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * PBI-19: Data awal Arsip Laporan Bulanan Dinkes (F20)
     */
    public function run(): void
    {
        $dinkes = User::where('role', 'dinkes')->first()
            ?? User::where('role', 'admin')->first();

        if (! $dinkes) {
            return;
        }

        ArsipLaporan::updateOrCreate(
            [
                'periode' => '2026-10',
                'judul'   => 'Rekapitulasi Distribusi Obat Darurat Bulan Oktober 2026',
            ],
            [
                'user_id'   => $dinkes->id,
                'path_file' => 'arsip/rekap-laporan-2026-10.csv',
                'catatan'   => 'Laporan bulanan distribusi cairan infus, insulin, dan antivenom Kota Bandung periode Oktober 2026.',
                'ringkasan' => [
                    'total_permintaan'  => 14,
                    'total_penawaran'   => 6,
                    'total_rekomendasi' => 11,
                    'total_pengiriman'  => 9,
                ],
            ]
        );

        ArsipLaporan::updateOrCreate(
            [
                'periode' => '2026-11',
                'judul'   => 'Rekapitulasi Stok & Penyaluran Obat Darurat Bulan November 2026',
            ],
            [
                'user_id'   => $dinkes->id,
                'path_file' => 'arsip/rekap-laporan-2026-11.csv',
                'catatan'   => 'Evaluasi bulanan tingkat respons darurat dan pemanfaatan stok surplus faskes periode November 2026.',
                'ringkasan' => [
                    'total_permintaan'  => 18,
                    'total_penawaran'   => 8,
                    'total_rekomendasi' => 15,
                    'total_pengiriman'  => 12,
                ],
            ]
        );
    }
}
