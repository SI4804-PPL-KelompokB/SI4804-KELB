<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePengumumanRequest;
use App\Http\Requests\UpdatePengumumanRequest;
use App\Models\LogAktivitas;
use App\Models\Pengumuman;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * API Controller untuk Pengelolaan Papan Pengumuman Info Darurat (PBI-20 / F21).
 *
 * Konvensi response JSON:
 *   Sukses : { "status": "success", "message": "...", "data": {...} }
 *   Error  : { "status": "error",   "message": "...", "errors": {...} }
 */
class PengumumanController extends Controller
{
    /**
     * GET /api/pengumuman
     * Menampilkan daftar papan pengumuman info darurat.
     * Izin: semua role yang terautentikasi.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Pengumuman::with('user:id,name,role,jabatan');

        if ($request->filled('kategori')) {
            $query->kategori($request->query('kategori'));
        }

        if ($request->filled('search')) {
            $query->search($request->query('search'));
        }

        $pengumuman = $query
            ->orderByDesc('is_pinned')
            ->latest()
            ->get();

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar pengumuman info darurat berhasil diambil.',
            'data'    => $pengumuman,
        ]);
    }

    /**
     * POST /api/pengumuman
     * Membuat pengumuman info darurat baru.
     * Izin: dinkes, admin.
     */
    public function store(StorePengumumanRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $pengumuman = Pengumuman::create([
            'user_id'       => (int) Auth::id(),
            'judul'         => $validated['judul'],
            'isi'           => $validated['isi'],
            'kategori_info' => $validated['kategori_info'] ?? 'krisis_stok',
            'is_pinned'     => (bool) ($validated['is_pinned'] ?? false),
        ]);

        LogAktivitas::record(
            'BUAT_PENGUMUMAN',
            "Menerbitkan pengumuman info darurat: '{$pengumuman->judul}'.",
            'pengumuman',
            $pengumuman->id
        );

        $pengumuman->load('user:id,name,role,jabatan');

        return response()->json([
            'status'  => 'success',
            'message' => "Pengumuman \"{$pengumuman->judul}\" berhasil dipublikasikan.",
            'data'    => $pengumuman,
        ], 201);
    }

    /**
     * GET /api/pengumuman/{id}
     * Menampilkan detail satu pengumuman info darurat.
     * Izin: semua role yang terautentikasi.
     */
    public function show(int $id): JsonResponse
    {
        $pengumuman = Pengumuman::with('user:id,name,role,jabatan')->find($id);

        if (!$pengumuman) {
            return response()->json([
                'status'  => 'error',
                'message' => "Pengumuman dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Detail pengumuman berhasil diambil.',
            'data'    => $pengumuman,
        ]);
    }

    /**
     * PUT /api/pengumuman/{id}
     * Mengubah isi teks (serta judul/kategori bila disertakan) pengumuman.
     * Izin: dinkes, admin.
     */
    public function update(UpdatePengumumanRequest $request, int $id): JsonResponse
    {
        $pengumuman = Pengumuman::find($id);

        if (!$pengumuman) {
            return response()->json([
                'status'  => 'error',
                'message' => "Pengumuman dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $validated = $request->validated();

        $pengumuman->update([
            'judul'         => $validated['judul'] ?? $pengumuman->judul,
            'isi'           => $validated['isi'],
            'kategori_info' => $validated['kategori_info'] ?? $pengumuman->kategori_info,
            'is_pinned'     => array_key_exists('is_pinned', $validated)
                ? (bool) $validated['is_pinned']
                : $pengumuman->is_pinned,
        ]);

        LogAktivitas::record(
            'UPDATE_PENGUMUMAN',
            "Memperbarui pengumuman #{$id}: '{$pengumuman->judul}'.",
            'pengumuman',
            $pengumuman->id
        );

        return response()->json([
            'status'  => 'success',
            'message' => "Pengumuman \"{$pengumuman->judul}\" berhasil diperbarui.",
            'data'    => $pengumuman->fresh('user:id,name,role,jabatan'),
        ]);
    }

    /**
     * DELETE /api/pengumuman/{id}
     * Menghapus pengumuman dari papan pengumuman.
     * Izin: dinkes, admin.
     */
    public function destroy(int $id): JsonResponse
    {
        $pengumuman = Pengumuman::find($id);

        if (!$pengumuman) {
            return response()->json([
                'status'  => 'error',
                'message' => "Pengumuman dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $judul = $pengumuman->judul;

        LogAktivitas::record(
            'HAPUS_PENGUMUMAN',
            "Menghapus pengumuman '{$judul}'.",
            'pengumuman',
            $pengumuman->id
        );

        $pengumuman->delete();

        return response()->json([
            'status'  => 'success',
            'message' => "Pengumuman \"{$judul}\" berhasil dihapus.",
            'data'    => null,
        ]);
    }
}
