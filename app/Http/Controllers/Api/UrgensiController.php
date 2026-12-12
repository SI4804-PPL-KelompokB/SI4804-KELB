<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUrgensiRequest;
use App\Http\Requests\UpdateUrgensiRequest;
use App\Models\LogAktivitas;
use App\Models\Urgensi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UrgensiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Urgensi::withCount('permintaan');

        if ($request->filled('search')) {
            $query->where('nama_level', 'like', '%' . $request->input('search') . '%');
        }

        $urgensi = $query->orderBy('batas_waktu_jam', 'asc')->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar master tingkat urgensi berhasil diambil.',
            'data' => $urgensi,
        ]);
    }

    public function store(StoreUrgensiRequest $request): JsonResponse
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

        return response()->json([
            'status' => 'success',
            'message' => 'Tingkat urgensi baru berhasil ditambahkan.',
            'data' => $urgensi,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $urgensi = Urgensi::withCount('permintaan')->find($id);

        if (! $urgensi) {
            return response()->json([
                'status' => 'error',
                'message' => "Tingkat urgensi dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Detail tingkat urgensi berhasil diambil.',
            'data' => $urgensi,
        ]);
    }

    public function update(UpdateUrgensiRequest $request, int $id): JsonResponse
    {
        $urgensi = Urgensi::find($id);

        if (! $urgensi) {
            return response()->json([
                'status' => 'error',
                'message' => "Tingkat urgensi dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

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

        return response()->json([
            'status' => 'success',
            'message' => 'Tingkat urgensi berhasil diperbarui.',
            'data' => $urgensi->fresh(),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $urgensi = Urgensi::withCount('permintaan')->find($id);

        if (! $urgensi) {
            return response()->json([
                'status' => 'error',
                'message' => "Tingkat urgensi dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if ($urgensi->isReferenced()) {
            return response()->json([
                'status' => 'error',
                'message' => "Tingkat urgensi '{$urgensi->nama_level}' tidak dapat dihapus karena masih digunakan oleh {$urgensi->permintaan_count} dokumen permintaan darurat.",
            ], 422);
        }

        LogAktivitas::record(
            'HAPUS_MASTER_URGENSI',
            "Menghapus master tingkat urgensi '{$urgensi->nama_level}' ({$urgensi->batas_waktu_jam} jam).",
            'urgensi',
            $urgensi->id
        );

        $urgensi->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Tingkat urgensi berhasil dihapus.',
            'data' => null,
        ]);
    }
}
