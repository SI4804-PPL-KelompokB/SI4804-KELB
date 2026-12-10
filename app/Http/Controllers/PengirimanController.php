<?php

namespace App\Http\Controllers;

use App\Models\Pengiriman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PengirimanController extends Controller
{
    /**
     * PBI-15: Halaman Manajemen Surat Jalan & Pengiriman.
     */
    public function index(): View
    {
        $user = Auth::user()->load('faskes');
        $canCreate = $user->hasRole(['penyedia', 'faskes'])
            && (bool) $user->is_active
            && $user->faskes_id !== null;

        return view('pengiriman.index', compact('user', 'canCreate'));
    }

    /**
     * PBI-15: Halaman Detail & Cetak Surat Jalan Pengiriman.
     */
    public function show(int $id): View|RedirectResponse
    {
        $user = Auth::user()->load('faskes');

        $query = Pengiriman::with([
            'persetujuan.rekomendasi.permintaan.faskes.wilayah',
            'persetujuan.rekomendasi.permintaan.urgensi',
            'persetujuan.rekomendasi.permintaan.items',
            'persetujuan.rekomendasi.penyediaFaskes.wilayah',
            'persetujuan.rekomendasi.penawaranItem.obat.kategori',
            'kurir',
            'user:id,name,jabatan,role',
        ]);

        if ($user->hasRole('penyedia')) {
            $faskesId = $user->faskes_id;
            $query->whereHas('persetujuan.rekomendasi', fn ($q) => $q->where('penyedia_faskes_id', $faskesId));
        } elseif ($user->hasRole('faskes')) {
            $faskesId = $user->faskes_id;
            $query->whereHas('persetujuan.rekomendasi', function ($q) use ($faskesId) {
                $q->where('penyedia_faskes_id', $faskesId)
                    ->orWhereHas('permintaan', fn ($pq) => $pq->where('faskes_id', $faskesId));
            });
        }

        $pengiriman = $query->find($id);

        if (! $pengiriman) {
            return redirect()->route('pengiriman.index')
                ->with('error', "Surat jalan pengiriman dengan ID {$id} tidak ditemukan atau bukan milik fasilitas Anda.");
        }

        $isSupplier = $user->hasRole(['penyedia', 'faskes'])
            && $user->faskes_id !== null
            && $pengiriman->persetujuan?->rekomendasi?->penyedia_faskes_id === $user->faskes_id;

        $isPeminta = $user->hasRole(['faskes', 'penyedia'])
            && $user->faskes_id !== null
            && $pengiriman->persetujuan?->rekomendasi?->permintaan?->faskes_id === $user->faskes_id;

        $canConfirmReceipt = $user->hasRole(['admin', 'dinkes']) || $isPeminta;

        $kurirAktif = $isSupplier
            ? \App\Models\Kendaraan::where('faskes_id', $user->faskes_id)->where('status', 'aktif')->orderBy('nama_kurir')->get()
            : collect();

        return view('pengiriman.show', compact('user', 'pengiriman', 'isSupplier', 'isPeminta', 'canConfirmReceipt', 'kurirAktif'));
    }
}
