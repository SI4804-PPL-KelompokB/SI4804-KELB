<?php

namespace App\Services;

use App\Models\Faskes;
use App\Models\Penawaran;
use App\Models\PenawaranItem;
use App\Models\Permintaan;
use App\Models\PermintaanItem;
use App\Models\Rekomendasi;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class RekomendasiDistribusiService
{
       public function cariKandidatUntukPermintaan(Permintaan $permintaan): array
    {
        $permintaan->loadMissing([
            'faskes.wilayah',
            'urgensi',
            'items',
        ]);

        $today = Carbon::today();
        $pemintaFaskes = $permintaan->faskes;
        $requestedItems = $permintaan->items;

        if ($requestedItems->isEmpty() || ! $pemintaFaskes) {
            return [];
        }

        $surplusItems = $this->ambilSurplusItems($permintaan, $requestedItems, $today);

        $existingRecommendedIds = Rekomendasi::where('permintaan_id', $permintaan->id)
            ->pluck('penyedia_faskes_id')
            ->all();

        $kandidatList = [];

        foreach ($surplusItems as $surplus) {
            $kandidat = $this->bentukKandidat(
                $permintaan,
                $pemintaFaskes,
                $requestedItems,
                $surplus,
                $existingRecommendedIds,
                $today
            );

            if ($kandidat !== null) {
                $kandidatList[] = $kandidat;
            }
        }

        $this->urutkanKandidat($kandidatList);

        return $kandidatList;
    }

    private function ambilSurplusItems(Permintaan $permintaan, $requestedItems, Carbon $today)
    {
        $requestedNames = $requestedItems
            ->map(fn (PermintaanItem $item) => mb_strtolower(trim($item->nama_obat)))
            ->unique()
            ->values();

        return PenawaranItem::with([
            'penawaran.faskes.wilayah',
            'obat.kategori',
            'stok',
        ])
            ->whereNotNull('stok_id')
            ->where('jumlah', '>', 0)
            ->whereDate('tgl_kadaluwarsa', '>=', $today->toDateString())
            ->whereHas('penawaran', function ($query) use ($permintaan) {
                $query->where('status', Penawaran::STATUS_TERSEDIA)
                    ->where('faskes_id', '!=', $permintaan->faskes_id);
            })
            ->whereDoesntHave('rekomendasi', function ($query) {
                $query->where('status', '!=', Rekomendasi::STATUS_DITOLAK);
            })
            ->whereHas('obat', function ($query) use ($requestedNames) {
                $query->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(nama_obat))'), $requestedNames->all());
            })
            ->orderBy('tgl_kadaluwarsa', 'asc')
            ->get();
    }

    private function bentukKandidat(
        Permintaan $permintaan,
        $pemintaFaskes,
        $requestedItems,
        PenawaranItem $surplus,
        array $existingRecommendedIds,
        Carbon $today
    ): ?array {
        $stok = $surplus->stok;

        if (! $this->stokLayak($stok, $surplus)) {
            return null;
        }

        $penyediaFaskes = $surplus->penawaran?->faskes;
        $obat = $surplus->obat;

        if (! $penyediaFaskes || ! $obat) {
            return null;
        }

        $matchedItem = $requestedItems->first(
            fn (PermintaanItem $reqItem) => mb_strtolower(trim($reqItem->nama_obat)) === mb_strtolower(trim($obat->nama_obat))
        );

        if (! $matchedItem || $surplus->jumlah < $matchedItem->qty) {
            return null;
        }

        $rincianSkor = $this->hitungSkor(
            $permintaan,
            $pemintaFaskes,
            $penyediaFaskes,
            $surplus,
            $matchedItem->qty,
            $today
        );

        $sisaHari = (int) $today->diffInDays(Carbon::parse($surplus->tgl_kadaluwarsa)->startOfDay(), false);
        $satuWilayah = $pemintaFaskes->wilayah_id !== null
            && $penyediaFaskes->wilayah_id === $pemintaFaskes->wilayah_id;

        return [
            'penawaran_item_id' => $surplus->id,
            'penawaran_id' => $surplus->penawaran_id,
            'penyedia_faskes_id' => $penyediaFaskes->id,
            'nama_faskes' => $penyediaFaskes->nama_faskes,
            'jenis_faskes' => $penyediaFaskes->jenis,
            'kota' => $penyediaFaskes->kota,
            'wilayah_id' => $penyediaFaskes->wilayah_id,
            'nama_wilayah' => $penyediaFaskes->wilayah?->nama_wilayah ?? '-',
            'satu_wilayah' => $satuWilayah,
            'obat_id' => $obat->id,
            'nama_obat' => $obat->nama_obat,
            'satuan' => $obat->satuan,
            'kategori' => $obat->kategori?->name ?? '-',
            'qty_diminta' => $matchedItem->qty,
            'jumlah_tersedia' => min($surplus->jumlah, $stok->jumlah),
            'stok_id' => $stok->id,
            'tgl_kadaluwarsa' => Carbon::parse($surplus->tgl_kadaluwarsa)->toDateString(),
            'sisa_hari_kadaluwarsa' => $sisaHari,
            'sudah_direkomendasikan' => in_array($penyediaFaskes->id, $existingRecommendedIds, true),
            'skor_kecocokan' => $rincianSkor['total'],
            'rincian_skor' => $rincianSkor,
        ];
    }

    private function stokLayak($stok, PenawaranItem $surplus): bool
    {
        if (! $stok || $stok->isExpired()) {
            return false;
        }

        if ($stok->jumlah < $surplus->jumlah || $stok->obat_id !== $surplus->obat_id) {
            return false;
        }

        if ($stok->tgl_kadaluwarsa?->toDateString() !== $surplus->tgl_kadaluwarsa?->toDateString()) {
            return false;
        }

        $batchSudahDirekomendasikan = PenawaranItem::where('stok_id', $stok->id)
            ->whereHas('rekomendasi', function ($query) {
                $query->where('status', '!=', Rekomendasi::STATUS_DITOLAK);
            })->exists();

        if ($batchSudahDirekomendasikan) {
            return false;
        }

        $totalDitawarkan = PenawaranItem::query()
            ->join('penawaran', 'penawaran.id', '=', 'penawaran_item.penawaran_id')
            ->where('penawaran_item.stok_id', $stok->id)
            ->where('penawaran.status', Penawaran::STATUS_TERSEDIA)
            ->sum('penawaran_item.jumlah');

        return $totalDitawarkan <= $stok->jumlah;
    }

    private function urutkanKandidat(array &$kandidatList): void
    {
        usort($kandidatList, function (array $a, array $b) {
            if ($a['skor_kecocokan'] !== $b['skor_kecocokan']) {
                return $b['skor_kecocokan'] <=> $a['skor_kecocokan'];
            }

            if ($a['satu_wilayah'] !== $b['satu_wilayah']) {
                return $a['satu_wilayah'] ? -1 : 1;
            }

            if ($a['tgl_kadaluwarsa'] !== $b['tgl_kadaluwarsa']) {
                return $a['tgl_kadaluwarsa'] <=> $b['tgl_kadaluwarsa'];
            }

            return $b['jumlah_tersedia'] <=> $a['jumlah_tersedia'];
        });
    }


    public function hitungSkor(
        Permintaan $permintaan,
        Faskes $pemintaFaskes,
        Faskes $penyediaFaskes,
        ?PenawaranItem $surplus = null,
        int $qtyDiminta = 1,
        ?Carbon $today = null
    ): array {
        $today ??= Carbon::today();
        $batasJam = $permintaan->urgensi?->batas_waktu_jam ?? 24;

        $skorUrgensi = match (true) {
            $batasJam <= 2 => 30.0,
            $batasJam <= 6 => 25.0,
            $batasJam <= 12 => 20.0,
            $batasJam <= 24 => 15.0,
            default => 10.0,
        };

        if ($pemintaFaskes->wilayah_id !== null && $penyediaFaskes->wilayah_id === $pemintaFaskes->wilayah_id) {
            $skorWilayah = 30.0;
        } elseif (
            $pemintaFaskes->kota
            && $penyediaFaskes->kota
            && mb_strtolower(trim($pemintaFaskes->kota)) === mb_strtolower(trim($penyediaFaskes->kota))
        ) {
            $skorWilayah = 18.0;
        } else {
            $skorWilayah = 8.0;
        }

        $skorStok = 0.0;
        $skorFefo = 0.0;

        if ($surplus) {
            $qty = max(1, $qtyDiminta);
            if ($surplus->jumlah >= $qty * 2) {
                $skorStok = 20.0;
            } elseif ($surplus->jumlah >= $qty) {
                $rasioSurplus = min(1.0, ($surplus->jumlah - $qty) / $qty);
                $skorStok = round(15.0 + (5.0 * $rasioSurplus), 2);
            }

            $sisaHari = (int) $today->diffInDays(Carbon::parse($surplus->tgl_kadaluwarsa)->startOfDay(), false);
            $skorFefo = match (true) {
                $sisaHari <= 30 => 20.0,
                $sisaHari <= 90 => 16.0,
                $sisaHari <= 180 => 12.0,
                $sisaHari <= 365 => 8.0,
                default => 5.0,
            };
        }

        $total = round($skorUrgensi + $skorWilayah + $skorStok + $skorFefo, 2);

        return [
            'urgensi' => $skorUrgensi,
            'wilayah' => $skorWilayah,
            'stok' => $skorStok,
            'fefo' => $skorFefo,
            'total' => $total,
        ];
    }

    public function ringkasanPermintaanDenganKandidat(Collection $permintaanList): array
    {
        return $permintaanList->map(function (Permintaan $permintaan) {
            $kandidat = $this->cariKandidatUntukPermintaan($permintaan);

            return [
                'permintaan' => [
                    'id' => $permintaan->id,
                    'status' => $permintaan->status,
                    'catatan' => $permintaan->catatan,
                    'created_at' => $permintaan->created_at?->toISOString(),
                    'faskes' => $permintaan->faskes ? [
                        'id' => $permintaan->faskes->id,
                        'nama_faskes' => $permintaan->faskes->nama_faskes,
                        'jenis' => $permintaan->faskes->jenis,
                        'kota' => $permintaan->faskes->kota,
                        'wilayah_id' => $permintaan->faskes->wilayah_id,
                        'nama_wilayah' => $permintaan->faskes->wilayah?->nama_wilayah ?? '-',
                    ] : null,
                    'urgensi' => $permintaan->urgensi ? [
                        'id' => $permintaan->urgensi->id,
                        'nama_level' => $permintaan->urgensi->nama_level,
                        'batas_waktu_jam' => $permintaan->urgensi->batas_waktu_jam,
                    ] : null,
                    'items' => $permintaan->items->map(fn (PermintaanItem $item) => [
                        'id' => $item->id,
                        'nama_obat' => $item->nama_obat,
                        'satuan' => $item->satuan,
                        'qty' => $item->qty,
                    ])->values(),
                ],
                'total_kandidat' => count($kandidat),
                'skor_tertinggi' => $kandidat[0]['skor_kecocokan'] ?? 0,
                'kandidat' => $kandidat,
            ];
        })->sortByDesc(function (array $entry) {
            $batasJam = $entry['permintaan']['urgensi']['batas_waktu_jam'] ?? 9999;

            return ($entry['total_kandidat'] > 0 ? 100000 : 0) + (10000 - $batasJam) + $entry['skor_tertinggi'];
        })->values()->all();
    }
}
