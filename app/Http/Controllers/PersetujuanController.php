<?php

namespace App\Http\Controllers;

use App\Models\Persetujuan;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PersetujuanController extends Controller
{
    /**
     * PBI-13: Halaman Tanggapan & Persetujuan Bantuan Penyedia.
     */
    public function index(): View
    {
        $user = Auth::user()->load('faskes');
        $canRespond = $user->hasRole(['penyedia', 'faskes'])
            && (bool) $user->is_active;

        return view('persetujuan.index', compact('user', 'canRespond'));
    }

    /**
     * PBI-13: Halaman cetak Surat Keterangan Bersedia / Tidak Bersedia.
     */
    public function surat(int $id): View
    {
        $user = Auth::user();

        $query = Persetujuan::with([
            'rekomendasi.permintaan.faskes.wilayah',
            'rekomendasi.permintaan.urgensi',
            'rekomendasi.permintaan.items',
            'rekomendasi.penyediaFaskes.wilayah',
            'rekomendasi.penawaranItem.obat',
            'rekomendasi.penawaranItem.stok',
            'rekomendasi.dinkesUser:id,name,jabatan,role',
            'user:id,name,jabatan,role',
            'pengiriman:id,persetujuan_id,no_surat_jalan,status,tgl_kirim',
        ]);

        if ($user->hasRole('penyedia')) {
            $faskesId = $user->faskes_id;
            $query->whereHas('rekomendasi', fn ($q) => $q->where('penyedia_faskes_id', $faskesId));
        } elseif ($user->hasRole('faskes')) {
            $faskesId = $user->faskes_id;
            $query->whereHas('rekomendasi', function ($q) use ($faskesId) {
                $q->where('penyedia_faskes_id', $faskesId)
                    ->orWhereHas('permintaan', fn ($pq) => $pq->where('faskes_id', $faskesId));
            });
        }

        $persetujuan = $query->findOrFail($id);

        if (empty($persetujuan->no_surat_keterangan)) {
            $persetujuan->update([
                'no_surat_keterangan' => Persetujuan::generateNoSuratKeterangan($persetujuan->status),
            ]);
            $persetujuan->refresh();
        }

        return view('persetujuan.surat', compact('persetujuan'));
    }
}
