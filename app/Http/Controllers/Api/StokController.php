<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStokRequest;
use App\Http\Requests\UpdateStokRequest;
use App\Models\LogAktivitas;
use App\Models\Stok;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API Controller untuk Pengelolaan Inventaris / Stok Obat Internal (PBI-06 / F7).
 */
class StokController extends Controller
{
    /**
     * GET /api/stok
     * Menampilkan daftar inventaris stok obat.
     * Faskes & Penyedia melihat stok faskesnya sendiri; Dinkes & Admin melihat seluruh faskes.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $query = Stok::with([
            'faskes:id,nama_faskes,jenis',
            'obat.kategori:id,name',
        ]);

        if ($user->hasRole(['faskes', 'penyedia'])) {
            $query->forFaskes($user->faskes_id);
        } elseif ($request->filled('faskes_id')) {
            $query->forFaskes((int) $request->query('faskes_id'));
        }

        if ($request->filled('status')) {
            $query->filterStatus($request->query('status'));
        }

        if ($request->filled('search')) {
            $query->search($request->query('search'));
        }

        $stok = $query->orderBy('tgl_kadaluwarsa', 'asc')->get();

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar stok obat internal berhasil diambil.',
            'data'    => $stok,
        ]);
    }

    /**
     * POST /api/stok
     * Menginput data batch stok obat baru milik faskes/penyedia.
     */
    public function store(StoreStokRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $stok = Stok::create([
            'faskes_id'       => (int) $user->faskes_id,
            'obat_id'         => (int) $validated['obat_id'],
            'jumlah'          => (int) $validated['jumlah'],
            'tgl_kadaluwarsa' => $validated['tgl_kadaluwarsa'],
            'no_batch'        => trim((string) $validated['no_batch']),
        ]);

        $stok->load(['faskes:id,nama_faskes,jenis', 'obat.kategori:id,name']);

        $namaObat = $stok->obat?->nama_obat ?? "ID {$stok->obat_id}";
        LogAktivitas::record(
            'TAMBAH_STOK_OBAT',
            "Menambahkan stok obat '{$namaObat}' (Batch: {$stok->no_batch}) sebanyak {$stok->jumlah} unit.",
            'stok',
            $stok->id
        );

        return response()->json([
            'status'  => 'success',
            'message' => "Stok obat \"{$namaObat}\" berhasil ditambahkan.",
            'data'    => $stok,
        ], 201);
    }

    /**
     * GET /api/stok/{id}
     * Menampilkan detail satu rekaman stok obat.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $query = Stok::with(['faskes:id,nama_faskes,jenis', 'obat.kategori:id,name']);
        if ($user->hasRole(['faskes', 'penyedia'])) {
            $query->forFaskes($user->faskes_id);
        }

        $stok = $query->find($id);

        if (! $stok) {
            return response()->json([
                'status'  => 'error',
                'message' => "Data stok dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Detail stok obat berhasil diambil.',
            'data'    => $stok,
        ]);
    }

    /**
     * PUT /api/stok/{id}
     * Memperbarui sisa jumlah, tanggal kedaluwarsa, atau nomor batch stok obat.
     */
    public function update(UpdateStokRequest $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $stok = Stok::forFaskes($user->faskes_id)->find($id);

        if (! $stok) {
            return response()->json([
                'status'  => 'error',
                'message' => "Data stok dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $validated = $request->validated();
        $oldJumlah = $stok->jumlah;

        $stok->update([
            'obat_id'         => array_key_exists('obat_id', $validated) ? (int) $validated['obat_id'] : $stok->obat_id,
            'jumlah'          => (int) $validated['jumlah'],
            'tgl_kadaluwarsa' => $validated['tgl_kadaluwarsa'],
            'no_batch'        => array_key_exists('no_batch', $validated)
                ? trim((string) $validated['no_batch'])
                : $stok->no_batch,
        ]);

        $stok->load(['faskes:id,nama_faskes,jenis', 'obat.kategori:id,name']);
        $namaObat = $stok->obat?->nama_obat ?? "ID {$stok->obat_id}";

        LogAktivitas::record(
            'UPDATE_STOK_OBAT',
            "Memperbarui stok '{$namaObat}' (Batch: {$stok->no_batch}) dari {$oldJumlah} menjadi {$stok->jumlah} unit.",
            'stok',
            $stok->id
        );

        return response()->json([
            'status'  => 'success',
            'message' => "Data stok \"{$namaObat}\" berhasil diperbarui.",
            'data'    => $stok->fresh(['faskes:id,nama_faskes,jenis', 'obat.kategori:id,name']),
        ]);
    }

    /**
     * DELETE /api/stok/{id}
     * Menghapus rekaman stok obat internal.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $stok = Stok::with('obat:id,nama_obat')
            ->forFaskes($user->faskes_id)
            ->find($id);

        if (! $stok) {
            return response()->json([
                'status'  => 'error',
                'message' => "Data stok dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $namaObat = $stok->obat?->nama_obat ?? "ID {$stok->obat_id}";
        $noBatch = $stok->no_batch;

        LogAktivitas::record(
            'HAPUS_STOK_OBAT',
            "Menghapus rekaman stok '{$namaObat}' (Batch: {$noBatch}).",
            'stok',
            $stok->id
        );

        $stok->delete();

        return response()->json([
            'status'  => 'success',
            'message' => "Rekaman stok \"{$namaObat}\" (Batch {$noBatch}) berhasil dihapus.",
            'data'    => null,
        ]);
    }
}
