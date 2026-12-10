<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePenawaranItemRequest;
use App\Http\Requests\UpdatePenawaranItemRequest;
use App\Models\LogAktivitas;
use App\Models\Penawaran;
use App\Models\PenawaranItem;
use App\Models\Rekomendasi;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API Controller untuk Pengelolaan Detail Item Obat Surplus (PBI-10).
 */
class PenawaranItemController extends Controller
{
    /**
     * GET /api/penawaran/{id}/items
     */
    public function index(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $query = Penawaran::query();
        if ($user->hasRole('faskes')) {
            $query->where('faskes_id', $user->faskes_id);
        }

        $penawaran = $query->with(['faskes:id,nama_faskes,jenis'])->find($id);

        if (! $penawaran) {
            return response()->json([
                'status'  => 'error',
                'message' => "Dokumen penawaran dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $items = PenawaranItem::with('obat.kategori')
            ->where('penawaran_id', $id)
            ->orderBy('tgl_kadaluwarsa', 'asc')
            ->get();

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar item obat surplus berhasil diambil.',
            'data'    => [
                'penawaran'  => $penawaran,
                'total_item' => $items->count(),
                'total_unit' => $items->sum('jumlah'),
                'items'      => $items,
            ],
        ]);
    }

    /**
     * POST /api/penawaran/{id}/items
     */
    public function store(StorePenawaranItemRequest $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $query = Penawaran::query();
        if ($user->hasRole('faskes')) {
            $query->where('faskes_id', $user->faskes_id);
        }

        $penawaran = $query->find($id);

        if (! $penawaran) {
            return response()->json([
                'status'  => 'error',
                'message' => "Dokumen penawaran dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if (! $penawaran->isEditable()) {
            return response()->json([
                'status'  => 'error',
                'message' => "Dokumen penawaran dengan status \"{$penawaran->status}\" tidak dapat ditambahkan item.",
            ], 422);
        }

        $validated = $request->validated();

        $item = PenawaranItem::create([
            'penawaran_id'    => $id,
            'obat_id'         => $validated['obat_id'],
            'jumlah'          => (int) $validated['jumlah'],
            'tgl_kadaluwarsa' => $validated['tgl_kadaluwarsa'],
        ]);

        $item->load('obat.kategori');

        LogAktivitas::record(
            'TAMBAH_ITEM_PENAWARAN',
            "Menambahkan item obat surplus '{$item->obat->nama_obat}' sejumlah {$item->jumlah} unit dengan masa kedaluwarsa {$item->tgl_kadaluwarsa->format('Y-m-d')} pada dokumen penawaran #{$id}.",
            'penawaran_item',
            $item->id,
            $penawaran->user_id,
            $penawaran->faskes_id
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Item obat surplus berhasil ditambahkan ke dokumen penawaran.',
            'data'    => $item,
        ], 201);
    }

    /**
     * PUT /api/penawaran/items/{item_id}
     */
    public function update(UpdatePenawaranItemRequest $request, int $itemId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $item = PenawaranItem::with(['penawaran', 'obat'])->find($itemId);

        if (! $item) {
            return response()->json([
                'status'  => 'error',
                'message' => "Detail item obat surplus dengan ID {$itemId} tidak ditemukan.",
            ], 404);
        }

        if ($user->hasRole('faskes') && $item->penawaran?->faskes_id !== $user->faskes_id) {
            return response()->json([
                'status'  => 'error',
                'message' => "Detail item obat surplus dengan ID {$itemId} tidak ditemukan.",
            ], 404);
        }

        if ($item->penawaran === null || ! $item->penawaran->isEditable()) {
            $status = $item->penawaran?->status ?? 'tidak diketahui';

            return response()->json([
                'status'  => 'error',
                'message' => "Item obat pada penawaran berstatus \"{$status}\" tidak dapat diubah.",
            ], 422);
        }

        $validated = $request->validated();
        $oldJumlah     = $item->jumlah;
        $oldKadaluwarsa = $item->tgl_kadaluwarsa?->format('Y-m-d') ?? '-';

        $item->update([
            'jumlah'          => (int) $validated['jumlah'],
            'tgl_kadaluwarsa' => $validated['tgl_kadaluwarsa'],
        ]);

        $item->load('obat.kategori');

        LogAktivitas::record(
            'UPDATE_ITEM_PENAWARAN',
            "Memperbarui item surplus '{$item->obat->nama_obat}' pada penawaran #{$item->penawaran_id}: jumlah ({$oldJumlah} → {$item->jumlah}), exp ({$oldKadaluwarsa} → {$item->tgl_kadaluwarsa->format('Y-m-d')}).",
            'penawaran_item',
            $item->id,
            $item->penawaran?->user_id,
            $item->penawaran?->faskes_id
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Detail item obat surplus berhasil diperbarui.',
            'data'    => $item->fresh(['obat.kategori']),
        ]);
    }

    /**
     * DELETE /api/penawaran/items/{item_id}
     */
    public function destroy(Request $request, int $itemId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $item = PenawaranItem::with(['penawaran', 'obat'])->find($itemId);

        if (! $item) {
            return response()->json([
                'status'  => 'error',
                'message' => "Detail item obat surplus dengan ID {$itemId} tidak ditemukan.",
            ], 404);
        }

        if ($user->hasRole('faskes') && $item->penawaran?->faskes_id !== $user->faskes_id) {
            return response()->json([
                'status'  => 'error',
                'message' => "Detail item obat surplus dengan ID {$itemId} tidak ditemukan.",
            ], 404);
        }

        if ($item->penawaran === null || ! $item->penawaran->isEditable()) {
            $status = $item->penawaran?->status ?? 'tidak diketahui';

            return response()->json([
                'status'  => 'error',
                'message' => "Item obat pada penawaran berstatus \"{$status}\" tidak dapat dihapus.",
            ], 422);
        }

        if ($item->rekomendasi()->where('status', '!=', Rekomendasi::STATUS_DITOLAK)->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Item obat surplus tidak dapat dihapus karena sedang digunakan pada rekomendasi distribusi aktif.',
            ], 422);
        }

        $namaObat   = $item->obat?->nama_obat ?? "ID {$item->obat_id}";
        $penawaranId = $item->penawaran_id;
        $userId     = $item->penawaran?->user_id;
        $faskesId   = $item->penawaran?->faskes_id;

        LogAktivitas::record(
            'HAPUS_ITEM_PENAWARAN',
            "Menghapus item obat surplus '{$namaObat}' sejumlah {$item->jumlah} unit dari penawaran #{$penawaranId}.",
            'penawaran_item',
            $item->id,
            $userId,
            $faskesId
        );

        $item->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Detail item obat surplus berhasil dihapus.',
            'data'    => null,
        ]);
    }

    private function guardActiveAccount(User $user): ?JsonResponse
    {
        if (! $user->is_active) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akun Anda tidak aktif. Hubungi administrator sistem.',
            ], 403);
        }

        if ($user->hasRole('faskes') && $user->faskes_id === null) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akun Anda belum terhubung dengan fasilitas kesehatan.',
            ], 403);
        }

        return null;
    }
}
