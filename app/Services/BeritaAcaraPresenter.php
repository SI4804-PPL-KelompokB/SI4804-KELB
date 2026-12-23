<?php

namespace App\Services;

use App\Models\BeritaAcaraPenerimaan;
use App\Models\BeritaAcaraPenerimaanItem;
use App\Models\Pengiriman;
use App\Models\User;

/**
 * Menyusun struktur respons JSON untuk PBI-17 (Berita Acara Penerimaan).
 */
class BeritaAcaraPresenter
{
    private const DATETIME_FORMAT = 'Y-m-d H:i:s';

    public function __construct(
        private readonly BeritaAcaraAccessService $access
    ) {}

    public function defaultItems(Pengiriman $pengiriman): array
    {
        $permintaan = $this->access->permintaanTerkait($pengiriman);
        $permintaan?->loadMissing('items');

        if ($permintaan && $permintaan->items->isNotEmpty()) {
            return $permintaan->items->map(fn ($item) => [
                'permintaan_item_id' => $item->id,
                'nama_obat' => $item->nama_obat,
                'satuan' => $item->satuan,
                'qty_dikirim' => (int) $item->qty,
                'qty_diterima' => (int) $item->qty,
                'kondisi' => BeritaAcaraPenerimaanItem::KONDISI_BAIK,
                'catatan' => '',
            ])->values()->all();
        }

        $penawaranItem = $pengiriman->persetujuan?->rekomendasi?->penawaranItem;
        if (! $penawaranItem) {
            return [];
        }

        $penawaranItem->loadMissing('obat');

        return [[
            'permintaan_item_id' => null,
            'nama_obat' => $penawaranItem->obat?->nama_obat ?? 'Obat Distribusi',
            'satuan' => $penawaranItem->obat?->satuan ?? 'Box',
            'qty_dikirim' => (int) $penawaranItem->jumlah,
            'qty_diterima' => (int) $penawaranItem->jumlah,
            'kondisi' => BeritaAcaraPenerimaanItem::KONDISI_BAIK,
            'catatan' => '',
        ]];
    }

    public function infoPengiriman(Pengiriman $pengiriman): array
    {
        $pengiriman->loadMissing(['kurir', 'persetujuan.rekomendasi.penyediaFaskes']);
        $permintaan = $this->access->permintaanTerkait($pengiriman);
        $permintaan?->loadMissing('faskes');
        $kurir = $pengiriman->kurir;

        return [
            'id' => $pengiriman->id,
            'no_surat_jalan' => $pengiriman->no_surat_jalan,
            'status_pengiriman' => $pengiriman->status,
            'tgl_kirim' => $pengiriman->tgl_kirim?->format(self::DATETIME_FORMAT),
            'estimasi_tiba' => $pengiriman->estimasi_tiba?->format(self::DATETIME_FORMAT),
            'dari' => $pengiriman->persetujuan?->rekomendasi?->penyediaFaskes?->nama_faskes,
            'menuju' => $permintaan?->faskes?->nama_faskes,
            'kurir' => $kurir ? [
                'nama' => $kurir->nama_kurir,
                'jenis_kendaraan' => $kurir->jenis_kendaraan,
                'plat_nomor' => $kurir->plat_nomor,
                'telepon' => $kurir->nomor_telepon,
            ] : null,
        ];
    }

    public function format(BeritaAcaraPenerimaan $bap, User $user): array
    {
        $pengiriman = $bap->pengiriman;
        $bolehKelola = $pengiriman ? $this->access->bolehMengelola($pengiriman, $user) : false;
        $items = $bap->items;

        return [
            'id' => $bap->id,
            'pengiriman_id' => $bap->pengiriman_id,
            'no_berita_acara' => $bap->no_berita_acara,
            'tgl_penerimaan' => $bap->tgl_penerimaan?->format(self::DATETIME_FORMAT),
            'status' => $bap->status,
            'status_label' => $bap->status_label,
            'finalized_at' => $bap->finalized_at?->format(self::DATETIME_FORMAT),
            'catatan' => $bap->catatan,
            'lampiran' => $bap->lampiran_path ? [
                'nama' => $bap->lampiran_nama ?: basename($bap->lampiran_path),
                'url' => url("/api/berita-acara/{$bap->id}/lampiran"),
                'download_url' => url("/api/berita-acara/{$bap->id}/lampiran?download=1"),
            ] : null,
            'dibuat_oleh' => $bap->user ? [
                'id' => $bap->user->id,
                'name' => $bap->user->name,
                'role' => $bap->user->role,
            ] : null,
            'info' => $pengiriman ? $this->infoPengiriman($pengiriman) : null,
            'ringkasan' => [
                'jumlah_baris' => $items->count(),
                'total_dikirim' => (int) $items->sum('qty_dikirim'),
                'total_diterima' => (int) $items->sum('qty_diterima'),
                'total_baik' => (int) $items->where('kondisi', BeritaAcaraPenerimaanItem::KONDISI_BAIK)->sum('qty_diterima'),
                'total_rusak' => (int) $items->where('kondisi', BeritaAcaraPenerimaanItem::KONDISI_RUSAK)->sum('qty_diterima'),
            ],
            'items' => $items->map(fn (BeritaAcaraPenerimaanItem $item) => [
                'id' => $item->id,
                'permintaan_item_id' => $item->permintaan_item_id,
                'nama_obat' => $item->nama_obat,
                'satuan' => $item->satuan,
                'qty_dikirim' => $item->qty_dikirim,
                'qty_diterima' => $item->qty_diterima,
                'kondisi' => $item->kondisi,
                'kondisi_label' => $item->kondisi_label,
                'catatan' => $item->catatan,
            ])->values(),
            'izin' => [
                'boleh_ubah' => $bolehKelola && $bap->isDraft(),
                'boleh_finalkan' => $bolehKelola && $bap->isDraft(),
                'boleh_hapus' => $bolehKelola && $bap->isDraft(),
                'boleh_lapor_bermasalah' => $bolehKelola && $bap->isFinal(),
            ],
            'created_at' => $bap->created_at?->format(self::DATETIME_FORMAT),
            'updated_at' => $bap->updated_at?->format(self::DATETIME_FORMAT),
        ];
    }
}
