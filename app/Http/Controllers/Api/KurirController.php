<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKurirRequest;
use App\Http\Requests\UpdateKurirRequest;
use App\Models\Kendaraan;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API Controller untuk Data Kendaraan / Kurir Internal (PBI-14 / F15).
 */
class KurirController extends Controller
{
    /**
     * GET /api/kurir
     * Menampilkan daftar kendaraan/kurir internal.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $query = Kendaraan::with('faskes:id,nama_faskes,jenis,kota')->latest();

        if ($user->hasRole(['penyedia', 'faskes'])) {
            $query->where('faskes_id', $user->faskes_id);
        } elseif ($request->filled('faskes_id')) {
            $query->where('faskes_id', (int) $request->query('faskes_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('search')) {
            $search = '%' . trim((string) $request->query('search')) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('nama_kurir', 'like', $search)
                    ->orWhere('plat_nomor', 'like', $search)
                    ->orWhere('jenis_kendaraan', 'like', $search);
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar kendaraan / kurir internal berhasil diambil.',
            'data' => $query->get(),
        ]);
    }

    /**
     * POST /api/kurir
     * Menambahkan data kendaraan / kurir baru milik fasilitas pengguna.
     */
    public function store(StoreKurirRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $validated['faskes_id'] = $user->faskes_id;

        $kendaraan = Kendaraan::create($validated);
        $kendaraan->load('faskes:id,nama_faskes,jenis,kota');

        LogAktivitas::record(
            'TAMBAH_KURIR_KENDARAAN',
            "Menambahkan kurir/kendaraan '{$kendaraan->nama_kurir}' ({$kendaraan->jenis_kendaraan} - {$kendaraan->plat_nomor}).",
            'kendaraan',
            $kendaraan->id,
            $user->id,
            $user->faskes_id
        );

        return response()->json([
            'status' => 'success',
            'message' => "Data kendaraan/kurir \"{$kendaraan->nama_kurir}\" berhasil ditambahkan.",
            'data' => $kendaraan,
        ], 201);
    }

    /**
     * GET /api/kurir/{id}
     * Menampilkan detail kendaraan/kurir.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $query = Kendaraan::with('faskes:id,nama_faskes,jenis,kota');
        if ($user->hasRole(['penyedia', 'faskes'])) {
            $query->where('faskes_id', $user->faskes_id);
        }

        $kendaraan = $query->find($id);

        if (! $kendaraan) {
            return response()->json([
                'status' => 'error',
                'message' => "Data kendaraan/kurir dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Detail kendaraan / kurir internal berhasil diambil.',
            'data' => $kendaraan,
        ]);
    }

    /**
     * PUT /api/kurir/{id}
     * Memperbarui data kendaraan / kurir (termasuk plat nomor).
     */
    public function update(UpdateKurirRequest $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $kendaraan = Kendaraan::where('faskes_id', $user->faskes_id)->find($id);

        if (! $kendaraan) {
            return response()->json([
                'status' => 'error',
                'message' => "Data kendaraan/kurir dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $oldPlat = $kendaraan->plat_nomor;
        $kendaraan->update($request->validated());
        $kendaraan->load('faskes:id,nama_faskes,jenis,kota');

        LogAktivitas::record(
            'UPDATE_KURIR_KENDARAAN',
            "Memperbarui kurir/kendaraan '{$kendaraan->nama_kurir}' (plat: {$oldPlat} -> {$kendaraan->plat_nomor}, status: {$kendaraan->status}).",
            'kendaraan',
            $kendaraan->id,
            $user->id,
            $user->faskes_id
        );

        return response()->json([
            'status' => 'success',
            'message' => "Data kendaraan/kurir \"{$kendaraan->nama_kurir}\" berhasil diperbarui.",
            'data' => $kendaraan,
        ]);
    }

    /**
     * DELETE /api/kurir/{id}
     * Menghapus data kendaraan / kurir jika belum digunakan pada pengiriman.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $kendaraan = Kendaraan::where('faskes_id', $user->faskes_id)->find($id);

        if (! $kendaraan) {
            return response()->json([
                'status' => 'error',
                'message' => "Data kendaraan/kurir dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if ($kendaraan->isReferenced()) {
            return response()->json([
                'status' => 'error',
                'message' => "Kendaraan/kurir \"{$kendaraan->nama_kurir}\" tidak dapat dihapus karena masih digunakan pada surat jalan pengiriman.",
            ], 422);
        }

        $namaKurir = $kendaraan->nama_kurir;
        $platNomor = $kendaraan->plat_nomor;

        LogAktivitas::record(
            'HAPUS_KURIR_KENDARAAN',
            "Menghapus kurir/kendaraan '{$namaKurir}' ({$platNomor}).",
            'kendaraan',
            $id,
            $user->id,
            $user->faskes_id
        );

        $kendaraan->delete();

        return response()->json([
            'status' => 'success',
            'message' => "Data kendaraan/kurir \"{$namaKurir}\" berhasil dihapus.",
            'data' => null,
        ]);
    }

    private function guardActiveAccount(User $user): ?JsonResponse
    {
        if (! $user->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda tidak aktif. Hubungi administrator sistem.',
            ], 403);
        }

        if ($user->hasRole(['penyedia', 'faskes']) && $user->faskes_id === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda belum terhubung dengan fasilitas kesehatan.',
            ], 403);
        }

        return null;
    }
}
