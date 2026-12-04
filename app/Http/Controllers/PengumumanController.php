<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePengumumanRequest;
use App\Http\Requests\UpdatePengumumanRequest;
use App\Models\LogAktivitas;
use App\Models\Pengumuman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Web Controller untuk Halaman Papan Pengumuman Info Darurat (PBI-20 / F21).
 * Menangani antarmuka papan pengumuman dan form CRUD berbasis Blade/HTML.
 */
class PengumumanController extends Controller
{
    /**
     * GET /pengumuman
     * Menampilkan halaman papan pengumuman info darurat.
     * Izin: semua role yang terautentikasi (Kelola penuh hanya admin & dinkes).
     */
    public function index(Request $request): View
    {
        $kategori = $request->query('kategori', 'all');
        $search = $request->query('search');

        $query = Pengumuman::with('user:id,name,role,jabatan');

        if (!empty($kategori) && $kategori !== 'all') {
            $query->kategori($kategori);
        }

        if (!empty($search)) {
            $query->search($search);
        }

        $pengumuman = $query
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $totalCount = Pengumuman::count();
        $pinnedCount = Pengumuman::where('is_pinned', true)->count();
        $krisisCount = Pengumuman::where('kategori_info', 'krisis_stok')->count();

        $canManage = Auth::user()->hasRole(['admin', 'dinkes']);

        return view('pengumuman.index', compact(
            'pengumuman',
            'kategori',
            'search',
            'totalCount',
            'pinnedCount',
            'krisisCount',
            'canManage'
        ));
    }

    /**
     * POST /pengumuman
     * Menerbitkan pengumuman info darurat baru dari form Blade.
     * Izin: dinkes, admin.
     */
    public function store(StorePengumumanRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $pengumuman = Pengumuman::create([
            'user_id'       => (int) Auth::id(),
            'judul'         => $validated['judul'],
            'isi'           => $validated['isi'],
            'kategori_info' => $validated['kategori_info'] ?? 'krisis_stok',
            'is_pinned'     => $request->boolean('is_pinned'),
        ]);

        LogAktivitas::record(
            'BUAT_PENGUMUMAN',
            "Menerbitkan pengumuman info darurat: '{$pengumuman->judul}'.",
            'pengumuman',
            $pengumuman->id
        );

        return redirect()->route('pengumuman.index')
            ->with('success', "Pengumuman \"{$pengumuman->judul}\" berhasil dipublikasikan.");
    }

    /**
     * PUT /pengumuman/{id}
     * Memperbarui isi teks dan metadata pengumuman dari form Blade.
     * Izin: dinkes, admin.
     */
    public function update(UpdatePengumumanRequest $request, int $id): RedirectResponse
    {
        $pengumuman = Pengumuman::findOrFail($id);
        $validated = $request->validated();

        $pengumuman->update([
            'judul'         => $validated['judul'] ?? $pengumuman->judul,
            'isi'           => $validated['isi'],
            'kategori_info' => $validated['kategori_info'] ?? $pengumuman->kategori_info,
            'is_pinned'     => $request->boolean('is_pinned'),
        ]);

        LogAktivitas::record(
            'UPDATE_PENGUMUMAN',
            "Memperbarui pengumuman #{$id}: '{$pengumuman->judul}'.",
            'pengumuman',
            $pengumuman->id
        );

        return redirect()->route('pengumuman.index')
            ->with('success', "Pengumuman \"{$pengumuman->judul}\" berhasil diperbarui.");
    }

    /**
     * DELETE /pengumuman/{id}
     * Menghapus pengumuman dari form Blade.
     * Izin: dinkes, admin.
     */
    public function destroy(int $id): RedirectResponse
    {
        $pengumuman = Pengumuman::findOrFail($id);
        $judul = $pengumuman->judul;

        LogAktivitas::record(
            'HAPUS_PENGUMUMAN',
            "Menghapus pengumuman '{$judul}'.",
            'pengumuman',
            $pengumuman->id
        );

        $pengumuman->delete();

        return redirect()->route('pengumuman.index')
            ->with('success', "Pengumuman \"{$judul}\" berhasil dihapus.");
    }
}
