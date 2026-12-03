<?php

namespace Database\Seeders;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Database\Seeder;

class PengumumanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * PBI-20: Data awal Papan Pengumuman Info Darurat (F21)
     */
    public function run(): void
    {
        $dinkes = User::where('role', 'dinkes')->first()
            ?? User::where('role', 'admin')->first();

        if (!$dinkes) {
            return;
        }

        Pengumuman::updateOrCreate(
            ['judul' => 'PERINGATAN KRITIS: Kekurangan Stok Serum Anti Bisa Ular (ABU) Polivalen Wilayah Bandung'],
            [
                'user_id'       => $dinkes->id,
                'isi'           => "Dinas Kesehatan Kota Bandung menginformasikan adanya peningkatan permintaan darurat Serum Anti Bisa Ular (ABU) Polivalen di wilayah Bandung Utara dan Timur.\n\nBagi Puskesmas atau Rumah Sakit yang memiliki stok surplus atau mendekati batas penyaluran aman, dimohon segera mendaftarkan penawaran surplus melalui menu Penawaran Surplus agar dapat segera dialokasikan ke fasilitas yang membutuhkan.",
                'kategori_info' => 'krisis_stok',
                'is_pinned'     => true,
                'created_at'    => now()->subHours(3),
            ]
        );

        Pengumuman::updateOrCreate(
            ['judul' => 'Siaga Darurat: Distribusi Prioritas Cairan Infus RL 500 mL & Insulin Reguler'],
            [
                'user_id'       => $dinkes->id,
                'isi'           => "Sehubungan dengan meningkatnya kasus rawat darurat infeksi demam berdarah dan pasien diabetes melitus tipe 1/2, seluruh faskes diminta memperbarui data stok internal setiap hari sebelum pukul 14.00 WIB.\n\nPermintaan dengan tingkat urgensi Kritis (SLA 2 Jam) akan diprioritaskan langsung oleh tim pencocokan Dinas Kesehatan.",
                'kategori_info' => 'darurat',
                'is_pinned'     => true,
                'created_at'    => now()->subDay(),
            ]
        );

        Pengumuman::updateOrCreate(
            ['judul' => 'Jadwal Pengiriman Terkoordinasi Gudang Farmasi Dinkes Pekan Ini'],
            [
                'user_id'       => $dinkes->id,
                'isi'           => "Gudang Farmasi Dinas Kesehatan Kota Bandung membuka pengiriman terjadwal dua kali sehari (pukul 09.00 WIB dan 15.00 WIB) untuk pemenuhan stok Anti Tetanus Serum (ATS) dan Epinefrin Injeksi 1 mg/mL.\n\nUntuk kebutuhan cito di luar jam tersebut, silakan ajukan Form Permintaan Darurat dengan melampirkan foto stok terakhir.",
                'kategori_info' => 'distribusi',
                'is_pinned'     => false,
                'created_at'    => now()->subDays(2),
            ]
        );
    }
}
