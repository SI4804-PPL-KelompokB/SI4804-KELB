<?php

namespace Database\Seeders;

use App\Models\Faskes;
use App\Models\PicFaskes;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PicFaskesSeeder extends Seeder
{
    public function run(): void
    {
        if (Faskes::count() === 0) {
            $this->call(UserSeeder::class);
        }

        $puskesmas = Faskes::where('nama_faskes', 'Puskesmas Sukamaju')->first()
            ?? Faskes::first();
        $rsud = Faskes::where('nama_faskes', 'RSUD Kota Bandung')->first()
            ?? $puskesmas;
        $gudang = Faskes::where('nama_faskes', 'Gudang Farmasi Dinkes Kota Bandung')->first()
            ?? $puskesmas;

        if (! $puskesmas) {
            return;
        }

        $samples = [
            [
                'email'        => 'ayu.nuraini@puskesmas.go.id',
                'role'         => 'faskes',
                'faskes_id'    => $puskesmas->id,
                'nip'          => '199105142019032004',
                'nama_lengkap' => 'Ayu Nuraini',
                'jabatan'      => 'Petugas Farmasi',
                'telepon'      => '081221445501',
                'status_aktif' => true,
                'catatan'      => 'PIC utama pengajuan permintaan darurat dan pemantauan stok Puskesmas Sukamaju.',
            ],
            [
                'email'        => 'rina.kartika@puskesmas.go.id',
                'role'         => 'faskes',
                'faskes_id'    => $puskesmas->id,
                'nip'          => '199408212020122009',
                'nama_lengkap' => 'Rina Kartika, A.Md.Farm.',
                'jabatan'      => 'Tenaga Teknis Kefarmasian',
                'telepon'      => '081322667702',
                'status_aktif' => true,
                'catatan'      => 'PIC pencatatan batch masuk dan kedaluwarsa obat harian.',
            ],
            [
                'email'        => 'ahmad.fauzi@rsudbandung.go.id',
                'role'         => 'faskes',
                'faskes_id'    => $rsud->id,
                'nip'          => '198603112014021002',
                'nama_lengkap' => 'dr. Ahmad Fauzi, M.Kes.',
                'jabatan'      => 'Kepala Instalasi Farmasi',
                'telepon'      => '081122334403',
                'status_aktif' => true,
                'catatan'      => 'Koordinator kebutuhan obat IGD dan rawat inap RSUD Kota Bandung.',
            ],
            [
                'email'        => 'siti.rahmawati@rsudbandung.go.id',
                'role'         => 'faskes',
                'faskes_id'    => $rsud->id,
                'nip'          => '198911022015032007',
                'nama_lengkap' => 'Siti Rahmawati, S.Farm., Apt.',
                'jabatan'      => 'Apoteker Penanggung Jawab',
                'telepon'      => '085799881104',
                'status_aktif' => false,
                'catatan'      => 'Sedang cuti tugas belajar sementara.',
            ],
            [
                'email'        => 'penyedia@farmasikota.id',
                'role'         => 'penyedia',
                'faskes_id'    => $gudang->id,
                'nip'          => '198407192011011003',
                'nama_lengkap' => 'Budi Santoso',
                'jabatan'      => 'Kepala Unit Logistik Farmasi',
                'telepon'      => '081299001105',
                'status_aktif' => true,
                'catatan'      => 'PIC persetujuan bantuan dan penugasan armada pengiriman Gudang Farmasi.',
            ],
            [
                'email'        => 'dewi.lestari@farmasikota.id',
                'role'         => 'penyedia',
                'faskes_id'    => $gudang->id,
                'nip'          => '199302282019032011',
                'nama_lengkap' => 'Dewi Lestari, S.Farm.',
                'jabatan'      => 'Koordinator Distribusi Buffer Stock',
                'telepon'      => '082188776606',
                'status_aktif' => true,
                'catatan'      => 'PIC penyiapan surat jalan dan verifikasi stok surplus.',
            ],
        ];

        foreach ($samples as $item) {
            $user = User::updateOrCreate(
                ['email' => $item['email']],
                [
                    'name'      => $item['nama_lengkap'],
                    'password'  => Hash::make('password123'),
                    'role'      => $item['role'],
                    'jabatan'   => $item['jabatan'],
                    'faskes_id' => $item['faskes_id'],
                    'is_active' => $item['status_aktif'],
                ]
            );

            PicFaskes::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'faskes_id'    => $item['faskes_id'],
                    'nip'          => $item['nip'],
                    'nama_lengkap' => $item['nama_lengkap'],
                    'jabatan'      => $item['jabatan'],
                    'telepon'      => $item['telepon'],
                    'status_aktif' => $item['status_aktif'],
                    'catatan'      => $item['catatan'],
                ]
            );
        }
    }
}
