<?php

namespace Database\Seeders;

use App\Models\Urgensi;
use Illuminate\Database\Seeder;

class UrgensiSeeder extends Seeder
{
    public function run(): void
    {
        $levels = [
            ['nama_level' => 'Kritis', 'batas_waktu_jam' => 2],
            ['nama_level' => 'Gawat Darurat', 'batas_waktu_jam' => 6],
            ['nama_level' => 'Sedang', 'batas_waktu_jam' => 24],
            ['nama_level' => 'Rendah', 'batas_waktu_jam' => 72],
        ];

        foreach ($levels as $level) {
            Urgensi::firstOrCreate(
                ['nama_level' => $level['nama_level']],
                ['batas_waktu_jam' => $level['batas_waktu_jam']]
            );
        }
    }
}
