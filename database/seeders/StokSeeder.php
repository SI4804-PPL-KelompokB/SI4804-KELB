<?php

namespace Database\Seeders;

use App\Models\DrugCategory;
use App\Models\Faskes;
use App\Models\Obat;
use App\Models\Stok;
use Illuminate\Database\Seeder;

class StokSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * PBI-06: Data awal Inventaris/Stok Obat Internal Faskes & Gudang Penyedia (F7)
     */
    public function run(): void
    {
        $katInjeksi = DrugCategory::firstOrCreate(['name' => 'Injeksi & Ampul']);
        $katInfus = DrugCategory::firstOrCreate(['name' => 'Cairan Infus']);
        $katSerum = DrugCategory::firstOrCreate(['name' => 'Serum & Antitoksin']);

        $epinefrin = Obat::firstOrCreate(
            ['nama_obat' => 'Epinefrin 1 mg/mL'],
            [
                'kategori_id' => $katInjeksi->id,
                'satuan'      => 'Ampul',
                'komposisi'   => 'Epinephrine bitartrate 1 mg/mL',
            ]
        );

        $infusRL = Obat::firstOrCreate(
            ['nama_obat' => 'Cairan Infus Ringer Lactate 500 mL'],
            [
                'kategori_id' => $katInfus->id,
                'satuan'      => 'Botol',
                'komposisi'   => 'Sodium Lactate, NaCl, KCl, CaCl2',
            ]
        );

        $insulin = Obat::firstOrCreate(
            ['nama_obat' => 'Insulin Glargine 100 IU/mL'],
            [
                'kategori_id' => $katInjeksi->id,
                'satuan'      => 'Pen',
                'komposisi'   => 'Insulin glargine recombinant 100 IU/mL',
            ]
        );

        $abu = Obat::firstOrCreate(
            ['nama_obat' => 'Serum Anti Bisa Ular (ABU) Polivalen'],
            [
                'kategori_id' => $katSerum->id,
                'satuan'      => 'Vial',
                'komposisi'   => 'Equine antivenom immunoglobulin 5 mL',
            ]
        );

        $ats = Obat::firstOrCreate(
            ['nama_obat' => 'Anti Tetanus Serum (ATS) 1500 IU'],
            [
                'kategori_id' => $katSerum->id,
                'satuan'      => 'Ampul',
                'komposisi'   => 'Tetanus antitoxin 1500 IU/mL',
            ]
        );

        $puskesmasSukamaju = Faskes::where('nama_faskes', 'Puskesmas Sukamaju')->first();
        $gudangFarmasi = Faskes::where('nama_faskes', 'Gudang Farmasi Dinkes Kota Bandung')->first();

        if ($puskesmasSukamaju) {
            Stok::updateOrCreate(
                [
                    'faskes_id' => $puskesmasSukamaju->id,
                    'obat_id'   => $epinefrin->id,
                    'no_batch'  => 'EPI-2026-01',
                ],
                [
                    'jumlah'          => 45,
                    'tgl_kadaluwarsa' => now()->addMonths(8)->toDateString(),
                ]
            );

            Stok::updateOrCreate(
                [
                    'faskes_id' => $puskesmasSukamaju->id,
                    'obat_id'   => $insulin->id,
                    'no_batch'  => 'INS-2026-04',
                ],
                [
                    'jumlah'          => 12,
                    'tgl_kadaluwarsa' => now()->addDays(45)->toDateString(),
                ]
            );
        }

        if ($gudangFarmasi) {
            Stok::updateOrCreate(
                [
                    'faskes_id' => $gudangFarmasi->id,
                    'obat_id'   => $infusRL->id,
                    'no_batch'  => 'RL-2026-11',
                ],
                [
                    'jumlah'          => 250,
                    'tgl_kadaluwarsa' => now()->addYear()->toDateString(),
                ]
            );

            Stok::updateOrCreate(
                [
                    'faskes_id' => $gudangFarmasi->id,
                    'obat_id'   => $abu->id,
                    'no_batch'  => 'ABU-2026-09',
                ],
                [
                    'jumlah'          => 30,
                    'tgl_kadaluwarsa' => now()->addMonths(10)->toDateString(),
                ]
            );

            Stok::updateOrCreate(
                [
                    'faskes_id' => $gudangFarmasi->id,
                    'obat_id'   => $ats->id,
                    'no_batch'  => 'ATS-2026-02',
                ],
                [
                    'jumlah'          => 60,
                    'tgl_kadaluwarsa' => now()->addMonths(14)->toDateString(),
                ]
            );
        }
    }
}
