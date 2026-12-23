<?php

namespace App\Services;

use App\Models\LogPengiriman;
use App\Models\Pengiriman;
use App\Models\Permintaan;
use App\Models\User;

/**
 * Mengelola pengecekan hak akses dan relasi pengiriman untuk PBI-17 (Berita Acara Penerimaan).
 */
class BeritaAcaraAccessService
{
    /** @var array<int, ?Permintaan> */
    private array $permintaanCache = [];

    public function sudahDiterima(Pengiriman $pengiriman): bool
    {
        $terakhir = LogPengiriman::terakhirUntuk($pengiriman->id);

        return $terakhir?->status === LogPengiriman::STATUS_DITERIMA
            || $pengiriman->status === Pengiriman::STATUS_DITERIMA;
    }

    public function penyediaFaskesId(Pengiriman $pengiriman): ?int
    {
        $id = $pengiriman->persetujuan?->rekomendasi?->penyedia_faskes_id;

        return $id !== null ? (int) $id : null;
    }

    public function permintaanTerkait(Pengiriman $pengiriman): ?Permintaan
    {
        if (! array_key_exists($pengiriman->id, $this->permintaanCache)) {
            $this->permintaanCache[$pengiriman->id] = $pengiriman->persetujuan?->rekomendasi?->permintaan
                ?? Permintaan::where('pengiriman_id', $pengiriman->id)->first();
        }

        return $this->permintaanCache[$pengiriman->id];
    }

    public function tujuanFaskesId(Pengiriman $pengiriman): ?int
    {
        $id = $this->permintaanTerkait($pengiriman)?->faskes_id;

        return $id !== null ? (int) $id : null;
    }

    /**
     * Admin & Dinkes: melihat semua berita acara.
     * Faskes & Penyedia: hanya berita acara pada pengiriman yang melibatkan faskes miliknya.
     */
    public function bolehMelihat(Pengiriman $pengiriman, User $user): bool
    {
        if ($user->hasRole(['admin', 'dinkes'])) {
            return true;
        }

        if (! $user->hasRole(['faskes', 'penyedia']) || $user->faskes_id === null) {
            return false;
        }

        $faskesId = (int) $user->faskes_id;

        return $this->penyediaFaskesId($pengiriman) === $faskesId
            || $this->tujuanFaskesId($pengiriman) === $faskesId;
    }

    /**
     * Hanya faskes peminta (tujuan) yang berhak membuat, mengubah, memfinalkan, dan menghapus berita acara.
     */
    public function bolehMengelola(Pengiriman $pengiriman, User $user): bool
    {
        if (! $user->hasRole('faskes') || $user->faskes_id === null) {
            return false;
        }

        return $this->tujuanFaskesId($pengiriman) === (int) $user->faskes_id;
    }
}
