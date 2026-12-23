<?php

namespace Database\Seeders;

use App\Models\Faskes;
use App\Models\Obat;
use App\Models\Penawaran;
use App\Models\PenawaranItem;
use App\Models\Permintaan;
use App\Models\PermintaanItem;
use App\Models\Stok;
use App\Models\Urgensi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoRekomendasiSeeder extends Seeder
{
    public function run(): void
    {
        $faskesUser = User::where('email', 'ayu.nuraini@puskesmas.go.id')->first()
            ?? User::where('role', 'faskes')->firstOrFail();

        $penyediaUser = User::where('email', 'penyedia@farmasikota.id')->first()
            ?? $faskesUser;

        $faskesPeminta = Faskes::find($faskesUser->faskes_id)
            ?? Faskes::where('nama_faskes', 'Puskesmas Sukamaju')->firstOrFail();

        $faskesPenyediaDekat = Faskes::where('nama_faskes', 'RSUD Kota Bandung')
            ->where('id', '!=', $faskesPeminta->id)
            ->first()
            ?? Faskes::where('id', '!=', $faskesPeminta->id)->orderBy('id')->firstOrFail();

        $faskesPenyediaJauh = Faskes::where('nama_faskes', 'Gudang Farmasi Dinkes Kota Bandung')
            ->whereNotIn('id', [$faskesPeminta->id, $faskesPenyediaDekat->id])
            ->first()
            ?? Faskes::whereNotIn('id', [$faskesPeminta->id, $faskesPenyediaDekat->id])->orderBy('id')->firstOrFail();

        $urgensi = Urgensi::orderBy('batas_waktu_jam', 'asc')->firstOrFail();
        $obat = Obat::orderBy('id', 'asc')->firstOrFail();

        $tglDekat = Carbon::today()->addMonths(2)->toDateString();
        $tglJauh = Carbon::today()->addMonths(10)->toDateString();

        // 1 permintaan aktif + 1 item obat dari faskes peminta
        $permintaan = Permintaan::updateOrCreate(
            [
                'faskes_id' => $faskesPeminta->id,
                'catatan' => '[DEMO-PBI12] Kebutuhan darurat obat untuk pencocokan FEFO.',
            ],
            [
                'urgensi_id' => $urgensi->id,
                'user_id' => $faskesUser->id,
                'status' => Permintaan::STATUS_DIAJUKAN,
            ]
        );

        PermintaanItem::updateOrCreate(
            [
                'permintaan_id' => $permintaan->id,
                'nama_obat' => $obat->nama_obat,
            ],
            [
                'satuan' => $obat->satuan ?: 'Box',
                'qty' => 25,
            ]
        );

        // Penyedia 1: kedaluwarsa ~2 bulan lagi (prioritas FEFO lebih tinggi)
        $stokDekat = Stok::updateOrCreate(
            [
                'faskes_id' => $faskesPenyediaDekat->id,
                'obat_id' => $obat->id,
                'no_batch' => 'DEMO-PBI12-FEFO-2M',
            ],
            [
                'jumlah' => 80,
                'tgl_kadaluwarsa' => $tglDekat,
            ]
        );

        $penawaranDekat = Penawaran::updateOrCreate(
            [
                'faskes_id' => $faskesPenyediaDekat->id,
                'judul' => '[DEMO-PBI12] Surplus Batch FEFO 2 Bulan',
            ],
            [
                'user_id' => $penyediaUser->id,
                'status' => Penawaran::STATUS_TERSEDIA,
                'catatan' => 'Stok surplus mendekati kedaluwarsa (~2 bulan lagi).',
            ]
        );

        PenawaranItem::updateOrCreate(
            [
                'penawaran_id' => $penawaranDekat->id,
                'obat_id' => $obat->id,
                'stok_id' => $stokDekat->id,
            ],
            [
                'jumlah' => 60,
                'tgl_kadaluwarsa' => $tglDekat,
            ]
        );

        // Penyedia 2: kedaluwarsa ~10 bulan lagi
        $stokJauh = Stok::updateOrCreate(
            [
                'faskes_id' => $faskesPenyediaJauh->id,
                'obat_id' => $obat->id,
                'no_batch' => 'DEMO-PBI12-FEFO-10M',
            ],
            [
                'jumlah' => 100,
                'tgl_kadaluwarsa' => $tglJauh,
            ]
        );

        $penawaranJauh = Penawaran::updateOrCreate(
            [
                'faskes_id' => $faskesPenyediaJauh->id,
                'judul' => '[DEMO-PBI12] Surplus Batch FEFO 10 Bulan',
            ],
            [
                'user_id' => $penyediaUser->id,
                'status' => Penawaran::STATUS_TERSEDIA,
                'catatan' => 'Stok surplus dengan masa simpan lebih panjang (~10 bulan lagi).',
            ]
        );

        PenawaranItem::updateOrCreate(
            [
                'penawaran_id' => $penawaranJauh->id,
                'obat_id' => $obat->id,
                'stok_id' => $stokJauh->id,
            ],
            [
                'jumlah' => 80,
                'tgl_kadaluwarsa' => $tglJauh,
            ]
        );
    }
}
