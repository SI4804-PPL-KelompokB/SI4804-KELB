<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            WilayahSeeder::class,
            UrgensiSeeder::class,
            UserSeeder::class,
            PicFaskesSeeder::class,
            InboxSeeder::class,
            KendaraanSeeder::class,
            PengumumanSeeder::class,
            ArsipLaporanSeeder::class,
            StokSeeder::class,
        ]);
    }
}
