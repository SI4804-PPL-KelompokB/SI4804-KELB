<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreArsipLaporanRequest;
use App\Http\Requests\UpdateArsipLaporanRequest;
use App\Models\ArsipLaporan;
use App\Models\LogAktivitas;
use App\Services\ArsipLaporanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Web Controller untuk Halaman Manajemen Arsip Laporan Dinkes (PBI-19 / F20).
 */
class ArsipLaporanController extends Controller
{
    public function __construct(
        private readonly ArsipLaporanService $arsipService
    ) {}

    /**
     * GET /arsip
     * Menampilkan daftar arsip laporan bulanan Dinkes.
     */
    public function index(Request $request): View
    {
        $periode = $request->query('periode', 'all');
        $search = $request->query('search');

        $query = ArsipLaporan::with('user:id,name,role,jabatan');

        if (! empty($periode) && $periode !== 'all') {
            $query->periode($periode);
        }

        if (! empty($search)) {
            $query->search($search);
        }

        $arsip = $query->orderByDesc('periode')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $totalArsip = ArsipLaporan::count();
        $arsipBulanIni = ArsipLaporan::where('periode', now()->format('Y-m'))->count();
        $periodeOptions = ArsipLaporan::select('periode')
            ->distinct()
            ->orderByDesc('periode')
            ->pluck('periode');

        return view('arsip.index', compact(
            'arsip',
            'periode',
            'search',
            'totalArsip',
            'arsipBulanIni',
            'periodeOptions'
        ));
    }

    /**
     * POST /arsip
     * Menyimpan rekapitulasi laporan bulanan baru dari form Blade.
     */
    public function store(StoreArsipLaporanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $judul = trim((string) $validated['judul']);
        $periode = $validated['periode'];

        $ringkasan = $this->arsipService->hitungRekapBulanan($periode);

        if ($request->hasFile('file')) {
            $pathFile = $request->file('file')->store('arsip', 'local');
        } else {
            $pathFile = $this->arsipService->generateCsvFile($judul, $periode, $ringkasan);
        }

        $arsip = ArsipLaporan::create([
            'user_id'   => (int) Auth::id(),
            'judul'     => $judul,
            'periode'   => $periode,
            'path_file' => $pathFile,
            'catatan'   => $validated['catatan'] ?? null,
            'ringkasan' => $ringkasan,
        ]);

        LogAktivitas::record(
            'SIMPAN_ARSIP_LAPORAN',
            "Menyimpan arsip laporan bulanan '{$arsip->judul}' untuk periode {$arsip->periode}.",
            'arsip_laporan',
            $arsip->id
        );

        return redirect()->route('arsip.index')
            ->with('success', "Arsip laporan \"{$arsip->judul}\" berhasil disimpan.");
    }

    /**
     * PUT /arsip/{id}
     * Mengubah judul & catatan arsip laporan dari form Blade.
     */
    public function update(UpdateArsipLaporanRequest $request, int $id): RedirectResponse
    {
        $arsip = ArsipLaporan::findOrFail($id);
        $validated = $request->validated();
        $oldJudul = $arsip->judul;

        $arsip->update([
            'judul'   => trim((string) $validated['judul']),
            'catatan' => array_key_exists('catatan', $validated)
                ? $validated['catatan']
                : $arsip->catatan,
        ]);

        LogAktivitas::record(
            'UPDATE_ARSIP_LAPORAN',
            "Memperbarui judul arsip laporan #{$id}: '{$oldJudul}' -> '{$arsip->judul}'.",
            'arsip_laporan',
            $arsip->id
        );

        return redirect()->route('arsip.index')
            ->with('success', "Judul arsip laporan \"{$arsip->judul}\" berhasil diperbarui.");
    }

    /**
     * DELETE /arsip/{id}
     * Menghapus arsip laporan beserta berkas fisiknya dari storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        $arsip = ArsipLaporan::findOrFail($id);
        $judul = $arsip->judul;
        $periode = $arsip->periode;
        $pathFile = $arsip->path_file;

        LogAktivitas::record(
            'HAPUS_ARSIP_LAPORAN',
            "Menghapus arsip laporan '{$judul}' (Periode: {$periode}).",
            'arsip_laporan',
            $arsip->id
        );

        $arsip->delete();

        if (! empty($pathFile) && Storage::disk('local')->exists($pathFile)) {
            Storage::disk('local')->delete($pathFile);
        }

        return redirect()->route('arsip.index')
            ->with('success', "Arsip laporan \"{$judul}\" berhasil dihapus.");
    }

    /**
     * GET /arsip/{id}/download
     * Mengunduh berkas arsip laporan bulanan.
     */
    public function download(int $id): StreamedResponse
    {
        $arsip = ArsipLaporan::findOrFail($id);

        if (empty($arsip->path_file) || ! Storage::disk('local')->exists($arsip->path_file)) {
            $ringkasan = $arsip->ringkasan ?? $this->arsipService->hitungRekapBulanan($arsip->periode);
            $generatedPath = $this->arsipService->generateCsvFile($arsip->judul, $arsip->periode, $ringkasan);
            $arsip->update(['path_file' => $generatedPath]);
        }

        $extension = pathinfo($arsip->path_file, PATHINFO_EXTENSION) ?: 'csv';
        $downloadName = Str::slug($arsip->judul ?: "arsip-{$arsip->periode}") . ".{$extension}";

        return Storage::disk('local')->download($arsip->path_file, $downloadName);
    }
}
