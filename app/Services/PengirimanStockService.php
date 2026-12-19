<?php

namespace App\Services;

use App\Models\PenawaranItem;
use App\Models\Rekomendasi;
use App\Models\Stok;

class PengirimanStockService
{
    /**
     * Kurangi/tambahkan stok sumber berdasarkan jumlah item permintaan yang
     * cocok dengan obat pada item penawaran. Dipanggil di dalam DB transaction.
     */
    public function adjustSourceStock(?Rekomendasi $rekomendasi, int $direction): void
    {
        $item = $rekomendasi?->penawaranItem;
        $stock = $item?->stok;

        if (! $item || ! $stock) {
            abort(422, 'Item penawaran belum terhubung dengan batch stok. Perbarui penawaran sebelum menerbitkan surat jalan.');
        }

        $qty = $this->resolveRequestedQty(
            $rekomendasi,
            $item,
            'Jumlah permintaan tidak valid atau melebihi jumlah item penawaran.'
        );

        $locked = Stok::whereKey($stock->id)->lockForUpdate()->first();
        if (! $locked) {
            abort(422, 'Batch stok penyedia tidak ditemukan.');
        }

        if ($direction < 0) {
            if ($locked->jumlah < $qty) {
                abort(422, 'Stok fisik penyedia tidak mencukupi untuk pengiriman.');
            }
            $locked->jumlah -= $qty;
        } else {
            $locked->jumlah += $qty;
        }

        $locked->save();
    }

    /**
     * Tambahkan stok ke faskes tujuan saat penerimaan dikonfirmasi.
     * Dipanggil di dalam DB transaction.
     */
    public function adjustDestinationStock(?Rekomendasi $rekomendasi): void
    {
        $item = $rekomendasi?->penawaranItem;
        $source = $item?->stok;
        $destinationId = $rekomendasi?->permintaan?->faskes_id;

        if (! $item || ! $source || ! $destinationId) {
            abort(422, 'Data batch obat atau fasilitas penerima belum lengkap.');
        }

        $qty = $this->resolveRequestedQty(
            $rekomendasi,
            $item,
            'Jumlah obat yang diterima tidak valid.'
        );

        $destination = Stok::where('faskes_id', $destinationId)
            ->where('obat_id', $source->obat_id)
            ->where('no_batch', $source->no_batch)
            ->lockForUpdate()
            ->first();

        if ($destination) {
            $destination->jumlah += $qty;
            $destination->save();

            return;
        }

        Stok::create([
            'faskes_id' => $destinationId,
            'obat_id' => $source->obat_id,
            'jumlah' => $qty,
            'tgl_kadaluwarsa' => $source->tgl_kadaluwarsa,
            'no_batch' => $source->no_batch,
        ]);
    }

    private function resolveRequestedQty(Rekomendasi $rekomendasi, PenawaranItem $item, string $errorMessage): int
    {
        $targetName = mb_strtolower(trim($item->obat?->nama_obat ?? ''));

        $requested = $rekomendasi->permintaan?->items?->first(
            fn ($requestItem) => mb_strtolower(trim($requestItem->nama_obat)) === $targetName
        );

        $qty = (int) ($requested?->qty ?? 0);
        if ($qty <= 0 || $qty > $item->jumlah) {
            abort(422, $errorMessage);
        }

        return $qty;
    }
}
