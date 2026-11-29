<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUrgensiRequest;
use App\Http\Requests\UpdateUrgensiRequest;
use App\Models\LogAktivitas;
use App\Models\Urgensi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UrgensiController extends Controller
{
    public function index(): View
    {
        $urgensi = Urgensi::withCount('permintaan')
            ->orderBy('batas_waktu_jam', 'asc')
            ->get();

        $canManage = Auth::user()->hasRole(['admin', 'dinkes']);

        return view('urgensi.index', compact('urgensi', 'canManage'));
    }

    public function store(StoreUrgensiRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $urgensi = Urgensi::create([
            'nama_level' => $validated['nama_level'],
            'batas_waktu_jam' => (int) $validated['batas_waktu_jam'],
        ]);

        LogAktivitas::record(
            'TAMBAH_MASTER_URGENSI',
            "Menambahkan master tingkat urgensi baru: '{$urgensi->nama_level}' (Batas waktu: {$urgensi->batas_waktu_jam} jam).",
            'urgensi',
            $urgensi->id
        );

        return redirect()->route('urgensi.index')
            ->with('success', "Tingkat urgensi \"{$urgensi->nama_level}\" berhasil ditambahkan.");
    }

    public function update(UpdateUrgensiRequest $request, int $id): RedirectResponse
    {
        $urgensi = Urgensi::findOrFail($id);
        $oldName = $urgensi->nama_level;
        $oldJam = $urgensi->batas_waktu_jam;
        $validated = $request->validated();

        $urgensi->update([
            'nama_level' => $validated['nama_level'],
            'batas_waktu_jam' => (int) $validated['batas_waktu_jam'],
        ]);

        LogAktivitas::record(
            'UPDATE_MASTER_URGENSI',
            "Memperbarui master urgensi #{$id}: level '{$oldName}' -> '{$urgensi->nama_level}', batas waktu {$oldJam} jam -> {$urgensi->batas_waktu_jam} jam.",
            'urgensi',
            $urgensi->id
        );

        return redirect()->route('urgensi.index')
            ->with('success', "Tingkat urgensi \"{$urgensi->nama_level}\" berhasil diperbarui.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $urgensi = Urgensi::withCount('permintaan')->findOrFail($id);

        if ($urgensi->isReferenced()) {
            return redirect()->route('urgensi.index')
                ->with('error', "Tingkat urgensi \"{$urgensi->nama_level}\" tidak dapat dihapus karena masih digunakan oleh {$urgensi->permintaan_count} dokumen permintaan darurat.");
        }

        LogAktivitas::record(
            'HAPUS_MASTER_URGENSI',
            "Menghapus master tingkat urgensi '{$urgensi->nama_level}' ({$urgensi->batas_waktu_jam} jam).",
            'urgensi',
            $urgensi->id
        );

        $namaLevel = $urgensi->nama_level;
        $urgensi->delete();

        return redirect()->route('urgensi.index')
            ->with('success', "Tingkat urgensi \"{$namaLevel}\" berhasil dihapus.");
    }
}
