<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFaskesRequest;
use App\Http\Requests\UpdateFaskesRequest;
use App\Models\Faskes;
use App\Models\Wilayah;
use Illuminate\Http\JsonResponse;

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
    public function index(): JsonResponse
    {
        $faskes = Faskes::with('wilayah')->orderBy('nama_faskes')->get();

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

        $faskes->update($request->validated());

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
     * Proteksi: faskes yang masih memiliki pengguna terdaftar tidak dapat dihapus.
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

        if ($faskes->users()->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => "Fasilitas Kesehatan \"{$faskes->nama_faskes}\" tidak dapat dihapus karena masih memiliki pengguna terdaftar.",
            ], 422);
        }

        if ($faskes->isReferenced()) {
            return response()->json([
                'status'  => 'error',
                'message' => "Fasilitas Kesehatan \"{$faskes->nama_faskes}\" tidak dapat dihapus karena masih memiliki riwayat permintaan, penawaran, kendaraan, atau rekomendasi distribusi.",
            ], 422);
        }

        $namaFaskes = $faskes->nama_faskes;
        $faskes->delete();

        return response()->json([
            'status'  => 'success',
            'message' => "Fasilitas Kesehatan \"{$namaFaskes}\" berhasil dihapus.",
            'data'    => null,
        ]);
    }
}
