<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFaskesRequest;
use App\Http\Requests\UpdateFaskesRequest;
use App\Models\Faskes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API Controller untuk Manajemen Fasilitas Kesehatan (PBI-02).
 *
 * Konvensi response JSON (sama dengan WilayahController):
 *   Sukses : { "status": "success", "message": "...", "data": {...} }
 *   Error  : { "status": "error",   "message": "...", "errors": {...} }
 *
 * Logika bisnis (validasi) tidak diduplikasi — memakai FormRequest
 * yang sama dengan FaskesController (web).
 */
class FaskesController extends Controller
{
    /**
     * GET /api/faskes
     * Menampilkan daftar seluruh fasilitas kesehatan.
     * Izin: semua role yang terautentikasi.
     */
    public function index(Request $request): JsonResponse
    {
        $faskes = Faskes::with('wilayah')
            ->filter($request->only(['q', 'search', 'jenis', 'wilayah_id']))
            ->orderBy('nama_faskes')
            ->get();

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar fasilitas kesehatan berhasil diambil.',
            'data'    => $faskes,
        ]);
    }

    /**
     * POST /api/faskes
     * Membuat data faskes baru.
     * Izin: admin, dinkes.
     */
    public function store(StoreFaskesRequest $request): JsonResponse
    {
        $faskes = Faskes::create($request->validated());

        Faskes::recordLog(
            'TAMBAH_FASKES',
            "Menambahkan fasilitas kesehatan '{$faskes->nama_faskes}' ({$faskes->jenis}).",
            $faskes->id,
            $faskes->id
        );

        return response()->json([
            'status'  => 'success',
            'message' => "Fasilitas Kesehatan \"{$faskes->nama_faskes}\" berhasil ditambahkan.",
            'data'    => $faskes->load('wilayah'),
        ], 201);
    }

    /**
     * GET /api/faskes/{id}
     * Menampilkan detail satu faskes.
     * Izin: semua role yang terautentikasi.
     */
    public function show(int $id): JsonResponse
    {
        $faskes = Faskes::with('wilayah')->find($id);

        if (! $faskes) {
            return response()->json([
                'status'  => 'error',
                'message' => "Fasilitas Kesehatan dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Detail fasilitas kesehatan berhasil diambil.',
            'data'    => $faskes,
        ]);
    }

    /**
     * PUT /api/faskes/{id}
     * Memperbarui data faskes.
     * Izin: admin, dinkes.
     */
    public function update(UpdateFaskesRequest $request, int $id): JsonResponse
    {
        $faskes = Faskes::find($id);

        if (! $faskes) {
            return response()->json([
                'status'  => 'error',
                'message' => "Fasilitas Kesehatan dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $oldNama = $faskes->nama_faskes;
        $faskes->update($request->validated());

        Faskes::recordLog(
            'UPDATE_FASKES',
            "Memperbarui fasilitas kesehatan '{$oldNama}' menjadi '{$faskes->nama_faskes}' ({$faskes->jenis}).",
            $faskes->id,
            $faskes->id
        );

        return response()->json([
            'status'  => 'success',
            'message' => "Fasilitas Kesehatan \"{$faskes->nama_faskes}\" berhasil diperbarui.",
            'data'    => $faskes->fresh('wilayah'),
        ]);
    }

    /**
     * DELETE /api/faskes/{id}
     * Menghapus data faskes.
     * Izin: admin, dinkes.
     * Proteksi: faskes yang masih memiliki relasi aktif tidak dapat dihapus.
     */
    public function destroy(int $id): JsonResponse
    {
        $faskes = Faskes::find($id);

        if (! $faskes) {
            return response()->json([
                'status'  => 'error',
                'message' => "Fasilitas Kesehatan dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $blockers = $faskes->deletionBlockers();
        if ($blockers !== []) {
            return response()->json([
                'status'  => 'error',
                'message' => "Fasilitas Kesehatan \"{$faskes->nama_faskes}\" tidak dapat dihapus karena masih memiliki " . implode(', ', $blockers) . '.',
            ], 422);
        }

        if ($faskes->isReferenced()) {
            return response()->json([
                'status'  => 'error',
                'message' => "Fasilitas Kesehatan \"{$faskes->nama_faskes}\" tidak dapat dihapus karena masih memiliki riwayat permintaan, penawaran, kendaraan, atau rekomendasi distribusi.",
            ], 422);
        }

        $namaFaskes = $faskes->nama_faskes;
        $jenis = $faskes->jenis;
        $faskesId = $faskes->id;

        Faskes::recordLog(
            'HAPUS_FASKES',
            "Menghapus fasilitas kesehatan '{$namaFaskes}' ({$jenis}).",
            $faskesId
        );

        $faskes->delete();

        return response()->json([
            'status'  => 'success',
            'message' => "Fasilitas Kesehatan \"{$namaFaskes}\" berhasil dihapus.",
            'data'    => null,
        ]);
    }
}
