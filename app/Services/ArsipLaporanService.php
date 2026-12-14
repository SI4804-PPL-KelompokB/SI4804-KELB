<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ArsipLaporanService
{
    /**
     * Menghitung rekapitulasi statistik bulanan dari tabel-tabel operasional MedStock.id
     * untuk periode tertentu (format YYYY-MM).
     *
     * @return array<string, int>
     */
    public function hitungRekapBulanan(string $periode): array
    {
        $date = Carbon::createFromFormat('Y-m', $periode);
        $start = $date->copy()->startOfMonth()->startOfDay();
        $end = $date->copy()->endOfMonth()->endOfDay();

        $totalPermintaan = Schema::hasTable('permintaan')
            ? DB::table('permintaan')->whereBetween('created_at', [$start, $end])->count()
            : 0;

        $permintaanKritis = 0;
        if (Schema::hasTable('permintaan') && Schema::hasTable('urgensi')) {
            $permintaanKritis = DB::table('permintaan')
                ->join('urgensi', 'permintaan.urgensi_id', '=', 'urgensi.id')
                ->whereBetween('permintaan.created_at', [$start, $end])
                ->where(function ($q) {
                    $q->where('urgensi.nama_level', 'like', '%Kritis%')
                      ->orWhere('urgensi.batas_waktu_jam', '<=', 4);
                })
                ->count();
        }

        $totalPenawaran = Schema::hasTable('penawaran')
            ? DB::table('penawaran')->whereBetween('created_at', [$start, $end])->count()
            : 0;

        $totalRekomendasi = Schema::hasTable('rekomendasi')
            ? DB::table('rekomendasi')->whereBetween('created_at', [$start, $end])->count()
            : 0;

        $totalPersetujuan = Schema::hasTable('persetujuan')
            ? DB::table('persetujuan')->whereBetween('created_at', [$start, $end])->count()
            : 0;

        $totalPengiriman = Schema::hasTable('pengiriman')
            ? DB::table('pengiriman')->whereBetween('created_at', [$start, $end])->count()
            : 0;

        $totalPenerimaan = Schema::hasTable('penerimaan')
            ? DB::table('penerimaan')->whereBetween('created_at', [$start, $end])->count()
            : 0;

        $totalStokAktif = Schema::hasTable('stok')
            ? DB::table('stok')->where('jumlah', '>', 0)->count()
            : 0;

        return [
            'total_permintaan'  => $totalPermintaan,
            'permintaan_kritis' => $permintaanKritis,
            'total_penawaran'   => $totalPenawaran,
            'total_rekomendasi' => $totalRekomendasi,
            'total_persetujuan' => $totalPersetujuan,
            'total_pengiriman'  => $totalPengiriman,
            'total_penerimaan'  => $totalPenerimaan,
            'total_stok_aktif'  => $totalStokAktif,
        ];
    }

    /**
     * Membuat file CSV rekapitulasi bulanan dan menyimpannya ke storage lokal.
     */
    public function generateCsvFile(string $judul, string $periode, array $ringkasan): string
    {
        $filename = sprintf('arsip/rekap-laporan-%s-%s.csv', $periode, now()->format('YmdHisv'));

        $lines = [
            'MedStock.id - Arsip Laporan Bulanan Dinas Kesehatan',
            sprintf('Judul,"%s"', str_replace('"', '""', $judul)),
            sprintf('Periode,%s', $periode),
            sprintf('Dibuat Pada,%s', now()->format('Y-m-d H:i:s')),
            '',
            'Indikator,Jumlah',
            sprintf('Total Permintaan Darurat,%d', $ringkasan['total_permintaan'] ?? 0),
            sprintf('Permintaan Tingkat Kritis,%d', $ringkasan['permintaan_kritis'] ?? 0),
            sprintf('Total Penawaran Surplus,%d', $ringkasan['total_penawaran'] ?? 0),
            sprintf('Total Rekomendasi Distribusi,%d', $ringkasan['total_rekomendasi'] ?? 0),
            sprintf('Total Persetujuan Bantuan,%d', $ringkasan['total_persetujuan'] ?? 0),
            sprintf('Total Pengiriman (Surat Jalan),%d', $ringkasan['total_pengiriman'] ?? 0),
            sprintf('Total Penerimaan (BAP),%d', $ringkasan['total_penerimaan'] ?? 0),
            sprintf('Total Batch Stok Aktif,%d', $ringkasan['total_stok_aktif'] ?? 0),
        ];

        Storage::disk('local')->put($filename, implode("\n", $lines));

        return $filename;
    }
}
